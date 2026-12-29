<?php

namespace Jalen\FilamentTheme;

/**
 * Soft+Compact 组件目录：唯一编号真源。
 *
 * 后续开发可直接说「用 JL-FIELD-UPLOAD」指示 AI 套用对应系统组件。
 * 编号一经发布勿改语义；废弃只标注 deprecated，不复用编号。
 */
final class ComponentCatalog
{
    public const CARD_BASIC = 'JL-CARD-BASIC';

    public const CARD_LINE = 'JL-CARD-LINE';

    public const CARD_DONUT = 'JL-CARD-DONUT';

    public const CARD_BAR = 'JL-CARD-BAR';

    public const CARD_ROUND = 'JL-CARD-ROUND';

    public const CARD_RADIAL = 'JL-CARD-RADIAL';

    public const CARD_SINGLE_ROUND = 'JL-CARD-SINGLE-ROUND';

    public const FORM_BLOCK = 'JL-FORM-BLOCK';

    public const FORM_COLUMN = 'JL-FORM-COLUMN';

    public const FORM_ROW = 'JL-FORM-ROW';

    public const FORM_TAB = 'JL-FORM-TAB';

    public const FORM_WIZARD = 'JL-FORM-WIZARD';

    public const FIELD_INPUT = 'JL-FIELD-INPUT';

    public const FIELD_TEXTAREA = 'JL-FIELD-TEXTAREA';

    public const FIELD_SELECT = 'JL-FIELD-SELECT';

    public const FIELD_TOGGLE = 'JL-FIELD-TOGGLE';

    public const FIELD_CHECKBOX = 'JL-FIELD-CHECKBOX';

    public const FIELD_UPLOAD = 'JL-FIELD-UPLOAD';

    public const FIELD_UPLOAD_GALLERY = 'JL-FIELD-UPLOAD-GALLERY';

    public const FIELD_SELECT_RESOURCE = 'JL-FIELD-SELECT-RESOURCE';

    public const FIELD_MARKDOWN = 'JL-FIELD-MARKDOWN';

    public const FIELD_ICON = 'JL-FIELD-ICON';

    public const FIELD_TAGS = 'JL-FIELD-TAGS';

    public const FIELD_LISTBOX = 'JL-FIELD-LISTBOX';

    public const FILTER_RIGHT = 'JL-FILTER-RIGHT';

    public const FILTER_PANEL = 'JL-FILTER-PANEL';

    public const FILTER_SELECTOR = 'JL-FILTER-SELECTOR';

    public const BTN_PRIMARY = 'JL-BTN-PRIMARY';

    public const BTN_SECONDARY = 'JL-BTN-SECONDARY';

    public const BTN_WARNING = 'JL-BTN-WARNING';

    public const BTN_DANGER = 'JL-BTN-DANGER';

    public const BTN_SUCCESS = 'JL-BTN-SUCCESS';

    public const BTN_OUTLINE = 'JL-BTN-OUTLINE';

    public const BTN_ICON = 'JL-BTN-ICON';

    public const BADGE_STATUS = 'JL-BADGE-STATUS';

    public const TABLE_SHELL = 'JL-TABLE-SHELL';

    public const TABLE_TOOLBAR = 'JL-TABLE-TOOLBAR';

    public const TABLE_EMPTY = 'JL-TABLE-EMPTY';

    public const TABLE_PAGINATION = 'JL-TABLE-PAGINATION';

    public const TABLE_TREE = 'JL-TABLE-TREE';

    public const TABLE_INLINE = 'JL-TABLE-INLINE';

    public const TABLE_DISPLAY_DOT = 'JL-TABLE-DISPLAY-DOT';

    public const TABLE_DISPLAY_BOOL = 'JL-TABLE-DISPLAY-BOOL';

    public const TABLE_DISPLAY_LABEL = 'JL-TABLE-DISPLAY-LABEL';

    public const TABLE_DISPLAY_PROGRESS = 'JL-TABLE-DISPLAY-PROGRESS';

    public const TABLE_QUICK_CREATE = 'JL-TABLE-QUICK-CREATE';

    public const TABLE_QUICK_EDIT = 'JL-TABLE-QUICK-EDIT';

    public const TABLE_EXPAND = 'JL-TABLE-EXPAND';

