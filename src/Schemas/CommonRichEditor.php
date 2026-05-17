<?php

declare(strict_types=1);

namespace Banulakwin\FilamentPageBuilder\Schemas;

use Filament\Forms\Components\RichEditor;

final class CommonRichEditor
{
    /**
     * Standard RichEditor with consistent toolbar, floating toolbars, and file attachment settings.
     *
     * @param  array{label?: string, nullable?: bool, maxLength?: int, required?: bool}  $options
     */
    public static function make(string $name, string $directory, array $options = []): RichEditor
    {
        $label = $options['label'] ?? 'Content';
        $nullable = $options['nullable'] ?? true;
        $maxLength = $options['maxLength'] ?? 65535;
        $required = $options['required'] ?? false;

        $editor = RichEditor::make($name)
            ->label($label)
            ->columnSpanFull()
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsDirectory($directory)
            ->fileAttachmentsVisibility('public')
            ->toolbarButtons([
                ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link', 'textColor'],
                ['h1', 'h2', 'h3', 'blockquote', 'code', 'codeBlock'],
                ['bulletList', 'orderedList', 'horizontalRule', 'highlight', 'small', 'lead'],
                ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                ['table', 'attachFiles', 'grid', 'details', 'clearFormatting'],
                ['undo', 'redo'],
            ])
            ->floatingToolbars([
                'paragraph' => [
                    'h1', 'h2', 'h3', 'bold', 'italic', 'underline', 'strike', 'subscript', 'superscript',
                ],
                'heading' => [
                    'h1', 'h2', 'h3', 'bold', 'italic', 'underline', 'strike', 'subscript', 'superscript',
                ],
                'table' => [
                    'tableAddColumnBefore', 'tableAddColumnAfter', 'tableDeleteColumn',
                    'tableAddRowBefore', 'tableAddRowAfter', 'tableDeleteRow',
                    'tableMergeCells', 'tableSplitCell',
                    'tableToggleHeaderRow', 'tableToggleHeaderCell',
                    'tableDelete',
                ],
            ]);

        if ($nullable) {
            $editor->nullable();
        } else {
            $editor->required((bool) $required);
        }

        if ($maxLength) {
            $editor->maxLength((int) $maxLength);
        }

        return $editor;
    }
}
