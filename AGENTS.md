# AGENTS.md — Jalen Filament Starter

**Laravel 12 + Filament 5** 后台 starter（主题与 Foundation 在 `packages/jalen-filament-theme/`）。始终使用简体中文。

根目录 `README.md` 只给不会编程的使用者看，里面没有命令。若使用者只给了项目地址 `https://github.com/bigpang1992/jalen-filament-theme`：先获取并打开仓库，读 [`docs/developer.md`](docs/developer.md)，按其中步骤自己执行，再用大白话回报；不要把命令转交给使用者，也不要把 README 的白话步骤当操作手册。

## AI 开发入口（先读这里，省 token）

1. 常驻规则只有 `.cursor/rules/00-core.mdc`（红线 + 规范硬指标 + 按需规则表），其余规则按场景再读。
2. 定位代码：`docs/ai/INDEX.md` → `docs/ai/map-*.md`（脚本生成，勿手改）。
3. 照抄范例：`docs/ai/RECIPES.md`。
4. 收工验收：`composer verify`（变更文件级；加 `-- --test` 跑映射测试）。

## 命令速查

```bash
composer install && composer run setup   # 首次；setup 只迁移+发布资源+storage:link
composer run seed                        # 仅空库首次；已有运营数据不要跑
php artisan serve --host=127.0.0.1 --port=8002
composer verify          # 变更文件：lint / Pint / 架构规则 / Blade 编译 / 地图与镜像是否过期
composer check-arch -- --all   # 全仓架构规则扫描（只报告）
composer codemap         # 重新生成 docs/ai/ 地图
composer sync-ai         # 规则/技能改动后同步各 AI 工具镜像
```

- 前台 http://127.0.0.1:8002/ ；后台 http://127.0.0.1:8002/j7p3w8 （路径取 `.env` 的 `ADMIN_PATH`）
- 账号 `admin` / `Jl@9kW!4nPx7mQr`（不含 `#`；上线必改）；首次输错密码后出现验证码（`CAPTCHA_DISABLE=true` 可关）
- 样式缺失：技能 `publish-jalen-assets`；启停本地环境：技能 `start-local-jalen-starter`
- 离线文档桩 `docs/filament/5.x/`；完整同步 `php artisan filament:docs:sync`

## 约定

| 项 | 说明 |
|----|------|
| Commit | 简体中文 Conventional Commits：`feat(scope): 描述`（冒号后纯中文），仅在用户要求时提交 |
| 密钥 | 禁止真实生产密钥；演示 `.env` 刻意入库，禁止 `git rm --cached .env` |
| AI 规则 | 真源 `.cursor/`；改完 `composer sync-ai`；多工具说明见 `docs/ai-tooling.md` |
| 兼容入口 | `CLAUDE.md`、`CODEBUDDY.md`、`.github/copilot-instructions.md` 均指向本文件 |
