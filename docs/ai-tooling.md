# 多工具 AI 友好开发

本仓以 **`.cursor/` 为唯一真源**，采用 **四层省 token 架构**：

1. **L0 常驻核心**：根目录 `AGENTS.md` + `.cursor/rules/00-core.mdc`（合计约 6.8 KB，唯一常驻）。
2. **L1 按需规则**：`.cursor/rules/*.mdc` 其余规则均设 `alwaysApply: false`（部分带 `globs`），触及对应场景才读。
3. **L2 生成式代码地图与范例**：`docs/ai/INDEX.md`、`docs/ai/map-*.md`（`composer codemap` 生成，勿手改）与 `docs/ai/RECIPES.md`；代码模板在 `stubs/`。
4. **L3 守门脚本**：`composer verify`（只查变更文件：lint / Pint / `check-arch` / Blade 编译 / 地图与镜像一致性；加 `-- --analyse` 跑变更级 PHPStan，加 `-- --test` 跑映射测试）。

## 精简镜像策略

`scripts/sync-ai-tooling.php` 不再把全部详细规则复制到 6 个目录（避免全量常驻烧 token 与 `grep` 命中 7 份副本），各工具镜像目录**只生成**：

- `00-core`（常驻核心）
- `01-index`（按需规则索引，正文指向真源 `.cursor/rules/`）
- `skills/`（技能镜像）

## 怎么改

1. **只改** `.cursor/rules/*.mdc` 与 `.cursor/skills/*/SKILL.md`
2. 执行 `composer sync-ai`（检查过期：`composer check-ai`）
3. 改动代码目录结构后执行 `composer codemap`（裁剪演示代码 `jalen:demo:strip --force` 后也需执行）
4. 提交真源 + 生成的镜像与地图

## 项目级目录（中英文版共用）

| 工具 | 规则镜像（仅 `00-core` + `01-index`） | 技能镜像 | 总览入口 |
|------|------|------|----------|
| Cursor | `.cursor/rules/`（真源） | `.cursor/skills/`（真源） | `AGENTS.md` + `.cursorignore` |
| Trae 中文版 / 国际版 | `.trae/rules/*.md` | `.trae/skills/` | `AGENTS.md` |
| CodeBuddy 中文版 / 国际版 | `.codebuddy/rules/*/RULE.mdc` | `.codebuddy/skills/` | `CODEBUDDY.md` + `AGENTS.md` |
| Qoder 中文版 / 国际版 | `.qoder/rules/*.md` | `.qoder/skills/` | `AGENTS.md` |
| DeepSeek Harness | （读 `AGENTS.md` / `CLAUDE.md`） | `.dsh/skills/` | `AGENTS.md` |
| Agent Skills（含 Antigravity） | `.agents/rules/*.md` | `.agents/skills/` | `AGENTS.md` |
| Claude Code | — | `.claude/skills/` + `.claude/settings.json` | `CLAUDE.md` → `AGENTS.md` |
| GitHub Copilot | `.github/copilot-instructions.md` | — | 指向 `AGENTS.md` |

## 后台运行时 AI（与编辑器无关）

运营侧 BYOK 文案能力见 [`docs/ai-admin.md`](ai-admin.md)；前台智能客服见 [`docs/ai-cs.md`](ai-cs.md)。

## 不要做的事

- 不要手改镜像目录与 `docs/ai/map-*.md`（文件头有生成标记）
- 不要把真实生产密钥写进任何 AI 规则/技能
- 不要把未授权 CDN 写入前台 Blade，也不要删除演示 `.env` 的 git 跟踪
