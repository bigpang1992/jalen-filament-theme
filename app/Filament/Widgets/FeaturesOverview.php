<?php

namespace App\Filament\Widgets;

use App\Filament\DemoIconAlias;
use App\Filament\Pages\ShopDashboard;
use App\Filament\Resources\Blog\Authors\AuthorResource;
use App\Filament\Resources\Blog\Categories\CategoryResource as BlogCategoryResource;
use App\Filament\Resources\Blog\Posts\PostResource;
use App\Filament\Resources\HR\Departments\DepartmentResource;
use App\Filament\Resources\HR\Employees\EmployeeResource;
use App\Filament\Resources\HR\Expenses\ExpenseResource;
use App\Filament\Resources\HR\LeaveRequests\LeaveRequestResource;
use App\Filament\Resources\HR\Projects\ProjectResource;
use App\Filament\Resources\HR\Tasks\TaskResource;
use App\Filament\Resources\Shop\Brands\BrandResource;
use App\Filament\Resources\Shop\Customers\CustomerResource;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Blog\Post;
use App\Models\HR\Employee;
use App\Models\HR\Expense;
use App\Models\HR\Project;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Support\AppModules;
use App\Support\DemoModules;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;

class FeaturesOverview extends Widget
{
    protected string $view = 'filament.widgets.features-overview';

