<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 纯商城分销 P2 表结构：FTC 协议签署留痕、异常风控预警、推广员/区域代理资格申请，
 * 并幂等补齐对应后台菜单入口。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dist_agreements')) {
            Schema::create('dist_agreements', function (Blueprint $table): void {
                $table->unsignedBigInteger('customer_id')->primary();
                $table->string('version', 20)->default('1.0');
                $table->timestamp('agreed_at');
                $table->string('ip', 45)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('dist_risk_flags')) {
            Schema::create('dist_risk_flags', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->index();
                $table->string('rule', 50)->index();
                $table->string('severity', 16)->default('medium'); // low | medium | high
                $table->string('detail', 255);
                $table->string('status', 20)->default('open')->index(); // open | resolved | ignored
                $table->unsignedBigInteger('resolved_by')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
                $table->unique(['order_id', 'customer_id', 'rule']);
            });
        }

        if (! Schema::hasTable('dist_applications')) {
            Schema::create('dist_applications', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('customer_id')->index();
                $table->string('type', 24)->default('distributor'); // distributor | region_agent
                $table->unsignedBigInteger('region_id')->nullable()->index();
                $table->string('social_channel', 160)->nullable();
                $table->string('note', 255)->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
                $table->unsignedBigInteger('admin_user_id')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_note', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('admin_menu')) {
            return;
        }

        $now = now();
        $parentId = (int) (DB::table('admin_menu')
            ->where('parent_id', 0)
            ->where('extension', 'module:shop')
            ->value('id') ?? 0);

        $entries = [
            ['uri' => 'shop/distribution/dashboard', 'title' => '分销总览', 'en' => 'Overview', 'icon' => 'heroicon-o-presentation-chart-line', 'order' => 110, 'show' => 0],
            ['uri' => 'shop/distribution/applications', 'title' => '资格申请审核', 'en' => 'Applications', 'icon' => 'heroicon-o-clipboard-document-check', 'order' => 120, 'show' => 0],
            ['uri' => 'shop/distribution/risk-flags', 'title' => '风控预警', 'en' => 'Risk Flags', 'icon' => 'heroicon-o-shield-exclamation', 'order' => 121, 'show' => 0],
        ];

        $adminRoleId = Schema::hasTable('admin_roles')
            ? DB::table('admin_roles')->where('slug', 'administrator')->value('id')
            : null;

        foreach ($entries as $entry) {
            $existing = DB::table('admin_menu')->where('uri', $entry['uri'])->first();
            $menuId = $existing
                ? (int) $existing->id
                : (int) DB::table('admin_menu')->insertGetId([
                    'parent_id' => $parentId,
                    'order' => $entry['order'],
                    'title' => $entry['title'],
                    'title_i18n' => json_encode(['en' => $entry['en']], JSON_UNESCAPED_UNICODE),
                    'icon' => $entry['icon'],
                    'uri' => $entry['uri'],
                    'extension' => 'module:shop',
                    'show' => $entry['show'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

            if ($adminRoleId !== null && Schema::hasTable('admin_role_menu')) {
                $linked = DB::table('admin_role_menu')
                    ->where('role_id', (int) $adminRoleId)
                    ->where('menu_id', $menuId)
                    ->exists();
                if (! $linked) {
                    DB::table('admin_role_menu')->insert([
                        'role_id' => (int) $adminRoleId,
                        'menu_id' => $menuId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // 数据与审计表保持向前
    }
};
