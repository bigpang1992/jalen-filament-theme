<?php

namespace Jalen\FilamentTheme\Support\Image;

/**
 * 小图原样落盘前无损剥离元数据（EXIF / XMP / IPTC / 文本块），防 GPS、机型等隐私随图公开。
 * 只改容器结构、不重新编码像素；JPEG 带非默认方向时返回 null，交给调用方重编码（否则剥掉方向后图会躺倒）。
 */
final class MetadataStripper
{
  /** @return string|null null = 需要重编码 */
  public static function strip(string $bytes, string $mime): ?string
  {
    $mime = strtolower($mime);

    return match (true) {
      str_contains($mime, 'jpeg'), str_contains($mime, 'jpg') => self::jpeg($bytes),
      str_contains($mime, 'png') => self::png($bytes),
      str_contains($mime, 'webp') => self::webp($bytes),
      default => $bytes,
    };
  }

  private static function jpeg(string $bytes): ?string
  {
    if (substr($bytes, 0, 2) !== "\xFF\xD8") {
      return $bytes;
    }

    $out = "\xFF\xD8";
    $offset = 2;
    $length = strlen($bytes);

    while ($offset + 4 <= $length) {
      if ($bytes[$offset] !== "\xFF") {
        return $bytes;
      }

      $marker = ord($bytes[$offset + 1]);

      // SOS 之后是压缩数据，原样拷贝到结尾
      if ($marker === 0xDA) {
        return $out.substr($bytes, $offset);
      }

      $segmentLength = unpack('n', substr($bytes, $offset + 2, 2))[1];
      $segment = substr($bytes, $offset, $segmentLength + 2);

      if ($marker === 0xE1 && str_starts_with(substr($segment, 4), "Exif\0\0")) {
        $orientation = self::exifOrientation(substr($segment, 10));

        if ($orientation !== null && $orientation !== 1) {
          return null;
        }
      }

      // APP1（EXIF/XMP）、APP13（IPTC）、COM 注释丢弃；APP0/APP2(ICC)/量化表等保留
      if (! in_array($marker, [0xE1, 0xED, 0xFE], true)) {
        $out .= $segment;
      }

      $offset += $segmentLength + 2;
    }

    return $bytes;
  }

  private static function exifOrientation(string $tiff): ?int
  {
    $order = substr($tiff, 0, 2);
    $u16 = $order === 'II' ? 'v' : 'n';
    $u32 = $order === 'II' ? 'V' : 'N';

    if (! in_array($order, ['II', 'MM'], true) || strlen($tiff) < 8) {
      return null;
    }

    $ifd = unpack($u32, substr($tiff, 4, 4))[1];

    if ($ifd + 2 > strlen($tiff)) {
      return null;
    }

    $entries = unpack($u16, substr($tiff, $ifd, 2))[1];

    for ($i = 0; $i < $entries; $i++) {
      $entry = $ifd + 2 + $i * 12;

      if ($entry + 12 > strlen($tiff)) {
        return null;
      }

      if (unpack($u16, substr($tiff, $entry, 2))[1] === 0x0112) {
        return unpack($u16, substr($tiff, $entry + 8, 2))[1];
      }
    }

    return null;
  }

  private static function png(string $bytes): string
  {
    $signature = "\x89PNG\r\n\x1A\n";

    if (! str_starts_with($bytes, $signature)) {
      return $bytes;
    }

    $out = $signature;
    $offset = 8;
    $length = strlen($bytes);

    while ($offset + 12 <= $length) {
      $chunkLength = unpack('N', substr($bytes, $offset, 4))[1];
      $type = substr($bytes, $offset + 4, 4);
      $chunk = substr($bytes, $offset, $chunkLength + 12);

      if (! in_array($type, ['tEXt', 'zTXt', 'iTXt', 'eXIf', 'tIME'], true)) {
        $out .= $chunk;
      }

      $offset += $chunkLength + 12;

      if ($type === 'IEND') {
        break;
      }
    }

    return $out;
  }

  private static function webp(string $bytes): string
  {
    if (substr($bytes, 0, 4) !== 'RIFF' || substr($bytes, 8, 4) !== 'WEBP') {
      return $bytes;
    }

    $body = '';
    $offset = 12;
    $length = strlen($bytes);

    while ($offset + 8 <= $length) {
      $type = substr($bytes, $offset, 4);
      $size = unpack('V', substr($bytes, $offset + 4, 4))[1];
      $chunk = substr($bytes, $offset, 8 + $size + ($size % 2));

      if ($type === 'VP8X' && strlen($chunk) >= 9) {
        // 清掉 EXIF(0x08) / XMP(0x04) 标志位
        $chunk[8] = chr(ord($chunk[8]) & ~0x0C);
      }

      if (! in_array($type, ['EXIF', 'XMP '], true)) {
        $body .= $chunk;
      }

      $offset += 8 + $size + ($size % 2);
    }

    return 'RIFF'.pack('V', strlen($body) + 4).'WEBP'.$body;
  }
}
