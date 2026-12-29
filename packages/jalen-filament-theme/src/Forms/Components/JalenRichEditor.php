<?php

namespace Jalen\FilamentTheme\Forms\Components;

use Filament\Forms\Components\RichEditor as BaseRichEditor;
use Illuminate\Contracts\Support\Arrayable;
use Jalen\FilamentTheme\Support\RichEditorVideos;

/**
 * 富文本编辑器增强：回填 HTML 时把已存的本站 <video> 还原为 Filament 视频自定义块。
 *
 * 仅处理字符串形态且包含视频标签的 rawState；TipTap JSON 数组状态与图片附件逻辑完全透传。
 */
class JalenRichEditor extends BaseRichEditor
{
    /**
     * @param  array<string, mixed> | null  $hydratedDefaultState
     * @param  array<string, true>  $appliedStateCastPaths
     */
    public function hydrateState(?array &$hydratedDefaultState, bool $shouldCallHydrationHooks = true, bool $shouldApplyStateCasts = true, array &$appliedStateCastPaths = []): void
    {
        $this->restoreVideoBlocksInRawState();

        parent::hydrateState($hydratedDefaultState, $shouldCallHydrationHooks, $shouldApplyStateCasts, $appliedStateCastPaths);
    }

    /**
     * @param  array<string>  $statePaths
     */
    public function hydrateStatePartially(array $statePaths, bool $shouldCallHydrationHooks = true): void
    {
        $this->restoreVideoBlocksInRawState();

        parent::hydrateStatePartially($statePaths, $shouldCallHydrationHooks);
    }

    public function callAfterStateUpdated(bool $shouldBubbleToParents = true): static
    {
        $this->restoreVideoBlocksInRawState();

        return parent::callAfterStateUpdated($shouldBubbleToParents);
    }

    private function restoreVideoBlocksInRawState(): void
    {
        if (! RichEditorVideos::enabled()) {
            return;
        }

        $rawState = $this->getRawState();
        if ($rawState instanceof Arrayable || ! is_string($rawState) || $rawState === '') {
            return;
        }

        $restored = RichEditorVideos::toEditorHtml($rawState);
        if ($restored !== $rawState) {
            $this->rawState($restored);
        }
    }
}
