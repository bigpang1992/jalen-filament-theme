<?php

namespace Jalen\FilamentTheme\Foundation\Livewire;

use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Jalen\FilamentTheme\ImageUpload;
use Jalen\FilamentTheme\Support\AdminUpload;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * 组件库 JL-FIELD-UPLOAD / GALLERY 的可交互演示。
 *
 * 字段构造与正式表单相同（ImageUpload + AdminUpload）。
 * storeFiles(false)：预览留在 Livewire 临时文件上，不落 public 盘、不入库。
 */
final class UploadFieldDemo extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public const VARIANT_COVER = 'cover';

    public const VARIANT_GALLERY = 'gallery';

    #[Locked]
    public string $variant = self::VARIANT_COVER;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        if (! in_array($this->variant, [self::VARIANT_COVER, self::VARIANT_GALLERY], true)) {
            $this->variant = self::VARIANT_COVER;
        }

        $this->form->fill(
            $this->variant === self::VARIANT_GALLERY
                ? ['gallery' => []]
                : ['image' => null],
        );
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                AdminUpload::applyImageLimits($this->uploadField(), 2048)
                    ->storeFiles(false),
            ])
            ->statePath('data');
    }

    public function render(): View
    {
        return view('jalen-filament-theme::foundation.livewire.upload-field-demo');
    }

    private function uploadField(): FileUpload
    {
        if ($this->variant === self::VARIANT_GALLERY) {
            return ImageUpload::gallery(
                FileUpload::make('gallery')
                    ->label('图集')
                    ->disk('public')
                    ->directory('foundation/demo-uploads')
                    ->visibility('public'),
            );
        }

        return ImageUpload::style(
            FileUpload::make('image')
                ->label('封面')
                ->disk('public')
                ->directory('foundation/demo-uploads')
                ->visibility('public')
                ->nullable(),
            ImageUpload::VARIANT_COVER,
        );
    }
}