    public const TABLE_EXPORT = 'JL-TABLE-EXPORT';

    public const TABLE_EXPORT_EXCEL = 'JL-TABLE-EXPORT-EXCEL';

    public const TABLE_COPYABLE = 'JL-TABLE-COPYABLE';

    public const TABLE_QUICK_SEARCH = 'JL-TABLE-QUICK-SEARCH';

    public const TABLE_COLUMN_FILTER = 'JL-TABLE-COLUMN-FILTER';

    public const TABLE_SWITCH_GROUP = 'JL-TABLE-SWITCH-GROUP';

    public const TABLE_FIX_COLUMNS = 'JL-TABLE-FIX-COLUMNS';

    public const TABLE_HEADER_GROUP = 'JL-TABLE-HEADER-GROUP';

    public const STACK_NOTE_CODEGEN = 'JL-STACK-NOTE-CODEGEN';

    public const STACK_NOTE_PJAX = 'JL-STACK-NOTE-PJAX';

    public const STACK_NOTE_MULTI_APP = 'JL-STACK-NOTE-MULTI-APP';

    public const NOTICE_TOAST = 'JL-NOTICE-TOAST';

    public const OVERLAY_MODAL = 'JL-OVERLAY-MODAL';

    public const OVERLAY_SLIDEOVER = 'JL-OVERLAY-SLIDEOVER';

    public const NAV_SIDEBAR = 'JL-NAV-SIDEBAR';

    public const NAV_TOPBAR = 'JL-NAV-TOPBAR';

    public const AUTH_BRAND = 'JL-AUTH-BRAND';

    public const AUTH_LOGIN = 'JL-AUTH-LOGIN';

    public const DASH_KPI = 'JL-DASH-KPI';

    public const DASH_HERO = 'JL-DASH-HERO';

    public const DASH_LIST = 'JL-DASH-LIST';

    public const DASH_METER = 'JL-DASH-METER';

    public const DASH_QUICK = 'JL-DASH-QUICK';

    public const DASH_EMPTY = 'JL-DASH-EMPTY';

    public const COLOR_RMB_OVERVIEW = 'JL-COLOR-RMB-OVERVIEW';

    public const COLOR_RMB_1 = 'JL-COLOR-RMB-1';

    public const COLOR_RMB_5 = 'JL-COLOR-RMB-5';

    public const COLOR_RMB_10 = 'JL-COLOR-RMB-10';

    public const COLOR_RMB_20 = 'JL-COLOR-RMB-20';

    public const COLOR_RMB_50 = 'JL-COLOR-RMB-50';

    public const COLOR_RMB_100 = 'JL-COLOR-RMB-100';

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    public static function all(): array
    {
        return array_merge(
            self::metricItems(),
            self::formLayoutItems(),
            self::fieldItems(),
            self::filterItems(),
            self::buttonItems(),
            self::badgeItems(),
            self::tableItems(),
            self::feedbackItems(),
            self::overlayItems(),
            self::navItems(),
            self::authItems(),
            self::dashboardItems(),
            self::colorItems(),
            ComponentCatalogExtras::all(),
        );
    }

    /**
     * @return array<string, string>
     */
    public static function categories(): array
    {
        $labels = [];

        foreach (self::categoryCards() as $slug => $meta) {
            $labels[$slug] = $meta['label'];
        }

        return $labels;
    }

