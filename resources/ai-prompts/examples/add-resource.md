你在仓库 jalen-filament-theme 工作。请按本仓「AI 快速开发」工作流（/ai）新增一个业务 Resource。

目标：在应用壳增加「案例 Case」CRUD（标题、摘要、封面图、是否发布），挂到 admin Panel，菜单可见。
约束：
- Resource 放 app/Filament/Resources/（本站业务，不进主题包）
- 图片字段用主题 ImageUpload::style(...) + AdminUpload::applyImageLimits；勿叠 ->avatar()
- 权限按 Foundation 惯例注册；最小 diff；不要大重构后台；不要 git commit
- 前台列表可后补；本次先打通后台 CRUD

验收：php -l 触及 PHP；登录内容管理可打开列表/新建；上传缩略图正常则更好。
