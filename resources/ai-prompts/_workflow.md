# AI 快速开发工作流（本仓）

本仓定位：用 AI 快速搭建**可改前台 + 可管内容**的动态站。  
入口页：`/ai`（本文件是源文案，页内可操作复制）。

## 三步

1. **选模板** — 打开 `/templates`，按行业预览成品页，选中风格。
2. **复制提示词** — 在模板详情复制配套提示词，粘贴到 Cursor / Trae / CodeBuddy / Qoder / DeepSeek Harness / Claude Code 等 Agent；Agent 会按 `AGENTS.md` / 改动地图 / CSP 改本仓。
3. **验收与改品牌** — 本地 `127.0.0.1:8002` 看前台；登录「内容管理」改站点名 / Logo；需要业务数据再挂 Resource。

## 本仓加速器（为什么比空项目快）

| 杠杆 | 怎么帮你快 |
|------|------------|
| `AGENTS.md` | 一眼读完协作习惯、启动方式、易踩坑，Agent 少猜。 |
| `.cursor/rules/`（真源）+ 多工具镜像 | 「改品牌 / 加页 / 上传」对号到具体文件；见 `docs/ai-tooling.md`。 |
| Skills（Cursor / Trae / CodeBuddy / Qoder / DSH…） | 启停本地、同步静态资源、中文 commit——说人话即可触发。 |
| `resources/ai-prompts/*.md` | 模板级改站提示词，已含路径、CSP、包边界与验收。 |
| 门禁与验收 | curl / 无 CDN / 有布局 / `php -l`，减少半成品交付。 |
| 包 vs 应用壳 | 通用进 `packages/jalen-filament-theme`，品牌与本站页留 `app/`，不易改散。 |

## 示例提示词（非模板）

见同目录 `examples/`：`add-page.md`、`add-resource.md`、`rebrand.md`。