    /**
     * 分类索引卡：文案 + 图标键。
     *
     * @return array<string, array{label: string, blurb: string, icon: string}>
     */
    public static function categoryCards(): array
    {
        return [
            'metrics' => [
                'label' => '统计卡片',
                'blurb' => 'Soft 圆角 KPI 与 ApexCharts 趋势卡',
                'icon' => 'metrics',
            ],
            'forms' => [
                'label' => '表单分区',
                'blurb' => 'Section / 分栏 / Tabs / Wizard（胶囊控件）',
                'icon' => 'forms',
            ],
            'fields' => [
                'label' => '表单控件',
                'blurb' => 'Filament 字段 + JL 上传压缩与增强控件',
                'icon' => 'fields',
            ],
            'filters' => [
                'label' => '筛选',
                'blurb' => 'Panel / SlideOver 筛选与规格 Chip',
                'icon' => 'filters',
            ],
            'actions' => [
                'label' => '按钮动作',
                'blurb' => 'Soft 胶囊按钮：主次、警示、成功、图标',
                'icon' => 'actions',
            ],
            'badges' => [
                'label' => '徽章',
                'blurb' => 'Filament Badge 状态色在 Soft 下的观感',
                'icon' => 'badges',
            ],
            'table' => [
                'label' => '数据表格',
                'blurb' => '表格壳、工具栏、行内编辑与导出能力',
                'icon' => 'table',
            ],
            'feedback' => [
                'label' => '通知反馈',
                'blurb' => 'Filament Notification Toast',
                'icon' => 'feedback',
            ],
            'overlays' => [
                'label' => '弹层抽屉',
                'blurb' => 'Modal 与 SlideOver（大圆角窗体）',
                'icon' => 'overlays',
            ],
            'navigation' => [
                'label' => '导航布局',
                'blurb' => '侧栏主导航；搜索/通知落在侧栏',
                'icon' => 'navigation',
            ],
            'auth' => [
                'label' => '认证页',
                'blurb' => 'Soft+Compact 登录壳与品牌',
                'icon' => 'auth',
            ],
            'dashboard' => [
                'label' => '仪表盘',
                'blurb' => 'Foundation 仪表盘 KPI / 问候 / 快捷入口',
                'icon' => 'dashboard',
            ],
            'colors' => [
                'label' => '系统配色',
                'blurb' => '第五套人民币 1～100 元主色库（RmbColors）',
                'icon' => 'colors',
            ],
        ];
    }

    public static function categoryLabel(string $slug): ?string
    {
        return self::categoryCards()[$slug]['label'] ?? null;
    }

    /**
     * @return array{label: string, blurb: string, icon: string}|null
     */
    public static function categoryCard(string $slug): ?array
    {
        return self::categoryCards()[$slug] ?? null;
    }

    public static function categorySlugByLabel(string $label): ?string
    {
        $slug = array_search($label, self::categories(), true);

        return $slug === false ? null : $slug;
    }

    public static function isValidCategory(string $slug): bool
    {
        return array_key_exists($slug, self::categories());
    }

