<?php

declare(strict_types=1);

namespace Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\Pages;

use Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\PageBuilderContentResource;
use Banulakwin\FilamentPageBuilder\Schemas\CommonImageUpload;
use Banulakwin\FilamentPageBuilder\Schemas\CommonRichEditor;
use Banulakwin\PageBuilder\Support\CmsFieldRules;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

final class EditPageBuilderContent extends EditRecord
{
    protected static string $resource = PageBuilderContentResource::class;

    public static bool $formActionsAreSticky = true;

    public static string|Alignment $formActionsAlignment = Alignment::Center;

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonObject(mixed $raw): array
    {
        if (! is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function decodeJsonRepeater(mixed $raw): array
    {
        if (! is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, fn (mixed $row): bool => is_array($row)));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function fieldConfigsForCurrentRecord(): array
    {
        $fieldConfig = PageBuilderContentResource::fieldConfigForRecord($this->record);
        $fields = is_array($fieldConfig) ? ($fieldConfig['fields'] ?? []) : [];

        return is_array($fields) ? $fields : [];
    }

    private function encodeJson(array $value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE);

        return is_string($json) ? $json : '{}';
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultsFromConfigs(array $configs): array
    {
        $defaults = [];

        foreach ($configs as $fieldName => $config) {
            $name = (string) $fieldName;
            $type = is_array($config) ? (string) ($config['type'] ?? 'text') : 'text';
            $defaultValue = is_array($config) ? ($config['default'] ?? null) : null;

            if ($type === 'group') {
                $defaults[$name] = $this->defaultsFromConfigs(is_array($config) ? (array) ($config['fields'] ?? []) : []);

                continue;
            }

            if ($type === 'repeater') {
                $defaults[$name] = is_array($defaultValue) ? $defaultValue : [];

                continue;
            }

            $defaults[$name] = is_scalar($defaultValue) || $defaultValue === null ? (string) ($defaultValue ?? '') : '';
        }

        return $defaults;
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function imageUploadOptionsFromConfig(array $config, string $storageDirectoryPrefix): array
    {
        $meta = is_array($config['meta'] ?? null) ? $config['meta'] : [];
        $aspect = isset($meta['aspect_ratio']) && is_string($meta['aspect_ratio']) && $meta['aspect_ratio'] !== ''
            ? $meta['aspect_ratio']
            : '1:1';
        $aspectOptions = isset($meta['aspect_ratio_options']) && is_array($meta['aspect_ratio_options'])
            ? array_values(array_filter($meta['aspect_ratio_options'], static fn (mixed $v): bool => is_string($v) && $v !== ''))
            : [$aspect];
        if ($aspectOptions === []) {
            $aspectOptions = [$aspect];
        }
        $directory = isset($config['path']) && is_string($config['path']) && mb_trim($config['path']) !== ''
            ? mb_trim($config['path'])
            : $storageDirectoryPrefix;
        $disk = isset($config['disk']) && is_string($config['disk']) && $config['disk'] !== ''
            ? $config['disk']
            : 'public';
        $helperParts = [];
        if (isset($meta['width']) && is_numeric($meta['width'])) {
            $helperParts[] = 'Recommended width: ' . (int) $meta['width'] . 'px';
        }
        if (isset($meta['height']) && is_numeric($meta['height'])) {
            $helperParts[] = 'Recommended height: ' . (int) $meta['height'] . 'px';
        }
        if (isset($meta['width_mobile']) && is_numeric($meta['width_mobile'])) {
            $helperParts[] = 'Mobile width: ' . (int) $meta['width_mobile'] . 'px';
        }
        if (isset($meta['height_mobile']) && is_numeric($meta['height_mobile'])) {
            $helperParts[] = 'Mobile height: ' . (int) $meta['height_mobile'] . 'px';
        }
        if (isset($meta['aspect_ratio_mobile']) && is_string($meta['aspect_ratio_mobile']) && $meta['aspect_ratio_mobile'] !== '') {
            $helperParts[] = 'Mobile aspect: ' . $meta['aspect_ratio_mobile'];
        }
        if (isset($meta['max_height_mobile']) && is_numeric($meta['max_height_mobile'])) {
            $helperParts[] = 'Max height (mobile): ' . (int) $meta['max_height_mobile'] . 'px';
        }
        if (isset($meta['max_height_desktop']) && is_numeric($meta['max_height_desktop'])) {
            $helperParts[] = 'Max height (desktop): ' . (int) $meta['max_height_desktop'] . 'px';
        }
        if (isset($meta['sizes']) && is_string($meta['sizes']) && $meta['sizes'] !== '') {
            $helperParts[] = 'Img sizes: ' . $meta['sizes'];
        }
        $helperText = $helperParts !== [] ? implode(' · ', $helperParts) : null;
        $imageEditor = ($meta['image_editor'] ?? true) === true;
        $autoCrop = ($meta['crop'] ?? true) === true;

        return [
            'disk' => $disk,
            'directory' => $directory,
            'aspectRatio' => $aspect,
            'aspectRatioOptions' => $aspectOptions,
            'imageEditor' => $imageEditor,
            'autoCropToAspect' => $autoCrop,
            'maxSize' => CmsFieldRules::maxFileKilobytes($config) ?? 2048,
            'acceptedFileTypes' => CmsFieldRules::acceptedMimeTypes($config),
            'helperText' => $helperText,
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function applyFieldValidation(object $component, array $config): void
    {
        $rules = CmsFieldRules::ruleStrings($config);
        if ($rules !== [] && method_exists($component, 'rules')) {
            $component->rules($rules);
        }

        if (CmsFieldRules::isRequired($config) && method_exists($component, 'required')) {
            $component->required();
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function makeFieldComponent(string $name, array $config, string $storageDirectoryPrefix): Field
    {
        $label = $config['label'] ?? ucwords(str_replace(['-', '_'], ' ', $name));
        $type = (string) ($config['type'] ?? 'text');
        $required = CmsFieldRules::isRequired($config);

        return match ($type) {
            'text' => TextInput::make($name)->label($label),
            'url' => TextInput::make($name)->label($label)->url(),
            'color' => ColorPicker::make($name)->label($label),
            'image' => CommonImageUpload::make($name, $storageDirectoryPrefix, array_merge(
                $this->imageUploadOptionsFromConfig($config, $storageDirectoryPrefix),
                [
                    'label' => $label,
                    'columnSpanFull' => false,
                ],
            )),
            'textarea' => Textarea::make($name)->label($label)->rows(3),
            'richtext' => CommonRichEditor::make($name, $storageDirectoryPrefix, [
                'label' => $label,
                'nullable' => ! $required,
                'required' => $required,
            ]),
            'group' => Group::make()
                ->schema($this->schemaFromConfigs(
                    is_array($config['fields'] ?? null) ? $config['fields'] : [],
                    $storageDirectoryPrefix . '/' . $name
                ))
                ->statePath($name)
                ->columnSpanFull()
                ->label($label),
            'repeater' => Repeater::make($name)
                ->label($label)
                ->schema($this->schemaFromConfigs(
                    is_array($config['fields'] ?? null) ? $config['fields'] : [],
                    $storageDirectoryPrefix . '/' . $name
                ))
                ->defaultItems(0)
                ->deletable(true)
                ->addActionLabel('Add item')
                ->columnSpanFull(),
            default => TextInput::make($name)->label($label),
        };
    }

    /**
     * @param  array<string, mixed>  $configs
     * @return list<Field>
     */
    private function schemaFromConfigs(array $configs, string $storageDirectoryPrefix): array
    {
        $schema = [];

        foreach ($configs as $fieldName => $config) {
            if (! is_array($config)) {
                continue;
            }

            $name = (string) $fieldName;
            $component = $this->makeFieldComponent($name, $config, $storageDirectoryPrefix);

            if (array_key_exists('default', $config)) {
                $component->default($config['default']);
            }

            $fieldType = (string) ($config['type'] ?? 'text');
            if (! in_array($fieldType, ['group', 'repeater'], true)) {
                $this->applyFieldValidation($component, $config);
            }

            $schema[] = $component;
        }

        return $schema;
    }

    /**
     * @param  array<string, mixed>  $configs
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function sanitizeObjectByConfigs(array $configs, array $input): array
    {
        $sanitized = [];
        $defaults = $this->defaultsFromConfigs($configs);

        foreach ($configs as $fieldName => $config) {
            if (! is_array($config)) {
                continue;
            }

            $name = (string) $fieldName;
            $type = (string) ($config['type'] ?? 'text');
            $value = $input[$name] ?? ($defaults[$name] ?? null);

            if ($type === 'group') {
                $childConfigs = is_array($config['fields'] ?? null) ? (array) $config['fields'] : [];
                $sanitized[$name] = $this->sanitizeObjectByConfigs($childConfigs, is_array($value) ? $value : []);

                continue;
            }

            if ($type === 'repeater') {
                $childConfigs = is_array($config['fields'] ?? null) ? (array) $config['fields'] : [];
                $rows = is_array($value) ? $value : [];
                $sanitized[$name] = $this->sanitizeRepeaterRowsByConfigs($childConfigs, $rows);

                continue;
            }

            $sanitized[$name] = is_scalar($value) || $value === null ? (string) ($value ?? '') : '';
        }

        return $sanitized;
    }

    /**
     * @param  array<string, mixed>  $itemConfigs
     * @param  array<int, mixed>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeRepeaterRowsByConfigs(array $itemConfigs, array $rows): array
    {
        $sanitized = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $sanitized[] = $this->sanitizeObjectByConfigs($itemConfigs, $row);
        }

        return $sanitized;
    }

    private function valueField(): Field
    {
        $type = PageBuilderContentResource::fieldTypeForRecord($this->record);
        $directoryPrefix = implode('/', array_filter([
            'cms',
            $this->record?->page,
            $this->record?->section,
            $this->record?->key,
        ]));

        if ($type === 'group') {
            return Group::make()
                ->schema($this->schemaFromConfigs($this->fieldConfigsForCurrentRecord(), $directoryPrefix))
                ->statePath('value')
                ->columnSpanFull();
        }

        if ($type === 'repeater') {
            return Repeater::make('value')
                ->label('Items')
                ->schema($this->schemaFromConfigs($this->fieldConfigsForCurrentRecord(), $directoryPrefix))
                ->defaultItems(0)
                ->deletable(true)
                ->addActionLabel('Add item')
                ->columnSpanFull();
        }

        $fieldConfig = PageBuilderContentResource::fieldConfigForRecord($this->record) ?? [];
        $label = is_array($fieldConfig) && isset($fieldConfig['label']) && is_string($fieldConfig['label']) && $fieldConfig['label'] !== ''
            ? $fieldConfig['label']
            : 'Value';
        $required = is_array($fieldConfig) ? CmsFieldRules::isRequired($fieldConfig) : false;

        $component = match ($type) {
            'textarea' => Textarea::make('value')->label($label)->rows(8)->columnSpanFull(),
            'richtext' => CommonRichEditor::make('value', $directoryPrefix, [
                'label' => $label,
                'nullable' => ! $required,
                'required' => $required,
            ]),
            'url' => TextInput::make('value')->label($label)->url()->columnSpanFull(),
            'color' => ColorPicker::make('value')->label($label)->columnSpanFull(),
            'image' => CommonImageUpload::make('value', $directoryPrefix, array_merge(
                $this->imageUploadOptionsFromConfig(is_array($fieldConfig) ? $fieldConfig : [], $directoryPrefix),
                [
                    'label' => $label,
                    'columnSpanFull' => true,
                ],
            )),
            default => TextInput::make('value')->label($label)->columnSpanFull(),
        };

        if (is_array($fieldConfig)) {
            $this->applyFieldValidation($component, $fieldConfig);
        }

        return $component;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                ActionGroup::make([
                    ViewAction::make(),
                ])->dropdown(false),
            ])->label('Actions')
                ->button(),
        ];
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('CMS content updated')
            ->body('The CMS content has been updated successfully.');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $fieldType = PageBuilderContentResource::fieldTypeForRecord($this->record);
        $value = $data['value'] ?? null;

        if ($fieldType === 'group') {
            $configs = $this->fieldConfigsForCurrentRecord();
            $decoded = $this->decodeJsonObject($value);
            $data['value'] = $this->sanitizeObjectByConfigs($configs, $decoded);
        } elseif ($fieldType === 'repeater') {
            $configs = $this->fieldConfigsForCurrentRecord();
            $decoded = $this->decodeJsonRepeater($value);
            $data['value'] = $this->sanitizeRepeaterRowsByConfigs($configs, $decoded);
        } else {
            $data['value'] = isset($data['value']) ? (string) $data['value'] : '';
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $fieldType = PageBuilderContentResource::fieldTypeForRecord($this->record);

        if ($fieldType === 'group') {
            $configs = $this->fieldConfigsForCurrentRecord();
            $group = is_array($data['value'] ?? null) ? (array) $data['value'] : [];
            $data['value'] = $this->encodeJson($this->sanitizeObjectByConfigs($configs, $group));
        } elseif ($fieldType === 'repeater') {
            $configs = $this->fieldConfigsForCurrentRecord();
            $rows = is_array($data['value'] ?? null) ? (array) $data['value'] : [];
            $data['value'] = $this->encodeJson($this->sanitizeRepeaterRowsByConfigs($configs, $rows));
        } else {
            $data['value'] = isset($data['value']) ? (string) $data['value'] : '';
        }

        return $data;
    }

    protected function getFormSchema(): array
    {
        return [
            TextInput::make('page')
                ->required()
                ->disabled(),
            TextInput::make('section')
                ->required()
                ->disabled(),
            TextInput::make('key')
                ->required()
                ->disabled(),
            $this->valueField(),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->getFormSchema());
    }
}
