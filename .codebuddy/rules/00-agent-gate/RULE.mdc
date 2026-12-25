---
description: Agent 强制门禁 — 定位、最小 diff、闭环自验（Jalen Filament Starter）
alwaysApply: true
---

<!--
  本文件由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；改完后执行：php scripts/sync-ai-tooling.php
-->
# Agent 门禁（jalen-filament-starter）

未完成本节要求，禁止声称「已完成 / 搞定了」。

## 沟通与执行

- 始终**简体中文**；非用户明确要求不用 emoji。
- 默认自主决策、直接做完；**闭环自验**：先定验收命令 → 改代码 → 跑到绿 → 再汇报。
- **最小 diff**：不随手重构；用户未要求不 `git commit`/`push`（格式见 `.codebuddy/skills/zh-commit`）。
- 含中文源码用编辑器工具写入，保证 **UTF-8 无 BOM**；PowerShell 不要用重定向写含中文的 PHP/Blade。写入后若文件以 `EF BB BF` 开头必须剥掉（BOM + Filament Page 顶层 `<link>` 会导致 Livewire morph 黑屏）。

## 动手前定位

| 任务 | 先读 |
|------|------|
| 本地启动 / 部署 / 改站 / 排障 | `docs/developer.md`（给模型的操作说明；使用者只看根目录 README） |
| 部署 / 更新到服务器 | `.codebuddy/rules/deploy-server.md`、`docs/deployment.md`、`update.sh` |
| 仓库地图 / 改哪 | `.codebuddy/rules/project-structure.md`、`.codebuddy/rules/ai-change-map.md` |
| Panel / 登录 / 资料页 | `app/Providers/Filament/`、`app/Filament/Pages/Auth/`、`config/auth.php` |
| 公共前台 | `.codebuddy/rules/front-blade.md`、`resources/views/front/`、`routes/web.php`、`config/security.php`（CSP） |
| 主题 / Foundation / 上传 | `.codebuddy/rules/filament-jalen-foundation.md`、`packages/jalen-filament-theme/src/` |
| 站点类型 / 模块 / 皮肤 | `.codebuddy/rules/site-kind.md`、`config/jalen-site.php`、`App\Support\Site*` |
| 本地启停 | `.codebuddy/skills/start-local-jalen-starter/SKILL.md` |
| 静态资源缺失 | `.codebuddy/skills/publish-jalen-assets/SKILL.md` |

## 硬性禁止

- 禁止写入**真实生产** DB/邮件/OSS 密钥到仓库、规则或回复。
- 本 Starter **刻意跟踪并提交演示 `.env`**（MySQL + 演示 `APP_KEY` + 默认管理员 + `ADMIN_PATH`）。`.gitignore` 中 `.env` 行保持注释；**禁止**再 `git rm --cached .env` 或恢复忽略。上线必改口令与密钥；禁止写入真实生产密钥。
- 禁止拷贝 TimeVip 等业务仓专属模块、生产运维脚本；可复用的主题/Foundation 能力放 `packages/jalen-filament-theme/`。
- 勿对 `Filament\Panel` 调用不存在的 API（如 `defaultLocale()`）；改语言走 `AdminLocale` / `app()->setLocale()`。
- JL-FIELD-UPLOAD 预览依赖主题 `image-lightbox`（`BODY_END` 注入），不要把它当成 `jalen-assets` 静态资源去 publish。
- **禁止**在前台 Blade 引入 Tailwind CDN / Google Fonts / 其它未写入 CSP 的外链 CSS/JS。默认 CSP 只允许 `'self'`；样式必须落 `public/css/`（详见 `front-blade.mdc`）。声称前台「完成」前必须做样式视觉断言，不能只 curl 200。
- **禁止**在 Filament `Page`/`Widget` Blade 顶层写 `<link rel="stylesheet">` 或多根兄弟节点；页级 CSS 走 `HEAD_END` render hook（`scopes` 到对应 Page）。详见 `filament-jalen-foundation.mdc`「Livewire / Filament Page·Widget 视图」。
- **部署到服务器**必须遵守 `.codebuddy/rules/deploy-server.md`：只动当前项目；不得覆盖运营改过的配置和后台添加的文章等数据；不清楚先问使用者。
- **禁止**在存在 `bootstrap/cache/config.php` 时跑测试；本地开发不要运行 `config:cache` / `route:cache`，修改 `.env` 或切换 `site_kind` 后须清缓存并重启 `php artisan serve`（详见 `dev-runtime.mdc`）。

## 收工验收（至少一项）

| 改动 | 必跑 |
|------|------|
| PHP | `php -l <触及文件>`（PHP **8.3+**；Windows 可用 `C:\phpEnv\php\php-8.3\php.exe`） |
| 前台 | curl `/`、`/about` 与 `css/front.css` 为 200；HTML 无未授权 CDN；有布局样式（非裸链） |
| Panel 登录 | curl `/{ADMIN_PATH}/login` 200；`filament/app.css`、`jalen-style.css`、`admin-login-jalen.css`、屏保 JS 均为 200 |
| 文档页 | curl `/{ADMIN_PATH}/filament-docs` 未登录为 302；`filament-docs.css` 为 200 |
| 迁移 | `php artisan migrate --graceful` |

本地默认端口 **8002**；后台路径见 `.env` 的 `ADMIN_PATH`（默认 **`j7p3w8`**，勿写死 `/admin`）。

汇报附收工清单：`[x]` + 命令输出摘要一行。
