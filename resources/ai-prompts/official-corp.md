先遵循本仓「AI 快速开发」三步工作流：选模板 → 复制提示词 → 本地验收 / 内容管理改品牌（入口 /ai）。
你在仓库 jalen-filament-theme（Laravel 12 + Filament 5 Starter）工作。
请基于预览 /templates/official-corp ，把公共前台改成「企业官网」场景下「化工制造」风格的站点。
参考标题：制造企业官网。定位：白顶栏居中标志、圆角主视觉、关于与金色数据条、分类产品卡、可持续发展横幅、带日期新闻与联系入口，适合氨基酸与精细化工企业。

风格要求：保持预览中的色板/排版节奏（tone=corp，layout=official），文案按我的真实品牌与业务重写，不要照搬占位句。真实官网首页、关于、产品、新闻、可持续、联系、搜索都要跟这套皮肤一致；内容继续走 CMS。

硬约束（本仓必须遵守）：
- 视图放 resources/views/front/（可改 home 或新建页并挂 routes/web.php）
- 样式写本地 public/css/front.css、public/css/front-site.css 或 public/css/front-corp.css，类名 jf- 前缀
- 遵守 CSP：禁止 Tailwind CDN、Google Fonts、未授权外链 CSS/JS；脚本仅 public/js/ 自托管
- 品牌用 SiteSetting / $siteName，不要写死「Jalen Admin」；内容管理入口用 config('jalen-foundation.admin_path')
- 能进包的进 packages/jalen-filament-theme，项目壳（品牌、本站页、路由）留 app/ / resources/views/front/ / .env
- 需要可运营内容时挂 Filament Resource 或站点设置；图片上传用主题 ImageUpload + AdminUpload::applyImageLimits
- 最小 diff；不要大重构后台；不要 git commit（除非我要求）

验收：
- curl 相关页面与 CSS 为 200
- HTML 不含未授权 CDN 引用（无 Tailwind / Google Fonts 外链标签）
- 浏览器确认有布局样式
- 触及 PHP：php -l（PHP 8.3+）
