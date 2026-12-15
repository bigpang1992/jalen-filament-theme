---
name: zh-commit
description: 用简体中文 Conventional Commits 创建 git commit。用户要求提交、commit 时使用。
---

# 中文 Conventional Commits

格式：`<type>(<scope>): <纯中文描述>`

- type：`feat` / `fix` / `chore` / `docs` / `refactor` / `test`
- 冒号后禁止英文动词或英文句子作主描述
- 仅用户明确要求时 commit；push 同理需明确要求
- 不要把真实生产密钥加入暂存区

示例：

```
feat(starter): 提交演示环境并完善开箱文档
fix(admin): 修复登录页用户名字段校验
```
