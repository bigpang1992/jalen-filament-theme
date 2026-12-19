先遵循本仓「AI 快速开发」三步工作流：选模板 → 复制提示词 → 本地验收 / 内容管理改品牌（入口 /ai）。
你在仓库 jalen-filament-theme（Laravel 12 + Filament 5 Starter）工作。
请基于预览 /templates/shop-mall ，把公共前台改成「电商」场景下「PC 综合商城」风格的站点。
参考标题：综合商城 · PC 版式。定位：顶栏搜索与购物车、左侧分类、热销与新品楼层、商品详情、购物车、结算与订单查询。

风格要求：保持预览中的色板/排版节奏（tone=mall，layout=shop），文案按我的真实品牌与业务重写，不要照搬占位句。商品、分类、订单继续走现有 Shop 模型与后台，不要复用官网 CMS 产品。

硬约束（本仓必须遵守）：
- 视图放 resources/views/front/（可改 home 或新建页并挂 routes/web.php）
- 样式写本地 public/css/front.css 或 public/css/front-mall.css，类名 jf- 前缀
- 遵守 CSP：禁止 Tailwind CDN、Google Fonts、未授权外链 CSS/JS；脚本仅 public/js/ 自托管
- 品牌用 SiteSetting / $siteName，不要写死「Jalen Admin」；内容管理入口用 config('jalen-foundation.admin_path')
- 能进包的进 packages/jalen-filament-theme，项目壳（品牌、本站页、路由）留 app/ / resources/views/front/ / .env
- 需要可运营内容时挂 Filament Resource 或站点设置；图片上传用主题 ImageUpload + AdminUpload::applyImageLimits
- 最小 diff；不要大重构后台；不要 git commit（除非我要求）
- 不要搬第三方商城的 Logo、商品图、CSS/JS 或整仓源码

验收：
- curl 相关页面与 CSS 为 200
- HTML 不含未授权 CDN 引用（无 Tailwind / Google Fonts 外链标签）
- 浏览器确认有布局样式
