<?php

declare(strict_types=1);

namespace Jalen\FilamentTheme;

/**
 * 组件库扩展条目（徽章 / 通知反馈 / 弹层抽屉 / 导航布局），避免 ComponentCatalog 主类膨胀。
 */
final class ComponentCatalogExtras
{
    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class: class-string|null, demo: string}>
     */
    public static function all(): array
    {
        return [
            self::item('badge-chip', '可移除芯片', '徽章', '筛选条件与多值标签芯片，带轻量移除按钮与悬停反馈。', 'badge-chip'),
            self::item('badge-counter', '计数角标', '徽章', '侧栏菜单、Tab 与消息图标旁的未读计数气泡。', 'badge-counter'),
            self::item('badge-dot', '状态点徽章', '徽章', '带静态/呼吸圆点的在线、审核中、异常等实时状态指示。', 'badge-dot'),
            self::item('notice-banner', '页内提示条', '通知反馈', '成功、信息、警告、危险四种语义横幅，支持附带操作链接。', 'notice-banner'),
            self::item('notice-empty', '空状态卡片', '通知反馈', '无数据或搜索无结果时的友好占位，含图标、说明与主按钮。', 'notice-empty'),
            self::item('notice-skeleton', '骨架屏占位', '通知反馈', '卡片与列表加载时的柔和流光占位，降低等待焦虑。', 'notice-skeleton'),
            self::item('overlay-confirm', '危险确认框', '弹层抽屉', '删除或重置前的二次确认卡片，明确影响范围与主次按钮。', 'overlay-confirm'),
            self::item('overlay-dropdown', '分组操作菜单', '弹层抽屉', '紧凑下拉菜单，含图标、快捷键提示、分隔线与危险项。', 'overlay-dropdown'),
            self::item('nav-breadcrumb', '面包屑导航', '导航布局', '清晰展示当前页面层级路径与可点击父级链接。', 'nav-breadcrumb'),
            self::item('nav-stepper', '横向步骤条', '导航布局', '展示多步流程的已完成、进行中与待处理状态。', 'nav-stepper'),
            self::item('nav-segmented', '分段切换器', '导航布局', '用于时间周期（日/周/月）或视图模式切换的胶囊分段控件。', 'nav-segmented'),
        ];
    }

    /**
     * @return array{id: string, name: string, category: string, summary: string, class: class-string|null, demo: string}
     */
    private static function item(
        string $id,
        string $name,
        string $category,
        string $summary,
        string $demo,
        ?string $class = null,
    ): array {
        return [
            'id' => $id,
            'name' => $name,
            'category' => $category,
            'summary' => $summary,
            'class' => $class,
            'demo' => $demo,
        ];
    }
}
