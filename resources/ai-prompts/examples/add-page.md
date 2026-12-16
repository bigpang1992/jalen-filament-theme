你在仓库 jalen-filament-theme 工作。请按本仓「AI 快速开发」工作流（/ai）新增一页公共前台。

目标：新增「案例」页（可改文案），路由 /cases，导航可点进。
约束：
- 视图 resources/views/front/cases.blade.php，继承 front.layouts.app
- 样式只用本地 public/css/front.css（jf- 前缀）；禁止 Tailwind CDN / Google Fonts
- routes/web.php 挂 front.cases；布局导航加链接
- 品牌用 $siteName / SiteSetting；内容管理入口用 config('jalen-foundation.admin_path')
- 最小 diff；不要 git commit

验收：curl /cases 与 css/front.css 为 200；HTML 无未授权 CDN；浏览器有布局；触及 PHP 则 php -l。
