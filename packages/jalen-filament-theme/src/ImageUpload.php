<?php

namespace Jalen\FilamentTheme;

use Filament\Forms\Components\FileUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

/**
 * Jalen Style 图片上传（JL-FIELD-UPLOAD）：对齐 Dcat Admin WebUploader 单图交互。
 *
 * 空态：主色「添加文件」按钮 +「或将文件拖到这里」；
 * 有图：filelist 卡（120×160、cover、文件名、成功角标、悬停预览/删除、上传进度）。
 * 磁盘/压缩请再包一层 AdminUpload::applyImageLimits；
 * 缩略图卡与大图预览由 components/image-lightbox 注入（主题 BODY_END）。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/picture-file-upload/8106
 * @see ComponentCatalog::FIELD_UPLOAD
 */
final class ImageUpload
{
    public const CSS_CLASS = 'jalen-image-upload';

    /** 横图封面：略宽预览卡（仍沿 Dcat 卡片骨架）。 */
    public const VARIANT_COVER = 'cover';

    /** 方图：贴近 Dcat 默认 120×160 卡。 */
    public const VARIANT_SQUARE = 'square';

    /**
     * Dcat zh_CN：admin.uploader.add_new_media / drag_file
     * FilePond 的 labelIdle 支持 HTML；.filepond--label-action 为点选热区。
     */
    public const PLACEHOLDER_HTML = '<span class="filepond--label-action jalen-upload-pick">添加文件</span><span class="jalen-upload-drag-hint">或将文件拖到这里</span>';

    /**
     * 给已有 FileUpload 套上 Dcat 风格单图 UI。
     *
     * @param  self::VARIANT_*  $variant
     */
    public static function style(FileUpload $upload, string $variant = self::VARIANT_COVER): FileUpload
    {
        $variant = $variant === self::VARIANT_SQUARE
            ? self::VARIANT_SQUARE
            : self::VARIANT_COVER;

        $isCover = $variant === self::VARIANT_COVER;
        $acceptedFileTypes = $upload->getAcceptedFileTypes();

        $upload = self::applyBootPlaceholder(
            $upload
                ->image()
                // 不用 imageEditor：居中铅笔不是 Dcat 预览卡交互
                ->panelLayout('compact')
                // 预览区高度对齐 Dcat .imgWrap（约 120px）
                ->imagePreviewHeight($isCover ? '118' : '120')
                ->imageResizeMode('cover')
                ->removeUploadedFileButtonPosition('right')
                ->uploadProgressIndicatorPosition('bottom')
                ->loadingIndicatorPosition('center')
                ->placeholder(self::PLACEHOLDER_HTML)
                ->uploadingMessage('上传中…')
                ->extraAttributes([
                    'class' => self::CSS_CLASS.' '.self::CSS_CLASS.'--'.$variant,
                    'data-jalen-upload' => $variant,
                ]),
        );

        return self::restoreAcceptedFileTypes($upload, $acceptedFileTypes);
    }

    /**
     * Dcat 多图：图集网格（商品额外图片等）。仍走 AdminUpload 压缩链路。
     *
     * @see ComponentCatalog::FIELD_UPLOAD_GALLERY
     */
    public static function gallery(FileUpload $upload, int $max = 6): FileUpload
    {
        $acceptedFileTypes = $upload->getAcceptedFileTypes();

        $upload = self::applyBootPlaceholder(
            $upload
                ->image()
                ->multiple()
                ->reorderable()
                ->maxFiles($max)
                ->panelLayout('grid')
                ->imagePreviewHeight('120')
                ->imageResizeMode('cover')
                ->removeUploadedFileButtonPosition('right')
                ->uploadProgressIndicatorPosition('bottom')
                ->loadingIndicatorPosition('center')
                ->placeholder(self::PLACEHOLDER_HTML)
                ->uploadingMessage('上传中…')
                ->extraAttributes([
                    'class' => self::CSS_CLASS.' '.self::CSS_CLASS.'--gallery',
                    'data-jalen-upload' => 'gallery',
                ]),
        );

        return self::restoreAcceptedFileTypes($upload, $acceptedFileTypes);
    }

