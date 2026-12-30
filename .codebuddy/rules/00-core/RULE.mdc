---
description: 常驻核心 — 省 token 工作法、红线、代码规范硬指标、按需规则路由
alwaysApply: true
---

<!--
  由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；修改后执行：composer sync-ai
-->
# 核心规则（唯一常驻；其余规则按需读取）

## 工作法（又快又准又省 token）

1. 先读 `docs/ai/INDEX.md` 定位模块，再读对应 `docs/ai/map-*.md`；禁止盲 `ls`、通读目录、整读大文件。
2. 同类改动照抄 `docs/ai/RECIPES.md` 指向的范例文件；样板用 `php artisan make:*`（stubs 已定制）。
3. 读文件用行范围或 `rg -n`；地图标 DATA 的文件（`*Templates`、`*Locales`、`*I18n`、`*Demo`、`lang/*`）禁止整读。
4. 无依赖的读/搜/写一次并行发出；不重复读已读文件；不回显长输出。
5. 收工只跑 `composer verify`（只查变更文件，输出一屏）；前台/移动端/模板改动加 `composer verify -- --test`。汇报：`[x]` + 结果一行。
6. 最小 diff，不顺手重构；用户未要求不 commit/push（格式见 skill `zh-commit`）。

## 红线

- 始终简体中文；无 emoji。源码 UTF-8 无 BOM；含中文文件用编辑器工具写，不用 PowerShell 重定向。
- 禁止真实生产密钥入库。演示 `.env` 刻意跟踪，禁止 `git rm --cached .env`；上线必改。
- PHP 8.3+（Windows 把 `C:\phpEnv\php\php-8.3` 放 PATH 最前）。
- 前台 CSP 只允许 `'self'`：禁止 Tailwind CDN、Google Fonts、任何外链 CSS/JS；样式写 `public/css/*.css`（类前缀 `jf-`，移动端 `jf-m-`）。
- Filament Page/Widget Blade 顶层禁止 `<link>` 和多根节点；页级 CSS 走 `HEAD_END` hook。
- 后台路径取 `.env` 的 `ADMIN_PATH`（默认 `j7p3w8`），禁止写死 `/admin`。
- 本地不跑 `config:cache`/`route:cache`；存在 `bootstrap/cache/config.php` 时禁止跑测试；改 `.env` 或切站点类型后 `php artisan optimize:clear` + `filament:optimize-clear` 并重启 serve。
- 部署/服务器操作前必读 `.cursor/rules/deploy-server.mdc`：只动当前项目、不覆盖运营数据与配置、不确定先问。
- 通用能力进 `packages/jalen-filament-theme`，品牌与项目独有放 `app/`，包不反向依赖业务；改包内静态资源后同步到 `public/`。
- 改 AI 规则只动 `.cursor/`，再 `composer sync-ai`；勿手改镜像目录与 `docs/ai/` 生成文件。

## 代码规范硬指标（新代码；存量超限文件不得继续膨胀）

| 项 | 警戒 | 硬上限 |
|----|------|--------|
| PHP 业务类 | 400 行 | 600 行 |
| 方法 | 60 行 | 120 行 |
| Filament `form()`/`table()` | 80 行 | 150 行 |
| Blade | 250 行 | 400 行 |

纯数据/文案/演示/迁移豁免；按业务职责拆，禁止 `step1/step2` 假拆分。

- 新 PHP 类：`declare(strict_types=1)`、全类型、优先 `final`；嵌套 ≤ 3 层、早返回；Enum/常量取代魔法值。
- Controller 只做校验、鉴权、调服务；事务与业务规则下沉。
- 杜绝 N+1（列表必 `with()`）；禁止循环内查库/写库；大表分页，批量 `chunkById()`；多表写入 `DB::transaction()`；迁移只向前，不改旧迁移；涉及修改数据库存量或默认数据（默认角色、权限、菜单、配置等）必须同步写成幂等数据迁移，且迁移内必须使用标准 `DB::table()` / `Schema` 自包含写法，禁止直接调用业务类/Helper（如 `*::sync()`），保证新老环境 `php artisan migrate` 一致且长期可复现。
- 写库只用 `validated()` 或显式白名单；服务端鉴权与归属校验；Raw SQL 不拼用户输入；`{!! !!}` 前必经 `HtmlSanitizer::clean()`；禁止空 `catch`。
- 单一真源；相同逻辑 ≥ 2 处就抽取；不为假想需求过度设计；先查根因再改。
- 前台新增/改页面：用 `FrontView::page()`，同步维护 `front/mobile/` 同名页，`lang/*` 各语言键一致。

## 按需规则（需要时才读，路径均在 `.cursor/rules/`）

| 场景 | 文件 |
|------|------|
| 写/改 PHP 的细则与反模式 | `standards-php.mdc` |
| 架构评审、方案取舍 | `design-review.mdc` |
| 前台 Blade / 移动端 / CSP / 验收 | `front-blade.mdc` |
| 后台 Filament / 主题 / 上传 / 登录 | `filament-jalen-foundation.mdc` |
| 站点类型 / 模块开关 / 皮肤 | `site-kind.mdc` |
| 启动 / 缓存 / 测试安全 | `dev-runtime.mdc`、skill `start-local-jalen-starter` |
| 部署到服务器 | `deploy-server.mdc` |
| 目录与认证结构 | `project-structure.mdc` |
| 需求 → 改哪些文件 | `change-map.mdc`（优先用 `docs/ai/` 地图） |
| 易踩坑清单 | `pitfalls.mdc` |
| 静态资源 404 | skill `publish-jalen-assets` |
