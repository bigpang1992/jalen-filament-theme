<?php

namespace Jalen\FilamentTheme\VisualEdit\Contracts;

/**
 * 前台可视化编辑的增量写入契约。
 *
 * patches 键为点路径（如 hero_title、trust.3.title），值为纯文本或 HTML 字符串。
 */
interface VisualEditStore
{
    /**
     * @param  array<string, string>  $patches
     * @return int 实际写入条数
     */
    public function applyPatches(array $patches): int;
}
