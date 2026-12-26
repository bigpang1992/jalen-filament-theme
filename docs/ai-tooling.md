# 多工具 AI 友好开发

本仓以 **`.cursor/` 为真源**，用脚本镜像到 Trae、CodeBuddy、Qoder、DeepSeek Harness、Claude Code、Agent Skills 规范目录等，Clone 后各编辑器开箱可读同一套门禁、改动地图与 Skills。

## 怎么改

1. **只改** `.cursor/rules/*.mdc` 与 `.cursor/skills/*/SKILL.md`
2. 执行：

```bash
php scripts/sync-ai-tooling.php
# 或
composer sync-ai
```

3. 提交真源 + 生成的镜像目录（以及根 `AGENTS.md` / `CLAUDE.md` / `CODEBUDDY.md`）

检查是否过期：

```bash
php scripts/sync-ai-tooling.php --check
```

## 项目级目录（中英文版共用）

| 工具 | 规则 | 技能 | 总览入口 |
|------|------|------|----------|
| Cursor | `.cursor/rules/`（真源） | `.cursor/skills/`（真源） | `AGENTS.md` |
| Trae 中文版 / 国际版 | `.trae/rules/*.md` | `.trae/skills/` | `AGENTS.md`（设置里打开「包含 AGENTS.md」） |
| CodeBuddy 中文版 / 国际版 | `.codebuddy/rules/`（`*.md` + `*/RULE.mdc`） | `.codebuddy/skills/` | `CODEBUDDY.md` + `AGENTS.md` |
| Qoder 中文版 / 国际版 | `.qoder/rules/*.md` | `.qoder/skills/` | `AGENTS.md` |
| DeepSeek Harness | （读 `AGENTS.md` / `CLAUDE.md`） | `.dsh/skills/` | `AGENTS.md` |
| Agent Skills 规范（含 Antigravity） | `.agents/rules/*.md` | `.agents/skills/` | `AGENTS.md` |
| Claude Code | — | `.claude/skills/` | `CLAUDE.md` → `AGENTS.md` |
| GitHub Copilot | `.github/copilot-instructions.md` | — | 指向 `AGENTS.md` |

**中文版 vs 国际版**：项目目录名通常一致（`.trae` / `.codebuddy` / `.qoder`）。差异主要在**用户级**家目录，例如 Trae 中文版全局技能在 `~/.trae-cn/`，国际版在 `~/.trae/`。本仓只维护项目级配置，两边 Clone 同一仓库即可。

## Trae 提示

- 项目规则始终加载 `.trae/rules/`
- 若要用根 `AGENTS.md`：设置 → 规则 → 打开「将 AGENTS.md 包含在上下文中」
- 可选：设置里启用 `.agents` 技能目录（本仓已同步 `.agents/skills/`）

## CodeBuddy 提示

- IDE 规则多为 `{name}/RULE.mdc`；CLI 递归加载 `.md`。同步脚本两种都写。
- 项目记忆可读根 `CODEBUDDY.md`（再跳到 `AGENTS.md`）

## DeepSeek Harness 提示

- 指令链默认读 `AGENTS.md`、`CLAUDE.md`
- 技能优先 `.dsh/skills/`，其次 `.agents/skills/`

## 后台运行时 AI（与编辑器无关）

运营侧 BYOK 文案能力见 [`docs/ai-admin.md`](ai-admin.md)：AI 设置页 + 表单字段「生成 / 润色 / SEO / 翻译」。

## 不要做的事

- 不要手改镜像目录里的规则/技能（文件头有生成标记）
- 不要把真实生产密钥写进任何 AI 规则/技能（含后台 AI 设置以外的仓库文件）
- 不要为「兼容」再复制一套业务逻辑到 `app/`；边界仍按 `AGENTS.md` / 改动地图
