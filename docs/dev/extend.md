# 新增前台/移动端/后台与改代码

返回索引：[`../developer.md`](../developer.md)

## 加前台页

1. 在 `resources/views/front/` 新增页面，继承 `front.layouts.app`。
2. 在 `routes/web.php` 挂上前台路由：默认语言无前缀，其它语言 `/{locale}/...`，默认语言前缀 301 到无前缀页。
3. 导航能点进该页。品牌名用站点设置，不要写死。
4. 样式只用本地 CSS。禁止外链。
5. 控制器用 `FrontView::page('front.xxx', $data)` 返回页面，并在 `resources/views/front/mobile/` 下补同路径的移动版。
6. 验收：新页面与 `css/front.css` 为 200；HTML 无未授权 CDN；页面有布局。移动版在 `tests/Feature/Mobile/` 对应测试里加入 `assertMobileParity()`。

## 移动端前台

- 同一网址按设备输出两套模板。`DetectFrontDevice` 中间件依次看 `FRONT_MOBILE_ENABLED`、偏好 Cookie `jalen_front_view`、`Sec-CH-UA-Mobile` 和 User-Agent。平板默认电脑版。配置在 `config/front-mobile.php`，设 `FRONT_MOBILE_ENABLED=false` 可整体关闭移动端。
- `FrontView::page('front.shop.index')` 在手机上渲染 `front.mobile.shop.index`。缺少移动模板时回退电脑版并加载 `front-mobile-fallback.css`，本地和测试环境会记日志；`FrontDeviceTest` 要求每个前台页面都有移动模板。
- 手动切换：`POST /view-mode`（`front.view-mode`），带 CSRF 和限流，`return` 只接受站内路径。电脑版页脚有「手机版」入口，移动版菜单和页脚有「电脑版」入口。
- HTML 响应带 `Vary: User-Agent, Sec-CH-UA-Mobile, Cookie`。前面有页面缓存或 CDN 时，需要按设备区分缓存键。
- 两端共用 `front/layouts/partials/seo.blade.php`。页面数据组装放在 `app/Support/FrontPage/`，由 `FrontPageComposers` 同时注入电脑版和移动版视图。
- 移动布局 `front.mobile.layouts.app`：`$mobileBack` 返回地址，`$mobileTitle` 顶栏标题，`$mobileChrome = 'focus'` 隐藏底部导航，`@section('mobile_actions')` 输出吸底操作栏。账号类页面可用 `front.mobile.layouts.account` 和 `@section('account')`。
- 组件在 `front/mobile/components/`，用 `<x-m::card>` 这类写法。分页用 `$items->links('front.mobile.pagination')`。
- 样式和脚本：`public/css/front-mobile.css` 加 `front-mobile-{starter,cms,landing,shop,account,forum}.css`，`public/js/front-mobile*.js`。`MobileAssets` 按页面挑选资源，新增页面目录时在 `AREAS` 登记。导航由 `MobileNav` 生成。
- 文案：`lang/*/front_mobile.php` 和 `front_mobile_{content,shop,account,forum}.php`，8 种语言键保持一致。
- 测试继承 `Tests\MobileTestCase`。默认测试请求仍是电脑版。

## 加后台内容管理

1. 业务 Resource 放在 `app/Filament/Resources/`，不要放进主题包。
2. 挂到 admin Panel，菜单可见。
3. 权限按 Foundation 惯例注册。业务权限点写到宿主 `config/jalen-foundation.php` 的 `permission_modules`，或走 `AdminPermissions::registerModule`。
4. 图片字段使用主题上传组件，并套体积与压缩限制。不要再叠加头像模式。
5. 先打通后台新增、编辑、列表。使用者没要求时，不必同时做前台列表。
6. 验收：触及 PHP 则 `php -l`；能说明后台从哪个菜单进入。若本地已启动且能登录，再实际打开列表确认。

图片字段标准写法：

```php
AdminUpload::applyImageLimits(
    ImageUpload::style(
        FileUpload::make('…')->disk('public')->directory('…')->nullable(),
        ImageUpload::VARIANT_COVER
    ),
    2048
);
```

头像用方形变体。预览依赖主题已注入的缩略图组件，不要把它当成静态资源去发布。

## 改代码时

| 要改什么 | 去哪里 |
|---|---|
| 后台路径 | `.env` 的 `ADMIN_PATH`、`config/jalen-foundation.php`、Panel 路径 |
| 登录页外观 | 主题包内登录样式、登录品牌视图、屏保脚本，改完同步到 `public/` |
| 个人资料、自己的头像 | `app/Filament/Pages/Auth/EditProfile.php` |
| 站点名、左上角 Logo | 站点设置 |
| 前台页面 | `resources/views/front/`、`routes/web.php`、`public/css/front.css` |
| 站点类型 / 皮肤 / 官网 / 落地页 | `config/jalen-site.php`、`App\Support\Site*`、`App\Support\FrontTemplates`、`App\Support\Templates\*`、`app/Filament/Resources/Cms`、`Landing` |
| 电商前台与后台 | `app/Http/Controllers/Front/Shop*`、`app/Support/Shop*`、`resources/views/front/shop/`、`app/Filament/Resources/Shop/` |
| 论坛商城 | `app/Http/Controllers/Front/Forum/`、`app/Support/Forum/`、`app/Support/Shop/`、`app/Models/Forum/`、`resources/views/front/forum/`、`app/Filament/Resources/Forum/`、`routes/front/forum.php` |
| 前台智能客服 | `app/Support/AiCs/`、`app/Http/Controllers/Front/AiCsController.php`、`resources/views/front/partials/ai-cs.blade.php`、`app/Filament/Resources/AiCs/`、`docs/ai-cs.md` |
| 主题、权限、系统页、上传压缩 | `packages/jalen-filament-theme/` |
| 安全头、白名单、限流 | `config/security.php` 与对应中间件 |
| 部署 | `docs/deployment.md`、`update.sh` |

额外禁止：

- 不要对 Filament Panel 调用不存在的语言接口。
- 资料页不要改成 simple 布局。
- Filament 页面或小组件视图顶层不要写样式链接，也不要留下 UTF-8 BOM。
- 改了 `.cursor/` 规则或技能后，执行 `composer sync-ai`。不要手改各编辑器镜像目录。
- 不要把其它业务仓的专属模块拷进来。

## 作为库接入

仅当任务是把主题接到**已有** Laravel 12 + Filament 5 项目时走本节。完整片段见 `packages/jalen-filament-theme/README.md` 与 `packages/jalen-filament-theme/stubs/panel-provider.stub.php`。

1. 安装包，发布主题资源，发布 Filament 资源，建立存储链接。
2. 在 Panel 注册主题插件。只要外观时不要打开 Foundation。
3. 需要仪表盘、权限、系统页时，再发布配置、迁移，并打开 Foundation。
4. 在 `bootstrap/app.php` 注册包提供的中间件。
5. 图片字段继续用上传组件加压缩限制。

本仓库根目录本身已经是完整应用。使用者只是要一个带后台的网站时，不要改走「作为库接入」。

## 相关文件

- 使用者说明：`README.md`
- 智能体总览：`AGENTS.md`
- 生产部署：`docs/deployment.md`、`.cursor/rules/deploy-server.mdc`
- 访问速度：`docs/performance.md`
- 本地启停技能：`.cursor/skills/start-local-jalen-starter/SKILL.md`
- 静态资源技能：`.cursor/skills/publish-jalen-assets/SKILL.md`
- 模板提示词：`resources/ai-prompts/`
