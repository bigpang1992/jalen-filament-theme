<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    if (! Schema::hasTable('admin_users')) {
      Schema::create('admin_users', function (Blueprint $table): void {
        $table->comment('后台管理员');
        $table->id();
        $table->string('username', 50)->unique()->comment('登录用户名');
        $table->string('password')->comment('密码哈希');
        $table->string('name', 50)->nullable()->comment('显示姓名');
        $table->string('avatar', 255)->nullable()->comment('头像路径或 URL');
        $table->string('locale', 10)->default('zh_CN')->comment('界面语言');
        $table->rememberToken();
        $table->timestamps();
      });
    }

    if (! Schema::hasTable('admin_roles')) {
      Schema::create('admin_roles', function (Blueprint $table): void {
        $table->comment('后台角色');
        $table->id();
        $table->string('name', 50)->comment('角色名称');
        $table->string('slug', 50)->unique()->comment('角色标识');
        $table->timestamps();
      });
    }

    if (! Schema::hasTable('admin_permissions')) {
      Schema::create('admin_permissions', function (Blueprint $table): void {
        $table->comment('后台权限点');
        $table->id();
        $table->string('name', 50)->comment('权限名称');
        $table->string('slug', 50)->unique()->comment('权限标识');
        $table->string('http_method', 255)->nullable()->comment('遗留 HTTP 方法');
        $table->string('http_path', 255)->nullable()->comment('遗留 HTTP 路径');
        $table->unsignedInteger('order')->default(0)->comment('排序');
        $table->unsignedBigInteger('parent_id')->default(0)->comment('父级 ID');
        $table->timestamps();
      });
    }

    if (! Schema::hasTable('admin_menu')) {
      Schema::create('admin_menu', function (Blueprint $table): void {
        $table->comment('后台侧栏菜单');
        $table->id();
        $table->unsignedBigInteger('parent_id')->default(0)->comment('父级菜单');
        $table->unsignedInteger('order')->default(0)->comment('排序');
        $table->string('title', 50)->comment('标题');
        $table->json('title_i18n')->nullable()->comment('多语言标题');
        $table->string('icon', 80)->nullable()->comment('图标');
        $table->string('uri', 50)->nullable()->comment('面板相对路径');
        $table->string('extension', 50)->default('')->comment('扩展');
        $table->boolean('show')->default(true)->comment('是否显示');
        $table->timestamps();
      });
    } elseif (! Schema::hasColumn('admin_menu', 'title_i18n')) {
      Schema::table('admin_menu', function (Blueprint $table): void {
        $table->json('title_i18n')->nullable()->after('title')->comment('多语言标题');
      });
    }

    if (! Schema::hasTable('admin_role_users')) {
      Schema::create('admin_role_users', function (Blueprint $table): void {
        $table->comment('管理员-角色');
        $table->unsignedBigInteger('role_id');
        $table->unsignedBigInteger('user_id');
        $table->primary(['role_id', 'user_id']);
      });
    }

    if (! Schema::hasTable('admin_role_permissions')) {
      Schema::create('admin_role_permissions', function (Blueprint $table): void {
        $table->comment('角色-权限');
        $table->unsignedBigInteger('role_id');
        $table->unsignedBigInteger('permission_id');
        $table->primary(['role_id', 'permission_id']);
      });
    }

    if (! Schema::hasTable('admin_role_menu')) {
      Schema::create('admin_role_menu', function (Blueprint $table): void {
        $table->comment('角色-菜单');
        $table->unsignedBigInteger('role_id');
        $table->unsignedBigInteger('menu_id');
        $table->timestamps();
        $table->primary(['role_id', 'menu_id']);
      });
    }

    if (! Schema::hasTable('foundation_site_settings')) {
      Schema::create('foundation_site_settings', function (Blueprint $table): void {
        $table->comment('Foundation 站点设置单例');
        $table->id();
        $table->string('site_name')->nullable()->comment('站点名称');
        $table->string('site_logo')->nullable()->comment('Logo 路径');
        $table->string('phone', 50)->nullable()->comment('电话');
        $table->string('email')->nullable()->comment('邮箱');
        $table->text('contact_note')->nullable()->comment('联系备注');
        $table->timestamps();
      });
    }

    if (Schema::hasTable('admin_users') && ! Schema::hasColumn('admin_users', 'locale')) {
      Schema::table('admin_users', function (Blueprint $table): void {
        $table->string('locale', 10)->default('zh_CN')->after('avatar')->comment('界面语言');
      });
    }
  }

  public function down(): void
  {
    Schema::dropIfExists('foundation_site_settings');
    // 遗留表可能与业务共用，默认不 drop RBAC 表。
  }
};