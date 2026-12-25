<?php

namespace Tests\Unit;

use Filament\Forms\Components\FileUpload;
use Jalen\FilamentTheme\ImageUpload;
use Tests\TestCase;

class ImageUploadStyleTest extends TestCase
{
    public function test_style_marks_file_upload_with_jalen_class_and_data_attribute(): void
    {
        $upload = ImageUpload::style(FileUpload::make('cover'));
        $attributes = $upload->getExtraAttributes();

        $this->assertStringContainsString(
            ImageUpload::CSS_CLASS,
            $this->classAttribute($attributes),
        );
        $this->assertSame(ImageUpload::VARIANT_COVER, $attributes['data-jalen-upload'] ?? null);

        $square = ImageUpload::style(FileUpload::make('avatar'), ImageUpload::VARIANT_SQUARE);
        $squareAttributes = $square->getExtraAttributes();

        $this->assertStringContainsString(
            ImageUpload::CSS_CLASS.'--'.ImageUpload::VARIANT_SQUARE,
            $this->classAttribute($squareAttributes),
        );
        $this->assertSame(ImageUpload::VARIANT_SQUARE, $squareAttributes['data-jalen-upload'] ?? null);
    }

    public function test_style_uses_boot_placeholder_instead_of_default_loading_text(): void
    {
        $upload = ImageUpload::style(FileUpload::make('cover')->disk('public'));
        $placeholder = $upload->getLoadingPlaceholder();

        $this->assertNotNull($placeholder);
        $html = $placeholder->render();

        $this->assertStringContainsString('jalen-upload-boot', $html);
        $this->assertStringContainsString('添加文件', $html);
        $this->assertStringNotContainsString('加载中', $html);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function classAttribute(array $attributes): string
    {
        $class = $attributes['class'] ?? '';

        if (is_array($class)) {
            return implode(' ', array_map(strval(...), $class));
        }

        return (string) $class;
    }
}
