<?php

namespace Jalen\FilamentTheme\VisualEdit\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Support\HtmlSanitizer;
use Jalen\FilamentTheme\VisualEdit\Contracts\VisualEditStore;
use Jalen\FilamentTheme\VisualEdit\VisualEdit;
use Throwable;

/**
 * 可挂到路由的可视化编辑保存入口。
 *
 * 子类实现 permission() 与 store()；请求体：{ "patches": { "path": "value" }, "html": ["path", …] }。
 * 前台会用 {!! !!} 直出的字段须在 htmlPaths() 声明（支持 * 通配），保存前统一过 HtmlSanitizer；
 * 客户端标记为 HTML 或值里含 "<" 的也会净化，不信任前端。
 */
abstract class SavesVisualEditPatches
{
    abstract protected function permission(): string;

    abstract protected function store(): VisualEditStore;

    /** @return list<string> 允许富文本的点路径，如 ['about_html', 'trust.*.desc'] */
    protected function htmlPaths(): array
    {
        return [];
    }

    public function __invoke(Request $request): JsonResponse
    {
        $admin = FoundationConfig::authUser() ?? auth('admin')->user();

        if (! VisualEdit::siteEnabled() || ! $admin instanceof AdminUser || ! $admin->hasPermission($this->permission())) {
            return response()->json([
                'code' => 403,
                'message' => '无权限进行前台可视化编辑，请先登录后台。',
                'data' => null,
            ], 403);
        }

        $validated = $request->validate([
            'patches' => ['required', 'array', 'min:1'],
            'html' => ['sometimes', 'array'],
        ]);

        /** @var array<string, mixed> $rawPatches */
        $rawPatches = $validated['patches'];
        $clientHtml = array_filter((array) ($validated['html'] ?? []), 'is_string');
        $patches = [];

        foreach ($rawPatches as $path => $value) {
            if (! is_string($path) || $path === '') {
                continue;
            }
            if (! is_string($value) && ! is_numeric($value) && $value !== null) {
                continue;
            }

            $value = (string) ($value ?? '');

            if ($this->isHtmlPath($path) || in_array($path, $clientHtml, true) || str_contains($value, '<')) {
                $value = HtmlSanitizer::clean($value);
            }

            $patches[$path] = $value;
        }

        if ($patches === []) {
            return response()->json([
                'code' => 422,
                'message' => '没有可保存的有效配置项。',
                'data' => null,
            ], 422);
        }

        try {
            $updated = $this->store()->applyPatches($patches);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'code' => 500,
                'message' => '写入失败，请稍后重试或查看服务器日志。',
                'data' => null,
            ], 500);
        }

        if ($updated <= 0) {
            return response()->json([
                'code' => 422,
                'message' => '没有可保存的有效配置项。',
                'data' => null,
            ], 422);
        }

        return response()->json([
            'code' => 200,
            'message' => '已保存 '.$updated.' 项修改',
            'data' => ['updated' => $updated],
        ]);
    }

    private function isHtmlPath(string $path): bool
    {
        foreach ($this->htmlPaths() as $pattern) {
            if (Str::is($pattern, $path)) {
                return true;
            }
        }

        return false;
    }
}
