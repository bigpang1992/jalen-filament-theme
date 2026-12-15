<?php

namespace Jalen\FilamentTheme\VisualEdit\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\VisualEdit\Contracts\VisualEditStore;
use Throwable;

/**
 * 可挂到路由的可视化编辑保存入口。
 *
 * 子类实现 permission() 与 store()；请求体：{ "patches": { "path": "value" } }。
 */
abstract class SavesVisualEditPatches
{
    abstract protected function permission(): string;

    abstract protected function store(): VisualEditStore;

    public function __invoke(Request $request): JsonResponse
    {
        $admin = FoundationConfig::authUser() ?? auth('admin')->user();

        if (! $admin instanceof AdminUser || ! $admin->hasPermission($this->permission())) {
            return response()->json([
                'code' => 403,
                'message' => '无权限进行前台可视化编辑，请先登录后台。',
                'data' => null,
            ], 403);
        }

        $validated = $request->validate([
            'patches' => ['required', 'array', 'min:1'],
        ]);

        /** @var array<string, mixed> $rawPatches */
        $rawPatches = $validated['patches'];
        $patches = [];

        foreach ($rawPatches as $path => $value) {
            if (! is_string($path) || $path === '') {
                continue;
            }
            if (! is_string($value) && ! is_numeric($value) && $value !== null) {
                continue;
            }
            $patches[$path] = (string) ($value ?? '');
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
            return response()->json([
                'code' => 500,
                'message' => '写入失败：'.$e->getMessage(),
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
}
