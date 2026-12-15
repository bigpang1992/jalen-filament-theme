<?php

namespace Jalen\FilamentTheme;

use Filament\Forms\Components\FileUpload;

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

        return $upload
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
            ]);
    }

    /**
     * Dcat 多图：图集网格（商品额外图片等）。仍走 AdminUpload 压缩链路。
     *
     * @see ComponentCatalog::FIELD_UPLOAD_GALLERY
     */
    public static function gallery(FileUpload $upload, int $max = 6): FileUpload
    {
        return $upload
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
            ]);
    }
}
