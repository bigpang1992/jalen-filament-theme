<?php

namespace Jalen\FilamentTheme;

/**
 * Jalen Style 组件目录：唯一编号真源。
 *
 * 后续开发可直接说「用 JL-CARD-LINE」指示 AI 套用对应系统组件。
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
                'label' => '数据统计卡片',
                'blurb' => 'KPI、折线、圆环、柱状与径向图',
                'icon' => 'metrics',
            ],
            'forms' => [
                'label' => '表单布局',
                'blurb' => 'Block / Column / Row / Tab / Wizard',
                'icon' => 'forms',
            ],
            'fields' => [
                'label' => '表单控件',
                'blurb' => '上传、图标、标签、穿梭选、Markdown 等',
                'icon' => 'fields',
            ],
            'filters' => [
                'label' => '表格筛选',
                'blurb' => '右侧滑出、下拉面板与规格 chip',
                'icon' => 'filters',
            ],
            'actions' => [
                'label' => '操作按钮',
                'blurb' => '主次、警示、图标等动作样式',
                'icon' => 'actions',
            ],
            'badges' => [
                'label' => '状态徽章',
                'blurb' => '上架、审核、拒绝等状态标签',
                'icon' => 'badges',
            ],
            'table' => [
                'label' => '数据表格',
                'blurb' => '工具栏、快捷编辑、导出、列筛、开关组等',
                'icon' => 'table',
            ],
            'feedback' => [
                'label' => '反馈通知',
                'blurb' => '成功 / 警告 / 失败 Toast',
                'icon' => 'feedback',
            ],
            'overlays' => [
                'label' => '弹层与抽屉',
                'blurb' => '居中确认框与侧滑详情',
                'icon' => 'overlays',
            ],
            'navigation' => [
                'label' => '导航结构',
                'blurb' => '侧栏菜单项与顶栏搜索',
                'icon' => 'navigation',
            ],
            'auth' => [
                'label' => '认证',
                'blurb' => '登录品牌块与登录表单卡',
                'icon' => 'auth',
            ],
            'dashboard' => [
                'label' => '仪表盘',
                'blurb' => '问候条、KPI、待办与快捷入口',
                'icon' => 'dashboard',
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
            self::item(self::CARD_BASIC, '基础统计卡片', '数据统计卡片', '无图表 KPI 卡：标题、下拉区间、主数值、涨跌脚注。', 'basic', Metrics\Card::class),
            self::item(self::CARD_LINE, '线性趋势图卡片', '数据统计卡片', '主数值 + 折线/曲线面积图。', 'line', Metrics\Line::class),
            self::item(self::CARD_DONUT, '圆环图卡片', '数据统计卡片', '左右分栏：图例数值 + 圆环图。', 'donut', Metrics\Donut::class),
            self::item(self::CARD_BAR, '柱状图卡片', '数据统计卡片', '左侧文案 + 右侧柱状图。', 'bar', Metrics\Bar::class),
            self::item(self::CARD_ROUND, '多环形图卡片', '数据统计卡片', '多进度环（多 series）。', 'round', Metrics\Round::class),
            self::item(self::CARD_RADIAL, '径向条形卡片', '数据统计卡片', '单值半圆径向进度条。', 'radial', Metrics\RadialBar::class),
            self::item(self::CARD_SINGLE_ROUND, '单圆环卡片', '数据统计卡片', '居中单环 + 中心百分比。', 'single-round', Metrics\SingleRound::class),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function formLayoutItems(): array
    {
        return [
            self::item(self::FORM_BLOCK, '表单布局 · Block', '表单布局', '字段按区块分组，适合长表单。', 'form-block'),
            self::item(self::FORM_COLUMN, '表单布局 · Column', '表单布局', '多列并排，适合一屏多项字段。', 'form-column'),
            self::item(self::FORM_ROW, '表单布局 · Row', '表单布局', 'Filament Fieldset + 响应式 columns：同行字段横排，dense / gridContainer。', 'form-row'),
            self::item(self::FORM_TAB, '表单布局 · Tab', '表单布局', '标签页分区，适合多组配置。', 'form-tab'),
            self::item(self::FORM_WIZARD, '分步表单 · Wizard', '表单布局', 'Dcat multipleSteps：逐步填写并校验。', 'form-wizard', FormWizard::class),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function fieldItems(): array
    {
        return [
            self::item(self::FIELD_INPUT, '文本输入框', '表单控件', '单行文本，含标签与焦点态。', 'field-input'),
            self::item(self::FIELD_TEXTAREA, '多行文本框', '表单控件', '多行描述/正文输入。', 'field-textarea'),
            self::item(self::FIELD_SELECT, '下拉选择', '表单控件', '单选下拉，含占位与选中态。', 'field-select'),
            self::item(self::FIELD_TOGGLE, '开关 Toggle', '表单控件', 'JL-FIELD-TOGGLE：矮轨道内嵌圆钮，开态主色。', 'field-toggle'),
            self::item(self::FIELD_CHECKBOX, '复选框', '表单控件', '多选勾选列表。', 'field-checkbox'),
            self::item(self::FIELD_UPLOAD, '图片上传', '表单控件', 'Dcat WebUploader：添加文件、拖拽、120×160 卡、悬停预览/删除。', 'field-upload', ImageUpload::class),
            self::item(self::FIELD_UPLOAD_GALLERY, '多图上传', '表单控件', 'Dcat 图集网格：多图、可排序、同款预览卡。', 'field-upload-gallery', ImageUpload::class),
            self::item(self::FIELD_SELECT_RESOURCE, '弹窗选表', '表单控件', 'Dcat selectResource：弹窗表格选关联记录。', 'field-select-resource', SelectResource::class),
            self::item(self::FIELD_MARKDOWN, 'Markdown 编辑器', '表单控件', 'Dcat Markdown 组件皮，工具栏精简。', 'field-markdown', MarkdownField::class),
            self::item(self::FIELD_ICON, '图标选择器', '表单控件', 'Dcat iconpicker：可视化选 Heroicon，入库 heroicon-o-*。', 'field-icon', IconPicker::class),
            self::item(self::FIELD_TAGS, '标签输入', '表单控件', 'Dcat tags：回车/逗号添加标签，SEO 关键词等。', 'field-tags', TagsField::class),
            self::item(self::FIELD_LISTBOX, '左右穿梭多选', '表单控件', 'Dcat listbox：可搜索多选，角色绑菜单等。', 'field-listbox', ListboxField::class),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function filterItems(): array
    {
        return [
            self::item(self::FILTER_RIGHT, '列表筛选 · 右侧滑出', '表格筛选', '筛选条件从右侧滑出填写。', 'filter-right'),
            self::item(self::FILTER_PANEL, '列表筛选 · 下拉面板', '表格筛选', '筛选条件以下拉面板展开。', 'filter-panel'),
            self::item(self::FILTER_SELECTOR, '规格筛选器', '表格筛选', 'Dcat Selector：表格上方 chip 多维筛选。', 'filter-selector', SpecSelector::class),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function buttonItems(): array
    {
        $api = Buttons::class;

        return [
            self::item(self::BTN_PRIMARY, '主按钮', '操作按钮', 'Buttons::primary()：实心主色，保存/提交/新增。', 'btn-primary', $api),
            self::item(self::BTN_SECONDARY, '次按钮', '操作按钮', 'Buttons::secondary()：灰底实心，取消等次要。', 'btn-secondary', $api),
            self::item(self::BTN_WARNING, '警告按钮', '操作按钮', 'Buttons::warning()：警示色，需留意非破坏操作。', 'btn-warning', $api),
            self::item(self::BTN_DANGER, '危险按钮', '操作按钮', 'Buttons::danger()：实心危险；弱化用 danger(outlined:true)。', 'btn-danger', $api),
            self::item(self::BTN_SUCCESS, '成功按钮', '操作按钮', 'Buttons::success()：正向确认（通过/上架）。', 'btn-success', $api),
            self::item(self::BTN_OUTLINE, '描边按钮', '操作按钮', 'Buttons::outline()：中性线框，工具栏刷新/导出。', 'btn-outline', $api),
            self::item(self::BTN_ICON, '图标按钮', '操作按钮', 'Buttons::icon()：行内编辑/删除等紧凑操作。', 'btn-icon', $api),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function badgeItems(): array
    {
        return [
            self::item(self::BADGE_STATUS, '状态徽章组', '状态徽章', '成功/警告/危险/信息/中性标签。', 'badge-status'),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function tableItems(): array
    {
        return [
            self::item(self::TABLE_SHELL, '表格外壳', '数据表格', '表头 + 行 + 行悬停。', 'table-shell'),
            self::item(self::TABLE_TOOLBAR, '表格工具栏', '数据表格', 'Dcat Tools：新增 + 批量操作 + 刷新 + 导出。', 'table-toolbar', TableToolbar::class),
            self::item(self::TABLE_EMPTY, '表格空状态', '数据表格', '无数据时的空态示意。', 'table-empty'),
            self::item(self::TABLE_PAGINATION, '分页条', '数据表格', '页码与每页条数。', 'table-pagination'),
            self::item(self::TABLE_TREE, '树形表格', '数据表格', '可展开层级（菜单/权限树）。', 'table-tree'),
            self::item(self::TABLE_INLINE, '行内编辑', '数据表格', 'Dcat switch / editable / select 行内改值。', 'table-inline', TableInline::class),
            self::item(self::TABLE_DISPLAY_DOT, '列展示 · Dot', '数据表格', '色点状态列。', 'table-display-dot', TableDisplay::class),
            self::item(self::TABLE_DISPLAY_BOOL, '列展示 · Bool', '数据表格', '✓ / ✗ 布尔列。', 'table-display-bool', TableDisplay::class),
            self::item(self::TABLE_DISPLAY_LABEL, '列展示 · Label', '数据表格', '彩色徽章标签列。', 'table-display-label', TableDisplay::class),
            self::item(self::TABLE_DISPLAY_PROGRESS, '列展示 · Progress', '数据表格', '0–100 进度条列。', 'table-display-progress', TableDisplay::class),
            self::item(self::TABLE_QUICK_CREATE, '快捷创建', '数据表格', 'Dcat quickCreate：弹窗轻量表单秒建。', 'table-quick-create', QuickCreate::class),
            self::item(self::TABLE_QUICK_EDIT, '快捷编辑', '数据表格', 'Dcat quickEdit：弹窗轻量改字段，不进整页。', 'table-quick-edit', QuickEdit::class),
            self::item(self::TABLE_EXPAND, '行展开预览', '数据表格', 'Dcat expand：弹窗预览正文/详情。', 'table-expand', RowExpand::class),
            self::item(self::TABLE_EXPORT, 'CSV 导出', '数据表格', '导出当前筛选结果为 CSV。', 'table-export', TableToolbar::class),
            self::item(self::TABLE_EXPORT_EXCEL, 'Excel 导出', '数据表格', 'SpreadsheetML .xls，运营可直接用 Excel 打开。', 'table-export-excel', TableToolbar::class),
            self::item(self::TABLE_COPYABLE, '一键复制列', '数据表格', 'Dcat copyable：点击复制编码/Slug/URI。', 'table-copyable', TableCopyable::class),
            self::item(self::TABLE_QUICK_SEARCH, '顶栏快捷搜索', '数据表格', 'Dcat quickSearch：表格顶栏搜索皮。', 'table-quick-search', TableQuickSearch::class),
            self::item(self::TABLE_COLUMN_FILTER, '列筛选', '数据表格', 'Dcat 列头 equal/like/between 筛选。', 'table-column-filter', TableColumnFilter::class),
            self::item(self::TABLE_SWITCH_GROUP, '开关组', '数据表格', 'Dcat switchGroup：同行多布尔开关。', 'table-switch-group', TableInline::class),
            self::item(self::TABLE_FIX_COLUMNS, '固定列', '数据表格', 'Dcat fixColumns：左右 sticky 固定。', 'table-fix-columns', TableFixColumns::class),
            self::item(self::TABLE_HEADER_GROUP, '组合表头', '数据表格', 'Dcat 双表头 / 列分组。', 'table-header-group', TableHeaderGroup::class),
            self::item(self::STACK_NOTE_CODEGEN, '代码生成器（说明）', '数据表格', 'Dcat 可视化 CRUD 生成器 → 本栈用 artisan make:filament-*。', 'stack-note-codegen'),
            self::item(self::STACK_NOTE_PJAX, 'PJAX（说明）', '数据表格', 'Dcat pjax 无刷新 → 本栈 Livewire 全页/片段更新，无需移植。', 'stack-note-pjax'),
            self::item(self::STACK_NOTE_MULTI_APP, '多应用（说明）', '数据表格', 'Dcat 多后台 → 本仓单 Panel；多 Panel 可另开 Filament Panel。', 'stack-note-multi-app'),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function feedbackItems(): array
    {
        return [
            self::item(self::NOTICE_TOAST, 'Toast 通知', '反馈通知', '成功/警告/失败浮层提示。', 'notice-toast'),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function overlayItems(): array
    {
        return [
            self::item(self::OVERLAY_MODAL, '居中弹窗', '弹层与抽屉', '确认框/表单弹窗。', 'overlay-modal'),
            self::item(self::OVERLAY_SLIDEOVER, '侧滑抽屉', '弹层与抽屉', '右侧滑出详情或筛选。', 'overlay-slideover'),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function navItems(): array
    {
        return [
            self::item(self::NAV_SIDEBAR, '侧栏菜单项', '导航结构', '默认/悬停/当前激活态。', 'nav-sidebar'),
            self::item(self::NAV_TOPBAR, '顶栏搜索', '导航结构', '全局搜索输入示意。', 'nav-topbar'),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function authItems(): array
    {
        return [
            self::item(self::AUTH_BRAND, '登录品牌块', '认证', '登录页顶部品牌标识。', 'auth-brand'),
            self::item(self::AUTH_LOGIN, '登录表单卡', '认证', '用户名/密码登录卡片示意。', 'auth-login'),
        ];
    }

    /**
     * @return list<array{id: string, name: string, category: string, summary: string, class?: class-string|null, demo: string}>
     */
    private static function dashboardItems(): array
    {
        return [
            self::item(self::DASH_KPI, '仪表盘 KPI 格', '仪表盘', '可点击数据指标格。', 'dash-kpi'),
            self::item(self::DASH_HERO, '仪表盘问候条', '仪表盘', '问候语 + 待办摘要 + 快捷按钮。', 'dash-hero'),
            self::item(self::DASH_LIST, '待办列表卡', '仪表盘', '审核队列行列表。', 'dash-list'),
            self::item(self::DASH_METER, '进度条指标', '仪表盘', '上架率/审核完成率等。', 'dash-meter'),
            self::item(self::DASH_QUICK, '快捷入口', '仪表盘', '常用页面链接组。', 'dash-quick'),
            self::item(self::DASH_EMPTY, '空状态提示', '仪表盘', '列表无数据时的完成态。', 'dash-empty'),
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