    /**
     * style()/gallery() 会先走 image()；调用方已限制过的类型（如 favicon 的 ico/svg）要保留。
     *
     * @param  list<string>|null  $acceptedFileTypes
     */
    private static function restoreAcceptedFileTypes(FileUpload $upload, ?array $acceptedFileTypes): FileUpload
    {
        if ($acceptedFileTypes === null || $acceptedFileTypes === [] || $acceptedFileTypes === ['image/*']) {
            return $upload;
        }

        return $upload->acceptedFileTypes($acceptedFileTypes);
    }

    /**
     * FilePond 初始化前不要用「加载中」挡住字段：空态直接出上传区，有图先出预览。
     */
    public static function applyBootPlaceholder(FileUpload $upload): FileUpload
    {
        return $upload->loadingPlaceholder(
            static fn (FileUpload $component): View => self::bootPlaceholderView($component),
        );
    }

    public static function bootPlaceholderView(FileUpload $component): View
    {
        $variant = $component->getExtraAttributes()['data-jalen-upload'] ?? null;
        $variant = is_string($variant) && $variant !== '' ? $variant : null;

        return view('jalen-filament-theme::components.image-upload-boot', [
            'variant' => $variant,
            'files' => self::bootPreviewFiles($component),
        ]);
    }

    /**
     * @return list<array{url: string, name: string}>
     */
    public static function bootPreviewFiles(FileUpload $component): array
    {
        $fromComponent = self::bootPreviewFilesFromUploaded($component);
        if ($fromComponent !== []) {
            return $fromComponent;
        }

        $files = [];

        try {
            $rawState = $component->getRawState();
        } catch (Throwable) {
            return [];
        }

        foreach (Arr::wrap($rawState) as $file) {
            if ($file instanceof TemporaryUploadedFile) {
                continue;
            }

            if (! is_string($file) || blank($file) || str_contains($file, '..')) {
                continue;
            }

            $url = self::bootPreviewUrl($component, $file);
            if ($url === null) {
                continue;
            }

            $files[] = [
                'url' => $url,
                'name' => basename($file),
            ];
        }

        return $files;
    }

    /**
     * 优先走字段自己的 getUploadedFiles（Spatie 媒体库状态是 UUID，不能当磁盘路径）。
     *
     * @return list<array{url: string, name: string}>
     */
    private static function bootPreviewFilesFromUploaded(FileUpload $component): array
    {
        try {
            $uploaded = $component->getUploadedFiles();
        } catch (Throwable) {
            return [];
        }

        if (! is_array($uploaded) || $uploaded === []) {
            return [];
        }

        $files = [];

        foreach ($uploaded as $info) {
            if (! is_array($info)) {
                continue;
            }

            $url = $info['url'] ?? null;
            if (! is_string($url) || $url === '') {
                continue;
            }

            $name = $info['name'] ?? null;
            $path = parse_url($url, PHP_URL_PATH);
            $files[] = [
                'url' => $url,
                'name' => is_string($name) && $name !== ''
                    ? $name
                    : basename(is_string($path) && $path !== '' ? $path : 'image'),
            ];
        }

        return $files;
    }

    private static function bootPreviewUrl(FileUpload $component, string $file): ?string
    {
        try {
            $disk = $component->getDisk();

            if ($component->getVisibility() === 'private') {
                try {
                    return $disk->temporaryUrl($file, now()->addMinutes(30));
                } catch (Throwable) {
                    // 本地盘通常不支持临时 URL，回退普通地址。
                }
            }

            $url = $disk->url($file);

            return is_string($url) && $url !== '' ? $url : null;
        } catch (Throwable) {
            return null;
        }
    }
}
