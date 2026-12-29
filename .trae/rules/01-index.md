---
description: 按需规则索引 — 真源位于 .cursor/rules/，触及对应场景再读
alwaysApply: false
---

<!--
  由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；修改后执行：composer sync-ai
-->

# 按需规则索引（不要全部预读）

代码地图：`docs/ai/INDEX.md`；照抄范例：`docs/ai/RECIPES.md`；验收：`composer verify`。

| 规则文件 | 何时读 |
|---|---|
| `.cursor/rules/change-map.mdc` | AI 改动地图 — 需求意图到文件的对照表；优先用 docs/ai/ 生成地图，此表补充意图词 |
| `.cursor/rules/deploy-server.mdc` | 部署到服务器的硬性红线 — 不动其它项目、不覆盖运营数据、不确定先问 |
| `.cursor/rules/design-review.mdc` | 架构评审与方案取舍准则 — 根因、边界分层、数据先行、权衡、安全默认、可验证交付；做设计/评审/重构时读 |
| `.cursor/rules/dev-runtime.mdc` | 本地验证分级 — PHP lint、artisan、轻量 HTTP |
| `.cursor/rules/filament-jalen-foundation.mdc` | Filament 5 + Jalen 主题、Foundation、登录/上传/文档约定 |
| `.cursor/rules/front-blade.mdc` | 公共前台 Blade SSR 约定（视图 / CSS / 路由 / CSP / 验收） |
| `.cursor/rules/pitfalls.mdc` | 易踩坑清单 — Filament / 上传 / 前台 / 缓存 / 部署等历史踩坑，排障或动相关代码前读 |
| `.cursor/rules/project-structure.mdc` | Monorepo 结构 — Laravel starter + jalen/filament-theme 包 |
| `.cursor/rules/site-kind.mdc` | 站点类型地基 — 模块开关、皮肤、种子、前后台边界 |
| `.cursor/rules/standards-php.mdc` | PHP / Laravel / Filament 代码细则与 AI 反模式清单 — 写或改 PHP 业务代码前读（硬指标已在 00-core） |
