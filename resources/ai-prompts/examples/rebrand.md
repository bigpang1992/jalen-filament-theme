你在仓库 jalen-filament-theme 工作。请按本仓「AI 快速开发」工作流（/ai）把演示站改成我的品牌表达。

目标品牌名：【填写你的品牌】；一句话定位：【填写】。
改动范围：
- 前台首页 / 关于文案对齐品牌语气（resources/views/front/）
- 样式仍用 public/css/front.css（jf-）；禁止外链 CDN / Google Fonts
- 站点名与 Logo 优先走 SiteSetting / 内容管理，不要写死旧演示名
- 不要改 ADMIN_PATH、不要动主题包登录皮肤，除非我明确要求
- 最小 diff；不要 git commit

验收：curl /、/about、css/front.css 为 200；无未授权 CDN；浏览器首屏品牌可读；php -l 触及 PHP。
