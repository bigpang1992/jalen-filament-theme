<?php

declare(strict_types=1);

namespace App\Support;

/**
 * 官网 / 落地页基础页面文案真源（7 语）。
 * 仅使用标准富文本语义 HTML（h2/h3/p/ul/ol/li/strong/blockquote/table），兼容后台 RichEditor。
 */
final class OfficialPageCopy
{
    /**
     * @return array<string, array<string, array<string, string>>>
     */
    public static function extraPages(): array
    {
        return [
            'help' => self::help(),
            'privacy' => self::privacy(),
            'terms' => self::terms(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function extraSeedPages(): array
    {
        $all = self::extraPages();
        $out = [];
        $sort = 6;
        foreach ($all as $slug => $locales) {
            $zh = $locales['zh_CN'];
            $out[] = [
                'title' => $zh['title'],
                'slug' => $slug,
                'kind' => 'custom',
                'excerpt' => $zh['excerpt'],
                'body' => $zh['body'],
                'seo_title' => $zh['seo_title'],
                'seo_description' => $zh['seo_description'],
                'sort' => $sort++,
            ];
        }

        return $out;
    }

    /**
     * @return array<string, array<string, array<string, string>>>
     */
    public static function extraI18n(): array
    {
        $out = [];
        foreach (self::extraPages() as $slug => $locales) {
            unset($locales['zh_CN']);
            $out[$slug] = $locales;
        }

        return $out;
    }

    /**
     * @return array<string, array{title: string, excerpt: string, body: string, seo_title: string, seo_description: string}>
     */
    private static function help(): array
    {
        return [
            'zh_CN' => [
                'title' => '帮助中心',
                'excerpt' => '汇总产品索样、技术资料、验厂预约与日常商务咨询的常见问题。',
                'seo_title' => '帮助中心 · 东华金龙',
                'seo_description' => '索样流程、技术资料、验厂预约与商务沟通指引。',
                'body' => '<p>欢迎查阅 <strong>东华金龙</strong> 帮助中心。无论您处于初步选型、样品评估还是长期合作阶段，都可以通过本页快速了解我们的对接方式。</p>'
                    .'<h2>一、索样与选型流程</h2>'
                    .'<ol>'
                    .'<li><strong>确认用途与规格：</strong>在产品中心选择对应品类（食品级、医药级、工业级或饲料级），查看基础指标与包装说明。</li>'
                    .'<li><strong>提交索样留言：</strong>通过联系页说明公司名称、应用领域、目标规格与预计用量。</li>'
                    .'<li><strong>安排寄样与对接：</strong>工作日收到信息后，由客户协调人员确认库存并反馈寄送安排。</li>'
                    .'</ol>'
                    .'<h2>二、常见问题</h2>'
                    .'<ul>'
                    .'<li><strong>能否提供批次检验报告（COA）？</strong>可以。合作订单均按约定随货或电子形式提供对应批次资料。</li>'
                    .'<li><strong>如何预约验厂或技术交流？</strong>请提前通过联系页留言或致电 400-000-1979，我们会安排接待路线与对接人员。</li>'
                    .'<li><strong>支持在线直接下单吗？</strong>本官网为展示与商务咨询入口，暂不开放零售在线支付；批量采购请直接联系商务人员。</li>'
                    .'</ul>'
                    .'<blockquote><p>工作日接待时间：周一至周五 8:30–17:30 · 电话 400-000-1979 · 邮箱 donghua@example.com（演示信息）</p></blockquote>',
            ],
            'zh_TW' => [
                'title' => '幫助中心',
                'excerpt' => '彙整產品索樣、技術資料、驗廠預約與商務諮詢常見問題。',
                'seo_title' => '幫助中心 · 東華金龍',
                'seo_description' => '索樣流程、技術資料與商務溝通指引。',
                'body' => '<p>歡迎查閱 <strong>東華金龍</strong> 幫助中心，快速了解我們的選型、索樣、驗廠與商務對接流程。</p>'
                    .'<h2>一、索樣與選型</h2>'
                    .'<ol>'
                    .'<li>於產品中心確認對應品類與基礎指標。</li>'
                    .'<li>透過聯繫頁說明應用領域、目標規格與預計用量。</li>'
                    .'<li>工作日收到訊息後由客戶協調人員確認寄樣安排。</li>'
                    .'</ol>'
                    .'<h2>二、常見問題</h2>'
                    .'<ul>'
                    .'<li><strong>批次檢驗報告（COA）：</strong>可按約定隨貨或電子提供。</li>'
                    .'<li><strong>驗廠預約：</strong>請提前致電 400-000-1979 或留言預約。</li>'
                    .'</ul>',
            ],
            'en' => [
                'title' => 'Help Center',
                'excerpt' => 'Frequently asked questions about product samples, technical documents, audits, and business inquiries.',
                'seo_title' => 'Help Center · Donghua Jinlong',
                'seo_description' => 'Sample requests, technical documentation, and audit scheduling guide.',
                'body' => '<p>Welcome to the <strong>Donghua Jinlong</strong> Help Center. Whether you are evaluating grades or planning a long-term supply partnership, start here.</p>'
                    .'<h2>1. Sample Requests</h2>'
                    .'<ol>'
                    .'<li><strong>Confirm application &amp; grade:</strong> Browse Products for food, pharma, industrial, or feed specifications.</li>'
                    .'<li><strong>Submit inquiry details:</strong> Share your company name, intended use, target spec, and estimated volume on the Contact page.</li>'
                    .'<li><strong>Dispatch &amp; follow-up:</strong> Our coordinators confirm availability and share shipping details on business days.</li>'
                    .'</ol>'
                    .'<h2>2. Common Questions</h2>'
                    .'<ul>'
                    .'<li><strong>Certificates of Analysis (COA):</strong> Batch documentation is provided as agreed for confirmed orders.</li>'
                    .'<li><strong>Facility Audits:</strong> Please schedule visits in advance via the Contact page or call 400-000-1979.</li>'
                    .'<li><strong>Direct Online Checkout:</strong> This website is dedicated to product information and B2B inquiries rather than retail checkout.</li>'
                    .'</ul>'
                    .'<blockquote><p>Business hours: Mon–Fri 8:30–17:30 · Phone: 400-000-1979 · Email: donghua@example.com (demo)</p></blockquote>',
            ],
            'es' => [
                'title' => 'Centro de ayuda',
                'excerpt' => 'Preguntas frecuentes sobre muestras, documentación técnica y visitas.',
                'seo_title' => 'Centro de ayuda · Donghua Jinlong',
                'seo_description' => 'Guía de muestras, documentos y consultas.',
                'body' => '<p>Consulte el proceso para solicitar muestras, certificados de análisis (COA) o concertar una visita técnica.</p>'
                    .'<ul><li><strong>Muestras:</strong> Indique aplicación, grado y volumen estimado en Contacto.</li><li><strong>Horario:</strong> Lunes a viernes 8:30–17:30 · donghua@example.com</li></ul>',
            ],
            'fr' => [
                'title' => 'Centre d’aide',
                'excerpt' => 'Questions fréquentes sur les échantillons, dossiers techniques et audits.',
                'seo_title' => 'Centre d’aide · Donghua Jinlong',
                'seo_description' => 'Guide des échantillons, documents et visites.',
                'body' => '<p>Retrouvez ici les étapes pour demander un échantillon, un certificat d’analyse (COA) ou planifier un audit.</p>'
                    .'<ul><li><strong>Échantillons :</strong> Précisez l’application, le grade et le volume estimé via Contact.</li><li><strong>Horaires :</strong> Lun–Ven 8:30–17:30 · donghua@example.com</li></ul>',
            ],
            'de' => [
                'title' => 'Hilfe-Center',
                'excerpt' => 'Häufige Fragen zu Mustern, technischen Unterlagen und Werksbesuchen.',
                'seo_title' => 'Hilfe-Center · Donghua Jinlong',
                'seo_description' => 'Leitfaden zu Mustern, Dokumenten und Audits.',
                'body' => '<p>Hier finden Sie Hinweise zu Musteranfragen, Analysenzertifikaten (COA) und Terminvereinbarungen.</p>'
                    .'<ul><li><strong>Muster:</strong> Einsatzbereich, Spezifikation und geschätzte Menge über Kontakt senden.</li><li><strong>Zeiten:</strong> Mo–Fr 8:30–17:30 · donghua@example.com</li></ul>',
            ],
            'ja' => [
                'title' => 'ヘルプセンター',
                'excerpt' => 'サンプル依頼、技術資料、工場監査予約に関するよくある質問です。',
                'seo_title' => 'ヘルプセンター · 東華金龍',
                'seo_description' => 'サンプル・資料・工場監査のご案内。',
                'body' => '<p>製品選定やサンプル依頼、ロット資料（COA）のご請求、工場見学の予約手順をご案内します。</p>'
                    .'<ul><li><strong>サンプル：</strong>用途・規格・予定数量をお問い合わせページからお知らせください。</li><li><strong>営業時間：</strong>平日 8:30–17:30 · donghua@example.com</li></ul>',
            ],
        ];
    }

    /**
     * @return array<string, array{title: string, excerpt: string, body: string, seo_title: string, seo_description: string}>
     */
    private static function privacy(): array
    {
        return [
            'zh_CN' => [
                'title' => '隐私政策',
                'excerpt' => '说明我们在官网咨询、索样与招聘沟通中如何收集、使用与保护您的信息。',
                'seo_title' => '隐私政策 · 东华金龙',
                'seo_description' => '企业官网个人信息保护说明。',
                'body' => '<p><strong>更新日期：</strong>2026 年 12 月 29 日</p>'
                    .'<p>我们重视每一位访客与合作伙伴的隐私。本政策说明您在浏览官网、提交咨询留言或投递应聘信息时，我们如何处理相关信息。</p>'
                    .'<h2>一、信息收集范围</h2>'
                    .'<ul>'
                    .'<li><strong>商务咨询与索样：</strong>姓名、公司、电话、邮箱及咨询正文。</li>'
                    .'<li><strong>应聘信息：</strong>意向岗位、联系方式及您自愿提供的说明内容。</li>'
                    .'<li><strong>基础安全日志：</strong>为保障网站稳定与防范恶意访问所需的必要访问记录。</li>'
                    .'</ul>'
                    .'<h2>二、使用原则与安全保护</h2>'
                    .'<p>所收集信息仅用于响应您的咨询、安排对接、评估招聘意向及保障网站安全。我们<strong>不会出售或擅自向无关第三方提供</strong>您的联系资料，并采取加密传输与访问权限控制措施妥善保管。</p>'
                    .'<h2>三、联系与权利行使</h2>'
                    .'<p>如需查询、更正或删除您提交过的信息，请致信 <strong>donghua@example.com</strong>。</p>'
                    .'<blockquote><p>演示说明：本文为企业官网示范文本，正式上线前请结合实际主体与适用法规审定替换。</p></blockquote>',
            ],
            'zh_TW' => [
                'title' => '隱私政策',
                'excerpt' => '說明我們在官網諮詢、索樣與招募溝通中如何保護您的資訊。',
                'seo_title' => '隱私政策 · 東華金龍',
                'seo_description' => '企業官網個人資訊保護說明。',
                'body' => '<p><strong>更新日期：</strong>2026 年 12 月 29 日</p>'
                    .'<p>我們僅為回覆商務諮詢、索樣對接與招募聯繫之目的蒐集您主動提交的聯絡資訊，並採取加密與權限控管措施保護資料安全，絕不出售給第三方。</p>'
                    .'<p>如需查詢或刪除已提交資訊，請聯繫 <strong>donghua@example.com</strong>。</p>',
            ],
            'en' => [
                'title' => 'Privacy Policy',
                'excerpt' => 'How we collect, use, and safeguard contact details submitted via inquiries and applications.',
                'seo_title' => 'Privacy Policy · Donghua Jinlong',
                'seo_description' => 'How Donghua Jinlong handles visitor and inquiry information.',
                'body' => '<p><strong>Last updated:</strong> December 29, 2026</p>'
                    .'<p>We respect your privacy. Information submitted through contact forms, sample requests, or career applications is used solely to respond to your request and maintain website security.</p>'
                    .'<h2>Protection &amp; Sharing</h2>'
                    .'<p>We <strong>do not sell</strong> visitor data. Access is restricted to authorized staff, and data is protected using encrypted transport and access controls.</p>'
                    .'<h2>Your Rights</h2>'
                    .'<p>To request access, correction, or deletion of submitted information, email <strong>donghua@example.com</strong>.</p>'
                    .'<blockquote><p>Demo Notice: Replace this sample policy with your legal counsel-approved version before launch.</p></blockquote>',
            ],
            'es' => [
                'title' => 'Política de privacidad',
                'excerpt' => 'Cómo protegemos los datos enviados en consultas y candidaturas.',
                'seo_title' => 'Privacidad · Donghua Jinlong',
                'seo_description' => 'Protección de datos del sitio corporativo.',
                'body' => '<p>Los datos enviados a través del formulario de contacto o empleo se usan únicamente para atender su solicitud y garantizar la seguridad del sitio. <strong>No vendemos</strong> datos personales. Contacto: <strong>donghua@example.com</strong>.</p>',
            ],
            'fr' => [
                'title' => 'Politique de confidentialité',
                'excerpt' => 'Comment nous protégeons les coordonnées transmises via nos formulaires.',
                'seo_title' => 'Confidentialité · Donghua Jinlong',
                'seo_description' => 'Protection des données du site officiel.',
                'body' => '<p>Les informations transmises via les formulaires de contact ou de candidature servent uniquement à répondre à vos demandes. Nous <strong>ne vendons pas</strong> vos données. Contact : <strong>donghua@example.com</strong>.</p>',
            ],
            'de' => [
                'title' => 'Datenschutzerklärung',
                'excerpt' => 'Wie wir über Formulare übermittelte Kontaktdaten schützen.',
                'seo_title' => 'Datenschutz · Donghua Jinlong',
                'seo_description' => 'Datenschutzhinweise der Unternehmenswebsite.',
                'body' => '<p>Über Kontakt- oder Bewerbungsformulare übermittelte Angaben nutzen wir ausschließlich zur Bearbeitung Ihrer Anfrage. Wir <strong>verkaufen keine</strong> Daten. Kontakt: <strong>donghua@example.com</strong>.</p>',
            ],
            'ja' => [
                'title' => 'プライバシーポリシー',
                'excerpt' => 'お問い合わせや採用応募でお預かりする個人情報の保護方針です。',
                'seo_title' => 'プライバシーポリシー · 東華金龍',
                'seo_description' => '公式サイトの個人情報保護方針。',
                'body' => '<p>お問い合わせ・サンプル依頼・採用応募でご提供いただいた情報は、ご対応およびセキュリティ維持のみに使用し、第三者へ販売しません。削除等のご要望は <strong>donghua@example.com</strong> までご連絡ください。</p>',
            ],
        ];
    }

    /**
     * @return array<string, array{title: string, excerpt: string, body: string, seo_title: string, seo_description: string}>
     */
    private static function terms(): array
    {
        return [
            'zh_CN' => [
                'title' => '使用条款',
                'excerpt' => '规范官网信息查阅、技术参数声明与知识产权的使用约定。',
                'seo_title' => '使用条款 · 东华金龙',
                'seo_description' => '企业官网使用条款与声明。',
                'body' => '<p><strong>更新日期：</strong>2026 年 12 月 29 日</p>'
                    .'<p>感谢访问本网站。您浏览或使用本站内容，即表示同意遵守以下使用条款。</p>'
                    .'<h2>一、信息与规格声明</h2>'
                    .'<p>本网站展示的产品介绍、工艺说明与新闻资料旨在提供一般性参考，具体技术指标、包装规格、交付周期与合规承诺以双方正式签署的合同或随货文件为准。</p>'
                    .'<h2>二、知识产权</h2>'
                    .'<p>本站文字、图片、版式及标识等均受法律保护，未经书面许可不得用于商业转载或修改。</p>'
                    .'<h2>三、责任限制与条款更新</h2>'
                    .'<p>我们尽力保持内容准确与服务稳定，但不对因网络环境或不可抗力导致的短暂中断承担责任。条款更新后发布于本页，继续使用即视为接受。</p>'
                    .'<blockquote><p>演示说明：本文为企业官网示范条款，正式上线前请替换为经法务审核的正式文本。</p></blockquote>',
            ],
            'zh_TW' => [
                'title' => '使用條款',
                'excerpt' => '規範官網資訊查閱、技術參數聲明與智慧財產權的使用約定。',
                'seo_title' => '使用條款 · 東華金龍',
                'seo_description' => '企業官網使用條款與聲明。',
                'body' => '<p><strong>更新日期：</strong>2026 年 12 月 29 日</p>'
                    .'<p>本網站展示的產品與技術資訊僅供一般參考，具體指標與交付條件以正式合約為準。未經書面許可不得商業轉載站內內容。</p>',
            ],
            'en' => [
                'title' => 'Terms of Use',
                'excerpt' => 'Guidelines covering website content, technical specification disclaimers, and intellectual property.',
                'seo_title' => 'Terms of Use · Donghua Jinlong',
                'seo_description' => 'Corporate website terms of use and disclaimers.',
                'body' => '<p><strong>Last updated:</strong> December 29, 2026</p>'
                    .'<p>By accessing this website, you agree to these terms. Product summaries and technical notes are provided for general reference; final specifications, packaging, and delivery terms are governed by formal written agreements.</p>'
                    .'<h2>Intellectual Property</h2>'
                    .'<p>All content, graphics, and trademarks are protected by law and may not be copied or reused commercially without written permission.</p>'
                    .'<blockquote><p>Demo Notice: Replace with your finalized legal terms before production launch.</p></blockquote>',
            ],
            'es' => [
                'title' => 'Términos de uso',
                'excerpt' => 'Condiciones sobre el contenido técnico y la propiedad intelectual.',
                'seo_title' => 'Términos · Donghua Jinlong',
                'seo_description' => 'Condiciones de uso del sitio web.',
                'body' => '<p>La información publicada es orientativa; las especificaciones finales se rigen por contrato formal. Todos los contenidos están protegidos por derechos de propiedad intelectual.</p>',
            ],
            'fr' => [
                'title' => 'Conditions d’utilisation',
                'excerpt' => 'Règles relatives aux informations techniques et à la propriété intellectuelle.',
                'seo_title' => 'Conditions · Donghua Jinlong',
                'seo_description' => 'Conditions d’utilisation du site officiel.',
                'body' => '<p>Les informations techniques sont fournies à titre indicatif ; les spécifications définitives sont régies par contrat écrit. Les contenus sont protégés par le droit d’auteur.</p>',
            ],
            'de' => [
                'title' => 'Nutzungsbedingungen',
                'excerpt' => 'Hinweise zu technischen Angaben und Urheberrechten.',
                'seo_title' => 'Nutzungsbedingungen · Donghua Jinlong',
                'seo_description' => 'Nutzungsbedingungen der Unternehmenswebsite.',
                'body' => '<p>Produkt- und Technikangaben dienen der allgemeinen Information; verbindlich sind ausschließlich schriftliche Verträge. Alle Inhalte sind urheberrechtlich geschützt.</p>',
            ],
            'ja' => [
                'title' => '利用規約',
                'excerpt' => '掲載情報・技術仕様の免責および知的財産権に関する規約です。',
                'seo_title' => '利用規約 · 東華金龍',
                'seo_description' => '公式サイトの利用規約。',
                'body' => '<p>掲載している製品情報・技術説明は参考情報です。最終仕様・納期等は正式な契約書に基づきます。掲載内容の無断転載・商用利用を禁じます。</p>',
            ],
        ];
    }
}
