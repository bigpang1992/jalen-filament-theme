---
name: zh-commit
description: 用简体中文 Conventional Commits 创建 git commit。用户要求提交、commit、推送仓库时使用。
---

<!--
  本文件由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；改完后执行：php scripts/sync-ai-tooling.php
-->
# 中文 Conventional Commits

格式：`<type>(<scope>): <纯中文描述>`

- type：`feat` / `fix` / `chore` / `docs` / `refactor` / `test`
- 冒号后**禁止**英文动词或英文句子作主描述
- 仅用户明确要求时 commit；push 同理需明确要求
- 不要把真实生产密钥加入暂存区；本仓**演示** `.env` 必须保持跟踪并可随演示值提交（非生产密钥）；禁止再 `git rm --cached .env`

## 常用 scope

| scope | 用途 |
|-------|------|
| `starter` | 应用壳、文档、演示环境、`.cursor` |
| `theme` | `packages/jalen-filament-theme` 主题/资源 |
| `foundation` | RBAC / 系统页 / 站点设置 |
| `auth` | 登录 / 资料 / 验证码 |
| `admin` | 后台业务 Resource 或 Panel 壳 |

## 示例

```
feat(starter): 完善登录体验与安全后台路径
fix(auth): 修复资料页 simple 布局导致样式错乱
chore(starter): 优化 Cursor 规则与本地启动技能
docs(starter): 同步后台路径与演示口令说明
```

## Windows PowerShell 提交

```powershell
git add -A
git commit -m @"
chore(starter): 优化 Cursor 规则与本地启动技能
"@
git push -u origin HEAD
```
