# AGENTS.md — Jalen Filament Starter

开箱即用的 **Laravel 12 + Filament 5** 后台 starter（主题与 Foundation 在 `packages/jalen-filament-theme/`）。

## 智能体约定

| 项 | 说明 |
|----|------|
| 语言 | 始终简体中文；非用户明确要求不用 emoji |
| 执行 | 默认自主决策、直接做完；改完自验再报完成 |
| Commit | 简体中文 Conventional Commits：`feat(scope): 描述`（冒号后纯中文） |
| 密钥 | 禁止写入**真实生产**密钥；本仓**刻意提交演示 `.env`**（MySQL + APP_KEY + 默认管理员），上线必改，勿再从 git 删除 |

细则与技能：

- 规则：`.cursor/rules/`（含 `front-blade.mdc`）
- 技能：`.cursor/skills/`（`start-local-jalen-starter`、`zh-commit`）

## 本地 Quick Start

```bash
composer install
composer run setup
php artisan serve --host=127.0.0.1 --port=8002
```

- 前台：http://127.0.0.1:8002/
- 后台：http://127.0.0.1:8002/j7p3w8（路径取 `.env` 的 `ADMIN_PATH`）
- 账号：`admin` / `Jl@9kW!4nPx7mQr`（上线必改）；**首次输错密码后**登录页会出现图形验证码
- 样式缺失：`php artisan filament:assets` + `php artisan vendor:publish --tag=jalen-assets --force`

## 目录提示

- 应用根：`app/`、`routes/`、`public/`、`resources/views/front/`
- 主题包：`packages/jalen-filament-theme/`（组件库、Foundation、文档浏览、会员 Resource）
- 离线文档桩：`docs/filament/5.x/`；完整同步：`php artisan filament:docs:sync`
