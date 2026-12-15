<?php

namespace Jalen\FilamentTheme\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Filament Font 在 Windows 上用 DIRECTORY_SEPARATOR 拼相对 URL，HTML 会变成 inter\index.css。
 * 浏览器可能拒载；此处把泄漏进 href/src 的反斜杠改回正斜杠。
 */
final class NormalizeFilamentAssetPaths
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (DIRECTORY_SEPARATOR !== '\\') {
            return $response;
        }

        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return $response;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($contentType !== '' && ! str_contains($contentType, 'text/html')) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || $content === '' || ! str_contains($content, '\\')) {
            return $response;
        }

        // 只改 URL 属性里的路径分隔符，避免误伤 JS/JSON 字符串
        $fixed = preg_replace(
            '#\\b(href|src|data-jalen-apex)=\"([^\"\\x5c]*)\\x5c([^\"]*)\"#',
            '$1="$2/$3"',
            $content
        );

        if (! is_string($fixed)) {
            $fixed = str_replace('\\index.css', '/index.css', $content);
        }

        // 多重反斜杠路径（fonts\filament\...）整段归一
        while (is_string($fixed) && str_contains($fixed, '\\')) {
            $nextPass = preg_replace(
                '#\\b(href|src|data-jalen-apex)=\"([^\"\\x5c]*)\\x5c([^\"]*)\"#',
                '$1="$2/$3"',
                $fixed
            );
            if (! is_string($nextPass) || $nextPass === $fixed) {
                break;
            }
            $fixed = $nextPass;
        }

        if (is_string($fixed) && $fixed !== $content) {
            $response->setContent($fixed);
            $response->headers->set('X-Jalen-Asset-Path-Fix', '1');
        }

        return $response;
    }
}
