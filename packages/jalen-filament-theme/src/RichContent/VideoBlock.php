<?php

namespace Jalen\FilamentTheme\RichContent;

use Filament\Actions\Action;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Support\AdminUpload;
use Jalen\FilamentTheme\Support\Image\FileLogic;
use Jalen\FilamentTheme\Support\RichEditorVideos;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * 富文本「插入视频」自定义块：本站磁盘落盘，前台使用原生 video（JS 增强为预览弹窗）播放。
 */
class VideoBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return RichEditorVideos::BLOCK_ID;
    }

    public static function getLabel(): string
    {
        return __('jalen-filament-theme::theme.rich_video_label');
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedVideoCamera;
    }

    public static function configureEditorAction(Action $action): Action
    {
        $maxKb = RichEditorVideos::videoMaxKilobytes();
        $limit = AdminUpload::formatMb($maxKb);

        return $action
            ->modalHeading(__('jalen-filament-theme::theme.rich_video_modal_heading'))
            ->modalDescription(__('jalen-filament-theme::theme.rich_video_modal_description'))
            ->schema([
                FileUpload::make('src')
                    ->label(__('jalen-filament-theme::theme.rich_video_field_file'))
                    ->disk(fn (): string => RichEditorVideos::disk())
                    ->directory(fn (): string => RichEditorVideos::datedDirectory())
                    ->visibility('public')
                    ->acceptedFileTypes(RichEditorVideos::MIMES)
                    ->rules(['mimes:'.implode(',', RichEditorVideos::EXTENSIONS)])
                    ->maxSize($maxKb)
                    ->required()
                    ->downloadable()
                    ->helperText(__('jalen-filament-theme::theme.rich_video_helper', ['limit' => $limit]))
                    ->saveUploadedFileUsing(static function (BaseFileUpload $component, TemporaryUploadedFile $file): string {
                        $disk = $component->getDiskName() ?: RichEditorVideos::disk();
                        $directory = trim((string) $component->getDirectory(), '/');
                        if ($directory === '') {
                            $directory = RichEditorVideos::datedDirectory();
                        }

                        $stem = $directory.'/'.Str::random(40);

                        return app(FileLogic::class)->storeAdminVideoAt($file, $stem, $disk);
                    }),
                TextInput::make('caption')
                    ->label(__('jalen-filament-theme::theme.rich_video_field_caption'))
                    ->maxLength(RichEditorVideos::MAX_CAPTION_LENGTH)
                    ->placeholder(__('jalen-filament-theme::theme.rich_video_field_caption_placeholder')),
            ]);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function getPreviewLabel(array $config): string
    {
        $caption = RichEditorVideos::sanitizeCaption($config['caption'] ?? '');

        return $caption !== ''
            ? __('jalen-filament-theme::theme.rich_video_preview_label_with_caption', ['caption' => $caption])
            : __('jalen-filament-theme::theme.rich_video_label');
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function toPreviewHtml(array $config): ?string
    {
        return self::toHtml($config, []);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $data
     */
    public static function toHtml(array $config, array $data): ?string
    {
        $stored = RichEditorVideos::firstStoredPath($config['src'] ?? '');
        $src = RichEditorVideos::publicUrlFromStoredPath($stored);
        if ($src === null) {
            return null;
        }

        $caption = RichEditorVideos::sanitizeCaption($config['caption'] ?? '');
        $html = '<figure class="'.RichEditorVideos::FIGURE_CLASS.'">'
            .'<video src="'.e($src).'" controls playsinline preload="metadata"></video>';

        if ($caption !== '') {
            $html .= '<figcaption>'.e($caption).'</figcaption>';
        }

        return $html.'</figure>';
    }
}