    protected int | string | array $columnSpan = 'full';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return DemoModules::enabled()
            && AppModules::enabled('shop')
            && AppModules::enabled('hr')
            && AppModules::enabled('projects')
            && AppModules::enabled('blog');
    }

    /**
     * @return array<int, array{name: string, icon: string, iconAlias: string, color: string, features: array<int, array{name: string, description: string, url: string, resource: string}>}>
     */
    public function getCategories(): array
    {
        $post = Post::query()->first();
        $order = Order::query()->first();
        $expense = Expense::query()->first();
        $product = Product::query()->first();
        $project = Project::query()->first();
        $employee = Employee::query()->first();

        return array_filter(array_map(
            fn (?array $category): ?array => $category && count($category['features']) > 0 ? $category : null,
            [
                $this->tablesCategory(),
                $this->formsCategory($order, $post, $product, $project, $employee, $expense),
                $this->filtersCategory(),
                $this->actionsCategory(),
                $this->infolistsCategory($post, $expense),
                $this->pageActionsCategory($order, $post, $expense),
                $this->navigationCategory($post, $product),
            ],
        ));
    }

    /**
     * @return array{name: string, icon: string, iconAlias: string, color: string, features: list<array{name: string, description: string, url: string, resource: string}>}
     */
    protected function tablesCategory(): array
    {
        return [
            'name' => '表格与列',
            'icon' => 'heroicon-o-table-cells',
            'iconAlias' => DemoIconAlias::WIDGETS_FEATURES_TABLES,
            'color' => 'blue',
            'features' => [
                ['name' => '可搜索与排序', 'description' => '全文搜索 + 列头排序', 'url' => ProductResource::getUrl('index'), 'resource' => '商品'],
                ['name' => '移动端自适应表格', 'description' => '文字较多的表格在小屏会收成可读的记录卡片', 'url' => CustomerResource::getUrl('index'), 'resource' => '客户'],
                ['name' => '图片列', 'description' => 'Spatie Media Library 缩略图', 'url' => ProductResource::getUrl('index'), 'resource' => '商品'],
                ['name' => '金额格式化', 'description' => '订单金额统一按美元展示，无需多余货币字段', 'url' => OrderResource::getUrl('index'), 'resource' => '订单'],
                ['name' => '列汇总', 'description' => '滚到表尾查看订单合计与运费汇总', 'url' => OrderResource::getUrl('index'), 'resource' => '订单'],
                ['name' => '行内编辑', 'description' => '点击状态单元格即可就地修改', 'url' => LeaveRequestResource::getUrl('index'), 'resource' => '请假申请'],
                ['name' => '表格分组', 'description' => '用表头分组图标切换分组', 'url' => OrderResource::getUrl('index'), 'resource' => '订单'],
                ['name' => '可切换列', 'description' => '点击表头列切换图标显示/隐藏列', 'url' => EmployeeResource::getUrl('index'), 'resource' => '员工'],
                ['name' => '颜色列', 'description' => '默认隐藏——用列切换启用「团队颜色」查看色块', 'url' => EmployeeResource::getUrl('index'), 'resource' => '员工'],
                ['name' => '列布局', 'description' => '自定义多行布局（拆分/堆叠）', 'url' => AuthorResource::getUrl('index'), 'resource' => '作者'],
                ['name' => '拖拽排序', 'description' => '打开表头重排开关后拖动行', 'url' => BrandResource::getUrl('index'), 'resource' => '品牌'],
                ['name' => '截断文本提示', 'description' => '悬停缩短的任务标题可看全文', 'url' => TaskResource::getUrl('index'), 'resource' => '任务'],
                ['name' => '可复制列', 'description' => '点击订单号、SKU、编号、邮箱即可复制', 'url' => OrderResource::getUrl('index'), 'resource' => '订单'],
            ],
        ];
    }

    /**
     * @return array{name: string, icon: string, iconAlias: string, color: string, features: list<array{name: string, description: string, url: string, resource: string}>}
     */
    protected function filtersCategory(): array
    {
        return [
            'name' => '筛选',
            'icon' => 'heroicon-o-funnel',
            'iconAlias' => DemoIconAlias::WIDGETS_FEATURES_FILTERS,
            'color' => 'violet',
            'features' => [
                ['name' => '查询构建器', 'description' => '点击表格上方的筛选图标', 'url' => ProductResource::getUrl('index'), 'resource' => '商品'],
                ['name' => '下拉筛选', 'description' => '打开筛选面板查看类型、部门等下拉条件', 'url' => EmployeeResource::getUrl('index'), 'resource' => '员工'],
                ['name' => '三态筛选', 'description' => '筛选面板中的「是否启用」三态开关', 'url' => EmployeeResource::getUrl('index'), 'resource' => '员工'],
                ['name' => '回收站筛选', 'description' => '切换软删除记录是否可见', 'url' => OrderResource::getUrl('index'), 'resource' => '订单'],
                ['name' => '内容上方筛选', 'description' => '点击表格上方折叠的筛选条展开', 'url' => ProductResource::getUrl('index'), 'resource' => '商品'],
            ],
        ];
    }

    /**
     * @return array{name: string, icon: string, iconAlias: string, color: string, features: list<array{name: string, description: string, url: string, resource: string}>}
     */
    protected function actionsCategory(): array
    {
        return [
            'name' => '表格操作',
            'icon' => 'heroicon-o-bolt',
            'iconAlias' => DemoIconAlias::WIDGETS_FEATURES_TABLE_ACTIONS,
            'color' => 'amber',
            'features' => [
                ['name' => '操作分组', 'description' => '行内「…」下拉可收纳多个操作', 'url' => ProductResource::getUrl('index'), 'resource' => '商品'],
                ['name' => '侧滑面板', 'description' => '对处理中订单点「发货」查看全高侧滑', 'url' => OrderResource::getUrl('index'), 'resource' => '订单'],
                ['name' => '表单弹窗', 'description' => '点「发送邮件」打开表单弹窗', 'url' => CustomerResource::getUrl('index'), 'resource' => '客户'],
                ['name' => '弹窗图标与颜色', 'description' => '点「…」再选「调整价格」查看自定义弹窗样式', 'url' => ProductResource::getUrl('index'), 'resource' => '商品'],
                ['name' => '自定义确认', 'description' => '对进行中的项目点「暂停」', 'url' => ProjectResource::getUrl('index'), 'resource' => '项目'],
                ['name' => 'URL 操作', 'description' => '点地球图标访问品牌官网', 'url' => BrandResource::getUrl('index'), 'resource' => '品牌'],
                ['name' => '工具提示', 'description' => '悬停行操作图标查看提示', 'url' => BrandResource::getUrl('index'), 'resource' => '品牌'],
                ['name' => '动态状态', 'description' => '点「…」——开关操作会随记录变化图标/文案/颜色', 'url' => EmployeeResource::getUrl('index'), 'resource' => '员工'],
                ['name' => '生命周期钩子', 'description' => '对草稿报销点「提交」——总额须大于 0', 'url' => ExpenseResource::getUrl('index'), 'resource' => '报销'],
                ['name' => '详情弹窗', 'description' => '行下拉里点「查看资料」打开只读侧滑', 'url' => EmployeeResource::getUrl('index'), 'resource' => '员工'],
                ['name' => '批量操作', 'description' => '勾选行后使用批量操作下拉', 'url' => ProductResource::getUrl('index'), 'resource' => '商品'],
                ['name' => '条件逻辑', 'description' => '不同订单状态下「…」菜单操作不同', 'url' => OrderResource::getUrl('index'), 'resource' => '订单'],
                ['name' => '弹窗底部额外操作', 'description' => '点「发货」后可见「发货并通知」', 'url' => OrderResource::getUrl('index'), 'resource' => '订单'],
            ],
        ];
    }

    /**
     * @return array{name: string, icon: string, iconAlias: string, color: string, features: list<array{name: string, description: string, url: string, resource: string}>}
     */
    protected function pageActionsCategory(?Model $order, ?Model $post, ?Model $expense): array
    {
        return [
            'name' => '页面与顶栏操作',
            'icon' => 'heroicon-o-rectangle-stack',
            'iconAlias' => DemoIconAlias::WIDGETS_FEATURES_PAGE_ACTIONS,
            'color' => 'rose',
            'features' => array_values(array_filter([
                $order ? ['name' => '复制记录', 'description' => '编辑页顶栏点「复制」', 'url' => OrderResource::getUrl('edit', ['record' => $order]), 'resource' => '订单'] : null,
                $post ? ['name' => '键盘快捷键', 'description' => '未发布文章查看页按 Cmd/Ctrl+Shift+P 快速发布', 'url' => PostResource::getUrl('view', ['record' => $post]), 'resource' => '文章'] : null,
                ['name' => '导出', 'description' => '列表页顶栏点「导出」', 'url' => AuthorResource::getUrl('index'), 'resource' => '作者'],
                ['name' => '导入', 'description' => '列表页顶栏点「导入」', 'url' => BlogCategoryResource::getUrl('index'), 'resource' => '文章分类'],
                ['name' => '操作徽章', 'description' => '顶栏「请假申请」按钮上的动态数量徽章', 'url' => EmployeeResource::getUrl('index'), 'resource' => '员工'],
                $expense ? ['name' => '状态工作流', 'description' => '报销详情页操作随状态变化', 'url' => ExpenseResource::getUrl('view', ['record' => $expense]), 'resource' => '报销'] : null,
            ])),
        ];
    }

    /**
     * @return array{name: string, icon: string, iconAlias: string, color: string, features: list<array{name: string, description: string, url: string, resource: string}>}
     */
    protected function formsCategory(?Model $order, ?Model $post, ?Model $product, ?Model $project, ?Model $employee, ?Model $expense): array
    {
        return [
            'name' => '表单',
            'icon' => 'heroicon-o-pencil-square',
            'iconAlias' => DemoIconAlias::WIDGETS_FEATURES_FORMS,
            'color' => 'emerald',
            'features' => array_values(array_filter([
                ['name' => '向导', 'description' => '创建表单顶部步进向导', 'url' => OrderResource::getUrl('create'), 'resource' => '订单'],
                $order ? ['name' => '重复项', 'description' => '订单明细表含已有行项目', 'url' => OrderResource::getUrl('edit', ['record' => $order]), 'resource' => '订单'] : null,
                $project ? ['name' => '构建器块', 'description' => '「计划」选项卡中的里程碑与任务组', 'url' => ProjectResource::getUrl('edit', ['record' => $project]), 'resource' => '项目'] : null,
                $post ? ['name' => '富文本编辑器', 'description' => '带现有内容的所见即所得编辑', 'url' => PostResource::getUrl('edit', ['record' => $post]), 'resource' => '文章'] : null,
                $product ? ['name' => '媒体上传', 'description' => '多图上传并可排序', 'url' => ProductResource::getUrl('edit', ['record' => $product]), 'resource' => '商品'] : null,
                ['name' => '颜色选择器', 'description' => '打开创建/编辑弹窗查看颜色字段', 'url' => DepartmentResource::getUrl('index'), 'resource' => '部门'],
                ['name' => '行内创建', 'description' => '客户下拉里点「+」可内嵌新建客户', 'url' => OrderResource::getUrl('create'), 'resource' => '订单'],
                $employee ? ['name' => '条件字段', 'description' => '切换「雇佣类型」可在薪资/时薪间切换', 'url' => EmployeeResource::getUrl('edit', ['record' => $employee]), 'resource' => '员工'] : null,
                $post ? ['name' => '标签输入', 'description' => '文章表单上的已有标签', 'url' => PostResource::getUrl('edit', ['record' => $post]), 'resource' => '文章'] : null,
                $expense ? ['name' => '响应式字段', 'description' => '编辑明细时总额会自动计算', 'url' => ExpenseResource::getUrl('edit', ['record' => $expense]), 'resource' => '报销'] : null,
                $employee ? ['name' => '表单选项卡', 'description' => '个人 / 雇佣 / 文档选项卡', 'url' => EmployeeResource::getUrl('edit', ['record' => $employee]), 'resource' => '员工'] : null,
            ])),
        ];
    }

    /**
     * @return array{name: string, icon: string, iconAlias: string, color: string, features: list<array{name: string, description: string, url: string, resource: string}>}
     */
    protected function infolistsCategory(?Model $post, ?Model $expense): array
    {
        return [
            'name' => '详情列表',
            'icon' => 'heroicon-o-eye',
            'iconAlias' => DemoIconAlias::WIDGETS_FEATURES_INFOLISTS,
            'color' => 'cyan',
            'features' => array_values(array_filter([
                $post ? ['name' => '富文本条目', 'description' => '格式化文本、图标、徽章与正文', 'url' => PostResource::getUrl('view', ['record' => $post]), 'resource' => '文章'] : null,
                $post ? ['name' => '媒体条目', 'description' => '展示 Spatie Media Library 图片', 'url' => PostResource::getUrl('view', ['record' => $post]), 'resource' => '文章'] : null,
                $expense ? ['name' => '可重复条目', 'description' => '表格样式展示关联记录', 'url' => ExpenseResource::getUrl('view', ['record' => $expense]), 'resource' => '报销'] : null,
            ])),
        ];
    }

    /**
     * @return array{name: string, icon: string, iconAlias: string, color: string, features: list<array{name: string, description: string, url: string, resource: string}>}
     */
    protected function navigationCategory(?Model $post, ?Model $product): array
    {
        return [
            'name' => '导航与页面',
            'icon' => 'heroicon-o-squares-2x2',
            'iconAlias' => DemoIconAlias::WIDGETS_FEATURES_NAVIGATION,
            'color' => 'gray',
            'features' => array_values(array_filter([
                ['name' => '导航徽章', 'description' => '侧栏项上的实时记录数', 'url' => OrderResource::getUrl('index'), 'resource' => '订单'],
                $post ? ['name' => '子导航', 'description' => '顶部在查看 / 编辑 / 评论间切换', 'url' => PostResource::getUrl('view', ['record' => $post]), 'resource' => '文章'] : null,
                ['name' => '页面选项卡', 'description' => '用选项卡过滤表格内容', 'url' => EmployeeResource::getUrl('index'), 'resource' => '员工'],
                ['name' => '延迟选项卡徽章', 'description' => '状态计数在页面后加载，不拖慢表格', 'url' => OrderResource::getUrl('index'), 'resource' => '订单'],
                ['name' => '仪表盘小组件', 'description' => '统计卡、折线图与订单表', 'url' => ShopDashboard::getUrl(), 'resource' => '商店'],
                ['name' => '页内管理记录', 'description' => '不离开列表页即可增删改作者', 'url' => AuthorResource::getUrl('index'), 'resource' => '作者'],
                $product ? ['name' => '关联管理器', 'description' => '表单下方的评论关联管理器', 'url' => ProductResource::getUrl('edit', ['record' => $product]), 'resource' => '商品'] : null,
                ['name' => '软删除', 'description' => '编辑页顶栏恢复/强制删除，筛选中有回收站', 'url' => OrderResource::getUrl('index'), 'resource' => '订单'],
                ['name' => '全局搜索', 'description' => 'Cmd/Ctrl+K 聚焦侧栏搜索', 'url' => ProductResource::getUrl('index'), 'resource' => '试一下'],
                $post ? ['name' => '管理关联记录', 'description' => '子导航「评论」进入子记录页', 'url' => PostResource::getUrl('comments', ['record' => $post]), 'resource' => '文章'] : null,
            ])),
        ];
    }
}