    /**
     * @return array<string, list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>>
     */
    public static function grouped(): array
    {
        $groups = [];

        foreach (self::categories() as $slug => $label) {
            $groups[$slug] = [];
        }

        foreach (self::all() as $item) {
            $slug = self::categorySlugByLabel($item['category']) ?? 'misc';
            $groups[$slug][] = $item;
        }

        return array_filter($groups, fn (array $items): bool => $items !== []);
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    public static function itemsForCategory(string $slug): array
    {
        return self::grouped()[$slug] ?? [];
    }

    public static function find(string $id): ?array
    {
        foreach (self::all() as $item) {
            if ($item['id'] === $id) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function metricItems(): array
    {
        return [
            self::item(self::CARD_BASIC, '基础 KPI 卡', '统计卡片', 'Soft 大圆角 KPI：标题、区间、主数值与涨跌脚注。', 'basic', Metrics\Card::class),
            self::item(self::CARD_LINE, '折线趋势卡', '统计卡片', '主数值 + Soft 卡片内折线/面积图。', 'line', Metrics\Line::class),
            self::item(self::CARD_DONUT, '圆环图卡', '统计卡片', '左右分栏：图例数值 + 圆环图。', 'donut', Metrics\Donut::class),
            self::item(self::CARD_BAR, '柱状图卡', '统计卡片', '左侧文案 + 右侧柱状图。', 'bar', Metrics\Bar::class),
            self::item(self::CARD_ROUND, '多环形卡', '统计卡片', '多进度环（多 series）。', 'round', Metrics\Round::class),
            self::item(self::CARD_RADIAL, '径向进度卡', '统计卡片', '单值半圆径向进度条。', 'radial', Metrics\RadialBar::class),
            self::item(self::CARD_SINGLE_ROUND, '单圆环卡', '统计卡片', '居中单环 + 中心百分比。', 'single-round', Metrics\SingleRound::class),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function formLayoutItems(): array
    {
        return [
            self::item(self::FORM_BLOCK, 'Section 分区', '表单分区', 'Filament Section：Soft 圆角卡片分组长表单。', 'form-block'),
            self::item(self::FORM_COLUMN, '多列网格', '表单分区', 'Schema columns：一屏并排多项字段。', 'form-column'),
            self::item(self::FORM_ROW, '同行字段', '表单分区', 'Fieldset + 响应式 columns，同行横排。', 'form-row'),
            self::item(self::FORM_TAB, 'Tabs 分区', '表单分区', 'Tabs 多组配置，适合设置页。', 'form-tab'),
            self::item(self::FORM_WIZARD, 'Wizard 分步', '表单分区', 'Wizard 逐步填写并校验；头部 Soft 圆角。', 'form-wizard', FormWizard::class),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function fieldItems(): array
    {
        return [
            self::item(self::FIELD_INPUT, '文本输入', '表单控件', 'TextInput：Soft 胶囊底、焦点主色描边。', 'field-input'),
            self::item(self::FIELD_TEXTAREA, '多行文本', '表单控件', 'Textarea：多行描述，圆角容器。', 'field-textarea'),
            self::item(self::FIELD_SELECT, '下拉选择', '表单控件', 'Select：胶囊触发器与 Soft 下拉面板。', 'field-select'),
            self::item(self::FIELD_TOGGLE, '开关', '表单控件', 'Toggle：胶囊轨道，开态主色森绿。', 'field-toggle'),
            self::item(self::FIELD_CHECKBOX, '复选框', '表单控件', 'CheckboxList：多选列表。', 'field-checkbox'),
            self::item(self::FIELD_UPLOAD, '图片上传', '表单控件', 'ImageUpload::style + AdminUpload 压缩预览卡。', 'field-upload', ImageUpload::class),
            self::item(self::FIELD_UPLOAD_GALLERY, '多图上传', '表单控件', 'ImageUpload::gallery：网格多图可排序。', 'field-upload-gallery', ImageUpload::class),
            self::item(self::FIELD_SELECT_RESOURCE, '弹窗选表', '表单控件', 'SelectResource：弹窗表格选关联记录。', 'field-select-resource', SelectResource::class),
            self::item(self::FIELD_MARKDOWN, 'Markdown', '表单控件', 'MarkdownEditor：工具栏精简。', 'field-markdown', MarkdownField::class),
            self::item(self::FIELD_ICON, '图标选择', '表单控件', 'IconPicker：选 Heroicon，入库 heroicon-o-*。', 'field-icon', IconPicker::class),
            self::item(self::FIELD_TAGS, '标签输入', '表单控件', 'TagsInput：回车/逗号添加标签。', 'field-tags', TagsField::class),
            self::item(self::FIELD_LISTBOX, '穿梭多选', '表单控件', '可搜索多选，适用于角色绑菜单等。', 'field-listbox', ListboxField::class),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function filterItems(): array
    {
        return [
            self::item(self::FILTER_RIGHT, '右侧滑出筛选', '筛选', 'TableFiltersDisplay::SlideOver：条件从右侧填写。', 'filter-right'),
            self::item(self::FILTER_PANEL, '下拉面板筛选', '筛选', 'TableFiltersDisplay::Panel：筛选以下拉展开（本 Panel 默认）。', 'filter-panel'),
            self::item(self::FILTER_SELECTOR, '规格 Chip 筛选', '筛选', 'SpecSelector：表格上方多维 chip。', 'filter-selector', SpecSelector::class),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function buttonItems(): array
    {
        $api = Buttons::class;

        return [
            self::item(self::BTN_PRIMARY, '主按钮', '按钮动作', 'Buttons::primary()：实心主色胶囊，保存/提交。', 'btn-primary', $api),
            self::item(self::BTN_SECONDARY, '次按钮', '按钮动作', 'Buttons::secondary()：灰底胶囊，取消等次要操作。', 'btn-secondary', $api),
            self::item(self::BTN_WARNING, '警告按钮', '按钮动作', 'Buttons::warning()：警示色，需留意的非破坏操作。', 'btn-warning', $api),
            self::item(self::BTN_DANGER, '危险按钮', '按钮动作', 'Buttons::danger()：破坏性操作；可 outlined 弱化。', 'btn-danger', $api),
            self::item(self::BTN_SUCCESS, '成功按钮', '按钮动作', 'Buttons::success()：通过/上架等正向确认。', 'btn-success', $api),
            self::item(self::BTN_OUTLINE, '描边按钮', '按钮动作', 'Buttons::outline()：中性线框，刷新/导出。', 'btn-outline', $api),
            self::item(self::BTN_ICON, '图标按钮', '按钮动作', 'Buttons::icon()：行内编辑/删除等紧凑操作。', 'btn-icon', $api),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function badgeItems(): array
    {
        return [
            self::item(self::BADGE_STATUS, '状态徽章', '徽章', 'Filament Badge：成功/警告/危险/信息/中性。', 'badge-status'),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function tableItems(): array
    {
        return [
            self::item(self::TABLE_SHELL, '表格外壳', '数据表格', 'Soft 圆角表壳：表头、行、悬停。', 'table-shell'),
            self::item(self::TABLE_TOOLBAR, '表格工具栏', '数据表格', '新增、批量、刷新、导出（TableToolbar）。', 'table-toolbar', TableToolbar::class),
            self::item(self::TABLE_EMPTY, '空状态', '数据表格', '无数据时的 Soft 空态示意。', 'table-empty'),
            self::item(self::TABLE_PAGINATION, '分页', '数据表格', '胶囊页码与每页条数。', 'table-pagination'),
            self::item(self::TABLE_TREE, '树形表', '数据表格', '可展开层级（菜单/权限树）。', 'table-tree'),
            self::item(self::TABLE_INLINE, '行内编辑', '数据表格', '开关 / 可编辑 / 下拉行内改值。', 'table-inline', TableInline::class),
            self::item(self::TABLE_DISPLAY_DOT, '列 · Dot', '数据表格', '色点状态列。', 'table-display-dot', TableDisplay::class),
            self::item(self::TABLE_DISPLAY_BOOL, '列 · Bool', '数据表格', '布尔勾叉列。', 'table-display-bool', TableDisplay::class),
            self::item(self::TABLE_DISPLAY_LABEL, '列 · Label', '数据表格', '彩色徽章标签列。', 'table-display-label', TableDisplay::class),
            self::item(self::TABLE_DISPLAY_PROGRESS, '列 · Progress', '数据表格', '0–100 进度条列。', 'table-display-progress', TableDisplay::class),
            self::item(self::TABLE_QUICK_CREATE, '快捷创建', '数据表格', '弹窗轻量表单快速创建。', 'table-quick-create', QuickCreate::class),
            self::item(self::TABLE_QUICK_EDIT, '快捷编辑', '数据表格', '弹窗轻量改字段。', 'table-quick-edit', QuickEdit::class),
            self::item(self::TABLE_EXPAND, '行展开', '数据表格', '行展开预览正文/详情。', 'table-expand', RowExpand::class),
            self::item(self::TABLE_EXPORT, 'CSV 导出', '数据表格', '导出当前筛选为 CSV。', 'table-export', TableToolbar::class),
            self::item(self::TABLE_EXPORT_EXCEL, 'Excel 导出', '数据表格', 'SpreadsheetML .xls，可用 Excel 打开。', 'table-export-excel', TableToolbar::class),
            self::item(self::TABLE_COPYABLE, '一键复制列', '数据表格', '点击复制编码 / Slug / URI。', 'table-copyable', TableCopyable::class),
            self::item(self::TABLE_QUICK_SEARCH, '顶栏快搜', '数据表格', '表格顶栏快捷搜索。', 'table-quick-search', TableQuickSearch::class),
            self::item(self::TABLE_COLUMN_FILTER, '列筛选', '数据表格', '列头 equal / like / between。', 'table-column-filter', TableColumnFilter::class),
            self::item(self::TABLE_SWITCH_GROUP, '开关组', '数据表格', '同行多布尔开关。', 'table-switch-group', TableInline::class),
            self::item(self::TABLE_FIX_COLUMNS, '固定列', '数据表格', '左右 sticky 固定列。', 'table-fix-columns', TableFixColumns::class),
            self::item(self::TABLE_HEADER_GROUP, '组合表头', '数据表格', '双表头 / 列分组。', 'table-header-group', TableHeaderGroup::class),
            self::item(self::STACK_NOTE_CODEGEN, '主题能力说明', '数据表格', 'CRUD 用 artisan make:filament-*；主题用 softCompactAppearance()。', 'stack-note-codegen'),
            self::item(self::STACK_NOTE_PJAX, '交互模型说明', '数据表格', '列表交互由 Livewire 驱动，无需 PJAX。', 'stack-note-pjax'),
            self::item(self::STACK_NOTE_MULTI_APP, '外观模式说明', '数据表格', '默认 Soft+Compact；可改 nativeAppearance() 回退官方默认。', 'stack-note-multi-app'),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function feedbackItems(): array
    {
        return [
            self::item(self::NOTICE_TOAST, 'Toast 通知', '通知反馈', 'Filament Notification：成功/警告/失败浮层。', 'notice-toast'),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function overlayItems(): array
    {
        return [
            self::item(self::OVERLAY_MODAL, '居中弹窗', '弹层抽屉', 'Modal：Soft 大圆角确认/表单窗。', 'overlay-modal'),
            self::item(self::OVERLAY_SLIDEOVER, '侧滑抽屉', '弹层抽屉', 'SlideOver：右侧详情或筛选。', 'overlay-slideover'),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function navItems(): array
    {
        return [
            self::item(self::NAV_SIDEBAR, '侧栏菜单', '导航布局', 'Soft 侧栏：默认/悬停/激活；无顶栏时主导航在此。', 'nav-sidebar'),
            self::item(self::NAV_TOPBAR, '侧栏搜索', '导航布局', 'softCompact 关闭顶栏后，全局搜索落在侧栏上方。', 'nav-topbar'),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function authItems(): array
    {
        return [
            self::item(self::AUTH_BRAND, '登录品牌', '认证页', 'Soft+Compact 登录页品牌区（站点名 / Logo）。', 'auth-brand'),
            self::item(self::AUTH_LOGIN, '登录表单', '认证页', '用户名/密码胶囊输入 + 主色登录按钮示意。', 'auth-login'),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function dashboardItems(): array
    {
        return [
            self::item(self::DASH_KPI, 'KPI 格', '仪表盘', 'Foundation 仪表盘可点击指标格。', 'dash-kpi'),
            self::item(self::DASH_HERO, '问候条', '仪表盘', '问候语 + 待办摘要 + 快捷按钮。', 'dash-hero'),
            self::item(self::DASH_LIST, '待办列表', '仪表盘', '审核队列行列表卡。', 'dash-list'),
            self::item(self::DASH_METER, '进度指标', '仪表盘', '上架率/审核完成率等进度条。', 'dash-meter'),
            self::item(self::DASH_QUICK, '快捷入口', '仪表盘', '常用页面链接组。', 'dash-quick'),
            self::item(self::DASH_EMPTY, '空状态', '仪表盘', '列表无数据时的完成态提示。', 'dash-empty'),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function colorItems(): array
    {
        return [
            self::item(self::COLOR_RMB_OVERVIEW, '人民币色板总览', '系统配色', '1～100 元六面额主色并排，含主色 / 深色 / 浅色 / 光变辅色。', 'color-rmb-overview', RmbColors::class),
            self::item(self::COLOR_RMB_1, '1 元 · 橄榄绿', '系统配色', '兰花 · 三潭印月（2019）。', 'color-rmb-1', RmbColors::class),
            self::item(self::COLOR_RMB_5, '5 元 · 紫色', '系统配色', '水仙 · 泰山（2020）。', 'color-rmb-5', RmbColors::class),
            self::item(self::COLOR_RMB_10, '10 元 · 蓝黑', '系统配色', '月季 · 长江三峡夔门（2019）。', 'color-rmb-10', RmbColors::class),
            self::item(self::COLOR_RMB_20, '20 元 · 棕色', '系统配色', '荷花 · 桂林山水（2019）；Soft+Compact 默认主色。', 'color-rmb-20', RmbColors::class),
            self::item(self::COLOR_RMB_50, '50 元 · 青绿', '系统配色', '菊花 · 布达拉宫（2019）。', 'color-rmb-50', RmbColors::class),
            self::item(self::COLOR_RMB_100, '100 元 · 红色', '系统配色', '梅花 · 人民大会堂（2015）。', 'color-rmb-100', RmbColors::class),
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
