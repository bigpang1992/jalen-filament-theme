# AGENTS.md — Jalen Filament Starter

开箱即用的 **Laravel 12 + Filament 5** 后台 starter（主题与 Foundation 在 `packages/jalen-filament-theme/`）。

## 智能体约定

| 项 | 说明 |
|----|------|
| 语言 | 始终简体中文；非用户明确要求不用 emoji |
| 执行 | 默认自主决策、直接做完；改完自验再报完成 |
| Commit | 简体中文 Conventional Commits：`feat(scope): 描述`（冒号后纯中文） |
| 密钥 | 禁止把生产/第三方真实密钥写进仓库；本仓库演示 `.env` 仅含开箱默认值 |

细则与技能：

- 规则：`.cursor/rules/`
- 技能：`.cursor/skills/`（`start-local-jalen-starter`、`zh-commit`）

## 本地 Quick Start

```bash
composer install
# 仓库已含演示 .env；若缺失则 copy .env.example .env
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate
php artisan vendor:publish --tag=jalen-assets --force
php artisan serve --host=127.0.0.1 --port=8002
```

- 后台：http://127.0.0.1:8002/admin
- 账号：`admin` / `Jl@9kW!4nPx#7mQr`（上线必改）
- PHP 建议 8.3+

## 目录提示

- 应用根：`app/`、`routes/`、`public/`
- 主题包：`packages/jalen-filament-theme/`（组件库、Foundation、文档浏览）
- 离线文档桩：`docs/filament/5.x/`；完整同步：`php artisan filament:docs:sync`
