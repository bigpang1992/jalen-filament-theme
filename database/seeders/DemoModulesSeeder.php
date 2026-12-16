<?php

namespace Database\Seeders;

use App\Enums\EmploymentType;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Address;
use App\Models\Blog\Author;
use App\Models\Blog\Post;
use App\Models\Blog\PostCategory;
use App\Models\Comment;
use App\Models\HR\Department;
use App\Models\HR\Employee;
use App\Models\HR\Expense;
use App\Models\HR\ExpenseLine;
use App\Models\HR\LeaveRequest;
use App\Models\HR\Project;
use App\Models\HR\Task;
use App\Models\HR\Timesheet;
use App\Models\Shop\Brand;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Payment;
use App\Models\Shop\Product;
use App\Models\Shop\ProductCategory;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;

/**
 * 精简版 filamentphp/demo 种子数据（数量远小于官方，便于本地演示徽章/列表）。
 */
class DemoModulesSeeder extends Seeder
{
    public function run(): void
    {
        AdminPermissions::sync();

        // composer setup 每次都会 db:seed，已有演示数据就跳过，避免重复造数
        if (Brand::query()->exists()) {
            $this->command?->info('演示数据已存在，跳过。');

            return;
        }

        $admin = AdminUser::query()->where('username', 'admin')->first()
            ?? AdminUser::query()->first();

        $this->command?->warn('创建商店数据…');
        $brands = Brand::factory()->count(6)
            ->has(Address::factory()->count(1))
            ->create();
        Brand::query()->update(['sort' => new Expression('id')]);

        $categories = ProductCategory::factory()->count(4)
            ->has(ProductCategory::factory()->count(2), 'children')
            ->create();

        $customers = Customer::factory()->count(20)
            ->has(Address::factory()->count(1))
            ->create();

        $products = Product::factory()->count(12)
            ->sequence(fn () => ['brand_id' => $brands->random()->id])
            ->hasAttached($categories->random(min(3, $categories->count())), ['created_at' => now(), 'updated_at' => now()])
            ->has(
                Comment::factory()->count(2)->state(fn () => [
                    'customer_id' => $customers->random()->id,
                ]),
            )
            ->create();
        $products->first()?->update(['is_visible' => true, 'qty' => 1, 'security_stock' => 5]);

        $orders = Order::factory()->count(30)
            ->sequence(fn () => [
                'customer_id' => fake()->boolean(85) ? $customers->random()->id : null,
                'created_at' => fake()->dateTimeBetween('-6 months', 'now'),
            ])
            ->has(Payment::factory()->count(1))
            ->has(
                OrderItem::factory()->count(rand(1, 3))
                    ->state(fn () => ['product_id' => $products->random()->id]),
                'orderItems',
            )
            ->create();

        if ($admin) {
            foreach ($orders->random(min(5, $orders->count())) as $order) {
                $customerName = $order->customer->name ?? '访客客户';
                Notification::make()
                    ->title('新订单')
                    ->icon('heroicon-o-shopping-bag')
                    ->body("{$customerName} 订购了 {$order->orderItems->count()} 件商品。")
                    ->actions([
                        Action::make('查看')
                            ->url(OrderResource::getUrl('edit', ['record' => $order])),
                    ])
                    ->sendToDatabase($admin);
            }
        }

        $this->command?->warn('创建博客数据…');
        $blogCategories = PostCategory::factory()->count(6)->create();
        $postTags = ['Laravel', 'PHP', 'Filament', '前端', '安全'];

        Author::factory()->count(4)
            ->has(
                Post::factory()->count(rand(2, 4))
                    ->has(
                        Comment::factory()->count(2)->state(fn () => [
                            'customer_id' => $customers->random()->id,
                        ]),
                    )
                    ->state(fn () => [
                        'post_category_id' => fake()->boolean(85) ? $blogCategories->random()->id : null,
                        'published_at' => fake()->boolean(80) ? fake()->dateTimeBetween('-1 year', 'now') : null,
                    ])
                    ->afterCreating(function (Post $post) use ($postTags): void {
                        $post->attachTags(fake()->randomElements($postTags, rand(1, 3)));
                    }),
                'posts',
            )
            ->create();

        $this->command?->warn('创建人力资源 / 项目数据…');
        $topDepartments = Department::factory()->count(3)->create();
        $childNames = collect(['前端', '后端', '运维', '测试'])->shuffle()->values();
        $childDepartments = new Collection;
        $childIndex = 0;

        foreach ($topDepartments as $parent) {
            $count = min(2, $childNames->count() - $childIndex);
            for ($i = 0; $i < $count; $i++) {
                $name = $childNames[$childIndex++];
                $childDepartments->push(Department::factory()->create([
                    'parent_id' => $parent->id,
                    'name' => $name,
                    'slug' => (Str::slug($name) ?: 'dept').'-'.$parent->id.'-'.$childIndex,
                ]));
            }
        }

        $allDepartments = $topDepartments->merge($childDepartments);

        $employees = Employee::factory()->count(25)
            ->state(fn () => [
                'department_id' => $allDepartments->random()->id,
                'hire_date' => fake()->dateTimeBetween('-3 years', 'now'),
            ])
            ->create();

        LeaveRequest::factory()->count(40)
            ->state(fn () => [
                'employee_id' => $employees->random()->id,
                'approver_id' => fake()->boolean(60) ? $employees->random()->id : null,
            ])
            ->create();

        $projects = Project::factory()->count(6)
            ->state(fn () => ['department_id' => $allDepartments->random()->id])
            ->create();

        $tasks = Task::factory()->count(30)
            ->state(fn () => [
                'project_id' => $projects->random()->id,
                'assigned_to' => fake()->boolean(80) ? $employees->random()->id : null,
            ])
            ->create();

        Timesheet::factory()->count(40)
            ->state(fn () => [
                'employee_id' => $employees->random()->id,
                'project_id' => $projects->random()->id,
                'task_id' => fake()->boolean(70) ? $tasks->random()->id : null,
            ])
            ->create();

        Expense::factory()->count(20)
            ->state(fn () => [
                'employee_id' => $employees->random()->id,
                'project_id' => fake()->boolean(50) ? $projects->random()->id : null,
            ])
            ->has(ExpenseLine::factory()->count(rand(1, 3)), 'expenseLines')
            ->create();

        // 覆盖少量全职员工，便于 HR 仪表盘
        $employees->take(5)->each(function (Employee $employee): void {
            $employee->update([
                'employment_type' => EmploymentType::FullTime,
                'salary' => fake()->numberBetween(60000, 140000),
            ]);
        });

        $this->command?->info('Demo 模块种子数据完成。');
    }
}
