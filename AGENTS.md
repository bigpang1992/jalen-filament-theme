# AGENTS.md — Jalen Filament Starter

开箱即用的 **Laravel 12 + Filament 5** 后台 starter（主题与 Foundation 在 `packages/jalen-filament-theme/`）。

根目录 `README.md` 只给不会编程的使用者看，里面没有命令。使用者可能只提供项目地址 `https://github.com/bigpang1992/jalen-filament-theme`。这时先获取并打开仓库，再读 [`docs/developer.md`](docs/developer.md)，按其中步骤自己执行，再用大白话回报。不要把命令转交给使用者。不要把 README 里的白话步骤当成操作手册。

## 智能体约定

| 项 | 说明 |
|----|------|
| 语言 | 始终简体中文；非用户明确要求不用 emoji |
| 执行 | 默认自主决策、直接做完；改完自验再报完成 |
| Commit | 简体中文 Conventional Commits：`feat(scope): 描述`（冒号后纯中文） |
| 密钥 | 禁止写入**真实生产**密钥；本仓**刻意跟踪演示 `.env`**（MySQL + APP_KEY + 默认管理员），`.gitignore` 不忽略它；禁止再 `git rm --cached .env`；上线必改 |
| PHP | 须 **8.3+**（Windows 勿用系统自带 8.2 跑 composer） |

## 核心开发红线（所有工具必守）

写代码、重构或做架构设计前，请读 `.cursor/rules/architect-mindset.mdc` 与 `.cursor/rules/engineering-standards.mdc` 全文。以下底线即使未展开细则也必须遵守：

- **规模硬上限（增量治理）**：新建 PHP 业务类 ≤ 600 行（400 警戒）、单函数/方法 ≤ 120 行（60 警戒）、Filament `form()`/`table()` ≤ 150 行（80 警戒）、Blade 视图 ≤ 400 行（250 警戒）；纯字典/演示数据/模板数组/迁移/生成文件豁免；按业务职责拆，禁 `step1/step2` 假拆分；存量超限旧文件修改时不继续膨胀。
- **架构与分层**：先查根因再动代码；单一真源；包不反向依赖业务；Controller 只做校验、鉴权、调服务与返回；复用现有原语，不为假想需求过度设计；早返回、嵌套 ≤ 3 层。
- **性能与数据**：杜绝 N+1（列表必 `with()`），禁循环查库/逐条写库；大表必分页、批量用 `chunkById()`；多表写入用 `DB::transaction()`；迁移向前兼容，禁改已执行的旧迁移；缓存必带失效策略。
- **安全与异常**：禁 `$request->all()` 直传 `create()`/`update()`；服务端强制鉴权与归属校验；禁用户输入拼入 SQL Raw；Blade 富文本 `{!! !!}` 前必经 `HtmlSanitizer::clean()`；禁空 `catch` 静默吞错。
- **交付闭环**：改完必自验（`php -l`、必要时 Pint / 测试 / 冒烟），不顺手改动无关文件；区分已验证事实与剩余风险。

## 细则与技能

**真源**在 `.cursor/rules/` 与 `.cursor/skills/`。改完后执行 `php scripts/sync-ai-tooling.php`（或 `composer sync-ai`），会镜像到 Trae / CodeBuddy / Qoder / DeepSeek Harness / `.agents` / Claude Code 等项目目录。矩阵与中英文版说明见 [`docs/ai-tooling.md`](docs/ai-tooling.md)。

规则（`.cursor/rules/`）：

| 规则 | 作用 |
|------|------|
| `00-agent-gate` | 门禁、验收、禁止项 |
| `architect-mindset` | 全栈架构师思维：根因定位、边界分层、数据优先、权衡与安全默认 |
| `engineering-standards` | 全栈代码与工程规范：规模阈值、分层、SQL 性能、安全底线与反模式清单 |
| `project-structure` | 目录与定制边界 |
| `ai-change-map` | 常见需求该改哪些文件 |
| `dev-runtime` | PHP/冒烟/composer |
| `filament-jalen-foundation` | Panel、登录、上传压缩、文档页 |
| `front-blade` | 公共前台 Blade |
| `site-kind` | 站点类型、模块开关、皮肤与新增类型顺序 |
| `deploy-server` | 部署到服务器：只动当前项目、保住运营配置与数据、不确定先问 |

