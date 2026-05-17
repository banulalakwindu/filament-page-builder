<?php

declare(strict_types=1);

namespace Banulakwin\FilamentPageBuilder\Schemas;

use Filament\Forms\Components\FileUpload;

final class CommonImageUpload
{
    private static function defaultHelperText(string $aspectRatio): string
    {
        return $aspectRatio === '1:1'
            ? 'Square image recommended.'
            : 'Banner image. Aspect ratio ' . $aspectRatio . '.';
    }

    /**
     * Standard image FileUpload with disk, directory, optional editor, aspect ratio, visibility.
     *
     * @param  array{
     *     aspectRatio?: string,
     *     aspectRatioOptions?: list<string>,
     *     label?: string,
     *     maxSize?: int,
     *     helperText?: string|null,
     *     columnSpanFull?: bool,
     *     disk?: string,
     *     directory?: string,
     *     imageEditor?: bool,
     *     autoCropToAspect?: bool,
     *     acceptedFileTypes?: list<string>|null,
     * }  $options
     */
    public static function make(string $field, string $directory, array $options = []): FileUpload
    {
        $aspectRatio = $options['aspectRatio'] ?? '1:1';
        $aspectRatioOptions = $options['aspectRatioOptions'] ?? [$aspectRatio];
        $label = $options['label'] ?? 'Image';
        $maxSize = $options['maxSize'] ?? 2048;
        $helperText = $options['helperText'] ?? null;
        $columnSpanFull = $options['columnSpanFull'] ?? true;
        $disk = $options['disk'] ?? 'public';
        $dir = $options['directory'] ?? $directory;
        $imageEditor = $options['imageEditor'] ?? true;
        $autoCropToAspect = $options['autoCropToAspect'] ?? true;
        $acceptedFileTypes = $options['acceptedFileTypes'] ?? null;

        $helper = $helperText ?? self::defaultHelperText($aspectRatio);

        $upload = FileUpload::make($field)
            ->label($label)
            ->image()
            ->disk($disk)
            ->directory($dir)
            ->imageAspectRatio($aspectRatio)
            ->visibility('public')
            ->maxSize($maxSize)
            ->helperText($helper);

        if (is_array($acceptedFileTypes) && $acceptedFileTypes !== []) {
            $upload->acceptedFileTypes($acceptedFileTypes);
        }

        if ($imageEditor) {
            $upload->imageEditor()
                ->imageEditorAspectRatioOptions($aspectRatioOptions);
        }

        if ($autoCropToAspect) {
            $upload->automaticallyCropImagesToAspectRatio();
        }

        if ($columnSpanFull) {
            $upload->columnSpanFull();
        }

        return $upload;
    }
}
