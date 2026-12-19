<?php

namespace Jalen\FilamentTheme\Support\Image;

/**
 * 从 JPEG 二进制读取 EXIF Orientation，不依赖 php-exif 扩展。
 *
 * 精简 PHP 常未编入 exif.so；Intervention::orient() 此时会空转，
 * 手机竖拍图转 WebP 后方向会错。本类只解析 Orientation（tag 0x0112）。
 */
final class JpegExifOrientation
{
    private const TAG_ORIENTATION = 0x0112;

    /**
     * @return int|null 1–8；非 JPEG / 无 EXIF / 解析失败返回 null
     */
    public static function read(string $absolutePath): ?int
    {
        if ($absolutePath === '' || ! is_file($absolutePath)) {
            return null;
        }

        $handle = @fopen($absolutePath, 'rb');
        if ($handle === false) {
            return null;
        }

        try {
            $header = fread($handle, 2);
            if ($header !== "\xFF\xD8") {
                return null;
            }

            while (! feof($handle)) {
                $b = fread($handle, 1);
                if ($b === false || $b === '') {
                    return null;
                }
                if ($b !== "\xFF") {
                    return null;
                }
                do {
                    $b = fread($handle, 1);
                    if ($b === false || $b === '') {
                        return null;
                    }
                } while ($b === "\xFF");

                $type = ord($b);

                if ($type === 0xD9 || $type === 0xDA || $type === 0x00) {
                    return null;
                }

                $lengthBytes = fread($handle, 2);
                if ($lengthBytes === false || strlen($lengthBytes) < 2) {
                    return null;
                }

                $length = unpack('n', $lengthBytes)[1] ?? 0;
                if ($length < 2) {
                    return null;
                }

                $payloadLen = $length - 2;
                $payload = $payloadLen > 0 ? fread($handle, $payloadLen) : '';
                if ($payload === false || strlen($payload) < $payloadLen) {
                    return null;
                }

                if ($type === 0xE1 && str_starts_with($payload, "Exif\0\0")) {
                    return self::orientationFromExifTiff(substr($payload, 6));
                }
            }
        } finally {
            fclose($handle);
        }

        return null;
    }

    /**
     * @param  string  $tiff  Exif\0\0 之后的 TIFF 头与 IFD
     */
    private static function orientationFromExifTiff(string $tiff): ?int
    {
        if (strlen($tiff) < 8) {
            return null;
        }

        $endian = substr($tiff, 0, 2);
        $little = $endian === 'II';
        if (! $little && $endian !== 'MM') {
            return null;
        }

        $magic = self::unpackUint16(substr($tiff, 2, 2), $little);
        if ($magic !== 42) {
            return null;
        }

        $ifdOffset = self::unpackUint32(substr($tiff, 4, 4), $little);
        if ($ifdOffset < 8 || $ifdOffset + 2 > strlen($tiff)) {
            return null;
        }

        $entryCount = self::unpackUint16(substr($tiff, $ifdOffset, 2), $little);
        $entriesStart = $ifdOffset + 2;
        $entriesEnd = $entriesStart + ($entryCount * 12);
        if ($entriesEnd > strlen($tiff)) {
            return null;
        }

        for ($i = 0; $i < $entryCount; $i++) {
            $entry = substr($tiff, $entriesStart + ($i * 12), 12);
            $tag = self::unpackUint16(substr($entry, 0, 2), $little);
            if ($tag !== self::TAG_ORIENTATION) {
                continue;
            }

            $format = self::unpackUint16(substr($entry, 2, 2), $little);
            $components = self::unpackUint32(substr($entry, 4, 4), $little);
            if ($components < 1) {
                return null;
            }

            $value = match ($format) {
                3 => self::unpackUint16(substr($entry, 8, 2), $little),
                4 => self::unpackUint32(substr($entry, 8, 4), $little),
                default => null,
            };

            if ($value === null || $value < 1 || $value > 8) {
                return null;
            }

            return $value;
        }

        return null;
    }

    private static function unpackUint16(string $bytes, bool $little): int
    {
        if (strlen($bytes) < 2) {
            return 0;
        }

        return unpack($little ? 'v' : 'n', $bytes)[1] ?? 0;
    }

    private static function unpackUint32(string $bytes, bool $little): int
    {
        if (strlen($bytes) < 4) {
            return 0;
        }

        return unpack($little ? 'V' : 'N', $bytes)[1] ?? 0;
    }
}
