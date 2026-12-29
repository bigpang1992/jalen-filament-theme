<?php

namespace Jalen\FilamentTheme\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

/**
 * Livewire 临时上传：把 PHP UPLOAD_ERR_* / post_max_size 溢出转成可读的 422 中文错误。
 *
 * 默认失败只会落到泛化的「上传失败」；本中间件在进 FileUploadController 前拦截，
 * 让 FilePond / Livewire 能展示具体原因（尤其是超体积）。
 */
class ClarifyLivewireUploadErrors
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($response = $this->rejectOversizedEmptyBody($request)) {
            return $response;
        }

        foreach ($this->uploadedFiles($request) as $file) {
            if ($file->getError() === UPLOAD_ERR_OK) {
                continue;
            }

            return $this->jsonError($this->messageForUploadError($file->getError()));
        }

        return $next($request);
    }

    /**
     * post_max_size 被超时时 PHP 会清空 POST/FILES，但 CONTENT_LENGTH 仍有值。
     */
    private function rejectOversizedEmptyBody(Request $request): ?JsonResponse
    {
        $contentLength = (int) $request->server('CONTENT_LENGTH', 0);
        if ($contentLength <= 0) {
            return null;
        }

        // JSON / 纯文本 POST 不会进 $_POST；空对象 {} 不能当成 multipart 超限。
        $contentType = strtolower((string) $request->header('CONTENT_TYPE', ''));
        $isFormBody = str_contains($contentType, 'multipart/form-data')
            || str_contains($contentType, 'application/x-www-form-urlencoded');
        if (! $isFormBody) {
            return null;
        }

        if (count($request->all()) > 0 || count($request->allFiles()) > 0) {
            return null;
        }

        return $this->jsonError(
            '请求体过大，超过服务器 post_max_size（'.ini_get('post_max_size').'）。请压缩文件后再上传。'
        );
    }

    /**
     * @return list<UploadedFile>
     */
    private function uploadedFiles(Request $request): array
    {
        $files = $request->file('files', []);
        if ($files instanceof UploadedFile) {
            return [$files];
        }

        if (! is_array($files)) {
            return [];
        }

        return array_values(array_filter(
            $files,
            static fn (mixed $file): bool => $file instanceof UploadedFile
        ));
    }

    private function messageForUploadError(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => '文件过大，超过服务器单文件上限（当前 '
                .ini_get('upload_max_filesize')
                .'）。请压缩后再上传。',
            UPLOAD_ERR_PARTIAL => '文件只上传了一部分，请重试。',
            UPLOAD_ERR_NO_FILE => '未检测到上传文件，请重新选择。',
            UPLOAD_ERR_NO_TMP_DIR => '服务器缺少临时目录，请联系管理员。',
            UPLOAD_ERR_CANT_WRITE => '服务器无法写入临时文件，请联系管理员。',
            UPLOAD_ERR_EXTENSION => '文件被 PHP 扩展拦截，请更换格式后重试。',
            default => '文件上传失败（错误码 '.$error.'），请压缩后重试或更换文件。',
        };
    }

    private function jsonError(string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'errors' => [
                'files.0' => [$message],
            ],
        ], 422);
    }
}