后台运行时 AI 文案（BYOK）：[`docs/ai-admin.md`](docs/ai-admin.md)（`packages/.../src/Ai/` + AI 设置页）。

技能（`.cursor/skills/`，各工具同名镜像）：

| 技能 | 何时用 |
|------|--------|
| `start-local-jalen-starter` | 跑起来 / 看后台前台 |
| `publish-jalen-assets` | 样式 404 / 改了包内 css/js/图 |
| `zh-commit` | 用户要求 commit / push |

兼容入口：`CLAUDE.md`、`CODEBUDDY.md`、`.github/copilot-instructions.md` 均指向本文件。

## 本地 Quick Start

```bash
composer install
composer run setup
composer run seed    # 仅空库首次初始化；已有运营数据不要跑
php artisan serve --host=127.0.0.1 --port=8002
```

- `composer run setup` 只做迁移、资源发布与存储链接，不再自动播种；`seed` 拆成独立脚本，避免误覆盖已有运营数据

- 前台：http://127.0.0.1:8002/
- 后台：http://127.0.0.1:8002/j7p3w8（路径取 `.env` 的 `ADMIN_PATH`）
- 账号：`admin` / `Jl@9kW!4nPx7mQr`（**不含 `#`**；上线必改）
- 首次输错密码后登录页会出现图形验证码（`CAPTCHA_DISABLE=true` 可关）
- 样式缺失：见技能 `publish-jalen-assets`

## 目录提示

- 应用根：`app/`、`routes/`、`public/`、`resources/views/front/`
- 主题包：`packages/jalen-filament-theme/`（组件库、Foundation、上传压缩、文档浏览、会员 Resource）
- 给模型的操作说明：`docs/developer.md`（启动、部署、改站、排障）
- 部署：`update.sh`（生产更新真源）、`docs/deployment.md`（手册含宝塔）
- 离线文档桩：`docs/filament/5.x/` 默认只有桩；完整同步：`php artisan filament:docs:sync`。后台 `filament-docs` 读该目录；前台 `/docs` 是 Starter 入口页。

## 易踩坑（给 AI）

1. 后台不是 `/admin`，是 `/{ADMIN_PATH}`（默认 `j7p3w8`）。
2. `Panel` 无 `defaultLocale()`；资料页须 `profile(..., isSimple: false)`。
3. 图片字段：`ImageUpload::style(...)` + 外层 `AdminUpload::applyImageLimits(...)`；预览依赖 `image-lightbox`（主题已注入）。勿叠 `->avatar()`。
4. 改包内资源后要同步到 `public/`，否则浏览器仍用旧文件。
5. 演示 `.env` 入库是刻意政策；历史曾短暂取消跟踪，现已恢复，勿再删跟踪。
6. **CSP 默认禁止外链 CSS/JS/字体**：不要用 `cdn.tailwindcss.com` / Google Fonts；前台样式写 `public/css/front.css`（`jf-`）。只 curl 200 不够，必须做样式视觉断言（见 `.cursor/rules/front-blade.mdc`）。
7. 改 AI 规则/技能只动 `.cursor/`，再 `composer sync-ai`；勿手改 `.trae/` 等镜像目录（见 `docs/ai-tooling.md`）。
8. **Filament Page/Widget 禁止顶层 `<link>` + UTF-8 BOM**：CSS 走 `HEAD_END` render hook；否则 Livewire morph 会掏空页面（组件库 metrics 黑屏）。详见 `.cursor/rules/filament-jalen-foundation.mdc`。
9. **部署到服务器**：只动当前项目的代码和服务；不得覆盖运营改过的配置和后台添加的文章等数据；不清楚先问。详见 `.cursor/rules/deploy-server.mdc`。
10. **本地缓存与测试安全**：本地开发不要跑 `config:cache` / `route:cache` / `composer optimize-prod`（提速靠 OPcache）；存在 `bootstrap/cache/config.php` 时 Laravel 会忽略 `phpunit.xml` 的 `sqlite :memory:` 导致测试误删 MySQL（`tests/TestCase.php` 已加硬熔断）。改 `.env`、清缓存或切换 `site_kind` 后须执行 `php artisan optimize:clear`、`php artisan filament:optimize-clear` 并重启 `php artisan serve`。详见 `.cursor/rules/dev-runtime.mdc`。
