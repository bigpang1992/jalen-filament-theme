# CLAUDE.md — Jalen Filament Starter

本文件给 **Claude Code** 等读取 `CLAUDE.md` 的工具用。

项目协作约定、启动方式、易踩坑以根目录 **[AGENTS.md](AGENTS.md)** 为准（请先读完）。

细则与技能：

- 真源：`.cursor/rules/`、`.cursor/skills/`
- 本工具技能镜像：`.claude/skills/`（由 `php scripts/sync-ai-tooling.php` 生成）
- 多工具矩阵与中英文版目录差异：见 [docs/ai-tooling.md](docs/ai-tooling.md)

改规则/技能只改 `.cursor/`，然后跑同步脚本。
