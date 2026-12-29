<?php

namespace Jalen\FilamentTheme\Support;

use Closure;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Jalen\FilamentTheme\RichContent\VideoBlock;
use Jalen\FilamentTheme\Support\Image\FileLogic;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * 后台上传：体积上限 + 图片自动压缩（大图 webp，≤200KB 原样）。
 *
 * FileUpload 经 applyImageLimits 即启用压缩。
 */
final class AdminUpload
{
    public const DEFAULT_IMAGE_DESIRED_KB = 2048;

    public static function maxKilobytes(int $desiredKb): int
    {
        $desiredKb = max(1, $desiredKb);
        $phpKb = self::phpUploadMaxKilobytes();

        return $phpKb > 0 ? min($desiredKb, $phpKb) : $desiredKb;
    }

    public static function phpUploadMaxKilobytes(): int
    {
        $bytes = self::iniToBytes((string) ini_get('upload_max_filesize'));

        return $bytes > 0 ? (int) floor($bytes / 1024) : 0;
    }

    public static function videoMaxKilobytes(?int $desiredKb = null): int
    {
        return RichEditorVideos::videoMaxKilobytes($desiredKb);
    }

    /**
     * 为指定富文本编辑器启用「插入视频」自定义块。
     */
    public static function applyRichEditorVideo(RichEditor $editor): RichEditor
    {
        return $editor
            ->customBlocks([
                VideoBlock::class,
            ])
            ->minimalCustomBlockControls();
    }

    public static function skipCompressKilobytes(): int
    {
        return max(1, (int) floor(FileLogic::SKIP_COMPRESS_MAX_BYTES / 1024));
    }

    public static function sizeHint(int $desiredKb): string
    {
        return '单文件不超过 '.self::formatMb(self::maxKilobytes($desiredKb))
            .'（JPG / PNG / WebP / GIF）· 超过约 '.self::skipCompressKilobytes()
            .'KB 自动缩边转 webp，更小原样保留';
    }

    /**
     * @return array<string, string>
     */
    public static function validationMessages(int $desiredKb): array
    {
        $limit = self::formatMb(self::maxKilobytes($desiredKb));

        return [
            // max 同时作用在单文件体积和多图数量上，不能共用「2 MB」文案。
            'max.file' => ':attribute 不能超过 '.$limit.'，请压缩后再上传。',
            'max.array' => ':attribute 最多 :max 个。',
            'max' => ':attribute 不能超过 '.$limit.'，请压缩后再上传。',
            'image' => ':attribute 必须是图片（JPG、PNG、WebP、GIF 等）。',
            'required' => '请上传 :attribute。',
            'uploaded' => ':attribute 上传失败。常见原因：超过 '.$limit.'、格式不支持或网络中断，请压缩后重试。',
        ];
    }

    public static function applyImageLimits(FileUpload $upload, int $desiredKb = self::DEFAULT_IMAGE_DESIRED_KB): FileUpload
    {
        $maxKb = self::maxKilobytes($desiredKb);

        return self::compressImages(
            $upload
                // 方向转正一律由服务端 JpegExifOrientation 处理，避免 FilePond 预览与落盘不一致。
                ->orientImagesFromExif(false)
                ->maxSize($maxKb)
                ->helperText(self::sizeHint($desiredKb))
                ->validationMessages(self::validationMessages($desiredKb))
        );
    }

    public static function compressImages(FileUpload $upload): FileUpload
    {
        return $upload->saveUploadedFileUsing(self::saveAdminImageUsing());
    }

    /**
     * @return Closure(BaseFileUpload, TemporaryUploadedFile): (?string)
     */
    public static function saveAdminImageUsing(): Closure
    {
        return static function (BaseFileUpload $component, TemporaryUploadedFile $file): ?string {
            $directory = trim((string) $component->getDirectory(), '/');
            if ($directory === '') {
                $directory = 'uploads/'.date('Ymd');
            }

            $name = $component->getUploadedFileNameForStorage($file);
            $name = strtolower(basename(trim($name)));
            if ($name === '' || $name === '.webp') {
                $name = 'image.webp';
            }

            $stem = pathinfo($name, PATHINFO_FILENAME) ?: 'image';
            $disk = $component->getDiskName() ?: 'public';

            return app(FileLogic::class)->storeAdminImageAt(
                $file,
                $directory.'/'.$stem.'.webp',
                $disk,
            );
        };
    }

    public static function formatMb(int $kilobytes): string
    {
        $mb = round($kilobytes / 1024, 1);

        if (fmod($mb, 1.0) === 0.0) {
            return ((int) $mb).' MB';
        }

        return $mb.' MB';
    }

    public static function iniToBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '') {
            return 0;
        }

        if (! preg_match('/^(\d+)([KMG])?$/i', $value, $matches)) {
            return is_numeric($value) ? (int) $value : 0;
        }

        $n = (int) $matches[1];
        $unit = strtoupper($matches[2] ?? '');

        return match ($unit) {
            'G' => $n * 1024 * 1024 * 1024,
            'M' => $n * 1024 * 1024,
            'K' => $n * 1024,
            default => $n,
        };
    }
}
