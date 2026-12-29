<?php

declare(strict_types=1);

namespace App\Support;

/**
 * 商城 / 论坛商城基础页面与法务文案（关于我们、配送说明、隐私政策、使用条款，7 语）。
 */
final class ShopPolicyCopy
{
    /**
     * @return array<string, array<string, array{title: string, excerpt: string, body: string}>>
     */
    public static function all(): array
    {
        return [
            'about' => self::about(),
            'shipping' => self::shipping(),
            'privacy' => self::privacy(),
            'terms' => self::terms(),
        ];
    }

    /**
     * @return array<string, array{title: string, excerpt: string, body: string}>
     */
    private static function about(): array
    {
        return [
            'zh_CN' => [
                'title' => '关于我们',
                'excerpt' => '专注日常好物与清晰透明的购物体验，让每一次下单都省心可靠。',
                'body' => '<p><strong>Jalen优选（Jalen Select）</strong>致力于筛选实用、耐用、定价透明的居家日用、服饰鞋包、数码配件、食品茶饮与玩具文创商品。我们相信好的零售体验不在于花哨促销，而在于把选品、规格说明、运费规则与售后承诺都讲清楚。</p>'
                    .'<h2>我们的服务理念</h2>'
                    .'<ul>'
                    .'<li><strong>明码标价：</strong>商品价格、原价对比与满减门槛清晰展示，不设隐藏收费。</li>'
                    .'<li><strong>高效履约：</strong>支持快递发货与指定自提点自提，订单状态全程可追踪。</li>'
                    .'<li><strong>可靠售后：</strong>建立规范的仅退款与退货退款流程，让您的购买更有保障。</li>'
                    .'</ul>'
                    .'<h2>联系我们</h2>'
                    .'<ul>'
                    .'<li><strong>客服热线：</strong>400-000-2608（工作日 9:00–18:00）</li>'
                    .'<li><strong>电子邮箱：</strong>shop@example.com</li>'
                    .'<li><strong>自提地址：</strong>演示园区自提路 8 号</li>'
                    .'</ul>'
                    .'<blockquote><p>说明：Jalen优选为虚构演示商城，以上地址、电话与邮箱均为演示信息。正式上线前请在后台「站点设置」与本文档中更新为真实主体信息。</p></blockquote>',
            ],
            'zh_TW' => [
                'title' => '關於我們',
                'excerpt' => '專注日常好物與清晰透明的購物體驗，讓每一次下單都省心可靠。',
                'body' => '<p><strong>Jalen優選（Jalen Select）</strong>致力於篩選實用、耐用、定價透明的居家日用、服飾鞋包、數碼配件、食品茶飲與玩具文創商品。我們相信好的零售體驗在於把選品、規格說明、運費規則與售後承諾都講清楚。</p>'
                    .'<h2>我們的服務理念</h2>'
                    .'<ul>'
                    .'<li><strong>明碼標價：</strong>商品價格與滿減門檻清晰展示，不設隱藏收費。</li>'
                    .'<li><strong>高效履約：</strong>支援快遞發貨與指定自提點自提，訂單狀態全程可追蹤。</li>'
                    .'<li><strong>可靠售後：</strong>建立規範的僅退款與退貨退款流程。</li>'
                    .'</ul>'
                    .'<h2>聯繫我們</h2>'
                    .'<ul>'
                    .'<li><strong>客服熱線：</strong>400-000-2608（工作日 9:00–18:00）</li>'
                    .'<li><strong>電子郵箱：</strong>shop@example.com</li>'
                    .'<li><strong>自提地址：</strong>演示園區自提路 8 號</li>'
                    .'</ul>'
                    .'<blockquote><p>說明：Jalen優選為虛構演示商城，以上資料均為演示資訊。正式上線前請替換為實際主體資訊。</p></blockquote>',
            ],
            'en' => [
                'title' => 'About Us',
                'excerpt' => 'Everyday essentials curated with transparent pricing, reliable fulfillment, and straightforward support.',
                'body' => '<p><strong>Jalen Select</strong> curates practical, durable everyday essentials across home living, apparel, digital accessories, tea &amp; snacks, and gifts. We believe great retail starts with clear specifications, honest pricing, and dependable service.</p>'
                    .'<h2>What Guides Us</h2>'
                    .'<ul>'
                    .'<li><strong>Transparent Pricing:</strong> Clear unit prices, promotion thresholds, and zero hidden fees.</li>'
                    .'<li><strong>Flexible Fulfillment:</strong> Express delivery and convenient store pickup with live status updates.</li>'
                    .'<li><strong>Clear After-Sales:</strong> Structured refund and return workflows backed by responsive support.</li>'
                    .'</ul>'
                    .'<h2>Contact</h2>'
                    .'<ul>'
                    .'<li><strong>Phone:</strong> 400-000-2608 (Weekdays 9:00–18:00)</li>'
                    .'<li><strong>Email:</strong> shop@example.com</li>'
                    .'<li><strong>Pickup Point:</strong> No. 8 Pickup Road, Demo Park</li>'
                    .'</ul>'
                    .'<blockquote><p>Notice: Jalen Select is a fictional demo store. Replace these sample details with your legal entity and contact information before launch.</p></blockquote>',
            ],
            'es' => [
                'title' => 'Sobre nosotros',
                'excerpt' => 'Artículos cotidianos seleccionados con precios transparentes y atención clara.',
                'body' => '<p><strong>Jalen Select</strong> reúne productos prácticos para el hogar, moda, accesorios digitales y alimentación con precios claros y un servicio de posventa transparente.</p>'
                    .'<h2>Contacto</h2>'
                    .'<ul><li><strong>Teléfono:</strong> 400-000-2608 (laborables 9:00–18:00)</li><li><strong>Correo:</strong> shop@example.com</li><li><strong>Dirección:</strong> Calle Recogida 8, Parque Demo</li></ul>'
                    .'<blockquote><p>Aviso: Jalen Select es una tienda ficticia de demostración.</p></blockquote>',
            ],
            'fr' => [
                'title' => 'À propos',
                'excerpt' => 'Des essentiels du quotidien à prix clairs, avec une livraison fiable et un SAV transparent.',
                'body' => '<p><strong>Jalen Select</strong> sélectionne des produits pratiques pour la maison, la mode, le numérique et l’épicerie fine, avec des tarifs transparents et un suivi clair.</p>'
                    .'<h2>Contact</h2>'
                    .'<ul><li><strong>Téléphone :</strong> 400-000-2608 (semaine 9:00–18:00)</li><li><strong>E-mail :</strong> shop@example.com</li><li><strong>Adresse :</strong> 8 rue du Retrait, Parc Démo</li></ul>'
                    .'<blockquote><p>Remarque : Jalen Select est une boutique de démonstration fictive.</p></blockquote>',
            ],
            'de' => [
                'title' => 'Über uns',
                'excerpt' => 'Ausgewählte Alltagswaren mit klaren Preisen, verlässlichem Versand und fairem Service.',
                'body' => '<p><strong>Jalen Select</strong> bietet praktische Alltagsprodukte aus den Bereichen Wohnen, Mode, Digital und Genuss mit transparenten Preisen und nachvollziehbarem Kundenservice.</p>'
                    .'<h2>Kontakt</h2>'
                    .'<ul><li><strong>Telefon:</strong> 400-000-2608 (werktags 9:00–18:00)</li><li><strong>E-Mail:</strong> shop@example.com</li><li><strong>Adresse:</strong> Abholweg 8, Demo-Park</li></ul>'
                    .'<blockquote><p>Hinweis: Jalen Select ist ein fiktiver Demo-Shop.</p></blockquote>',
            ],
            'ja' => [
                'title' => '私たちについて',
                'excerpt' => '毎日の暮らしに寄り添うアイテムを、明朗な価格と丁寧なサポートでお届けします。',
                'body' => '<p><strong>Jalenセレクト</strong>は、日用品・ファッション・デジタル小物・食品などを中心に、実用性と価格の透明さを重視して品揃えしています。</p>'
                    .'<h2>お問い合わせ</h2>'
                    .'<ul><li><strong>電話：</strong>400-000-2608（平日 9:00–18:00）</li><li><strong>メール：</strong>shop@example.com</li><li><strong>受取場所：</strong>デモパーク受取路8号</li></ul>'
                    .'<blockquote><p>注記：Jalenセレクトは架空のデモショップです。本番公開前に実際の情報へ差し替えてください。</p></blockquote>',
            ],
        ];
    }

    /**
     * @return array<string, array{title: string, excerpt: string, body: string}>
     */
    private static function shipping(): array
    {
        return [
            'zh_CN' => [
                'title' => '配送说明',
                'excerpt' => '支持快递发货与到店自提两种履约方式，发货与物流信息全程可查。',
                'body' => '<p>我们在确认订单后尽快安排打包发货，您可根据需要选择快递配送或到店自提。</p>'
                    .'<h2>配送方式对比</h2>'
                    .'<table><thead><tr><th>方式</th><th>费用</th><th>时效参考</th></tr></thead><tbody>'
                    .'<tr><td><strong>快递发货</strong></td><td>满 99 元包邮，未满 8 元</td><td>工作日 24–48 小时内发出</td></tr>'
                    .'<tr><td><strong>到店自提</strong></td><td>免运费</td><td>备货完成后凭订单信息自提</td></tr>'
                    .'</tbody></table>'
                    .'<h2>签收提示</h2>'
                    .'<ul>'
                    .'<li>签收前请核对包裹数量及外包装完好情况；如有明显破损或湿损，建议拍照留存并联系客服。</li>'
                    .'<li>部分活动商品、预售商品或大件商品的发货时间以商品详情页标注为准。</li>'
                    .'</ul>',
            ],
            'zh_TW' => [
                'title' => '配送說明',
                'excerpt' => '支援快遞發貨與到店自提兩種方式，發貨與物流資訊全程可查。',
                'body' => '<p>我們在確認訂單後盡快安排打包發貨，您可選擇快遞配送或到店自提。</p>'
                    .'<table><thead><tr><th>方式</th><th>費用</th><th>時效參考</th></tr></thead><tbody>'
                    .'<tr><td><strong>快遞發貨</strong></td><td>滿 99 元包郵，未滿 8 元</td><td>工作日 24–48 小時內發出</td></tr>'
                    .'<tr><td><strong>到店自提</strong></td><td>免運費</td><td>備貨完成後憑訂單資訊自提</td></tr>'
                    .'</tbody></table>'
                    .'<p>簽收前請檢查包裹數量與外包裝完好狀況，如有破損請拍照留存並聯繫客服。</p>',
            ],
            'en' => [
                'title' => 'Shipping Information',
                'excerpt' => 'Choose express delivery or free store pickup with end-to-end order tracking.',
                'body' => '<p>Orders are packed promptly after confirmation. Select the fulfillment option that works best at checkout.</p>'
                    .'<table><thead><tr><th>Method</th><th>Cost</th><th>Estimated Dispatch</th></tr></thead><tbody>'
                    .'<tr><td><strong>Express Delivery</strong></td><td>Free over ¥99 (¥8 otherwise)</td><td>1–2 business days</td></tr>'
                    .'<tr><td><strong>Store Pickup</strong></td><td>Free</td><td>Ready for pickup once packed</td></tr>'
                    .'</tbody></table>'
                    .'<p>Please inspect your package upon arrival and take photos if any outer damage is visible before contacting support.</p>',
            ],
            'es' => [
                'title' => 'Información de envío',
                'excerpt' => 'Envío exprés o recogida gratuita en tienda con seguimiento completo.',
                'body' => '<p>Preparamos los pedidos tras su confirmación. Puede elegir envío exprés (gratis desde ¥99, ¥8 por debajo) o recogida gratuita en tienda.</p><p>Revise el estado del paquete al recibirlo y conserve fotos si detecta daños.</p>',
            ],
            'fr' => [
                'title' => 'Informations de livraison',
                'excerpt' => 'Livraison express ou retrait gratuit en boutique avec suivi.',
                'body' => '<p>Les commandes sont préparées rapidement. Choisissez la livraison express (offerte dès ¥99, sinon ¥8) ou le retrait gratuit en boutique.</p><p>Vérifiez l’état du colis à la réception et prenez des photos en cas d’avarie.</p>',
            ],
            'de' => [
                'title' => 'Versandinformationen',
                'excerpt' => 'Expressversand oder kostenlose Abholung im Laden mit Sendungsverfolgung.',
                'body' => '<p>Bestellungen werden zügig verpackt. Wählen Sie Expressversand (frei ab ¥99, sonst ¥8) oder kostenlose Abholung im Laden.</p><p>Bitte prüfen Sie das Paket bei Erhalt und dokumentieren Sie sichtbare Schäden mit Fotos.</p>',
            ],
            'ja' => [
                'title' => '配送について',
                'excerpt' => '宅配便と無料の店舗受取からお選びいただけます。',
                'body' => '<p>ご注文確認後、速やかに発送準備を行います。宅配便（99元以上で無料、未満は8元）または無料の店舗受取をご利用いただけます。</p><p>受取時は外装や数量をご確認のうえ、破損がある場合は写真を残してご連絡ください。</p>',
            ],
        ];
    }

    /**
     * @return array<string, array{title: string, excerpt: string, body: string}>
     */
    private static function privacy(): array
    {
        return [
            'zh_CN' => [
                'title' => '隐私政策',
                'excerpt' => '说明我们如何收集、使用、保护您的个人信息，以及您依法享有的查询、更正与删除权利。',
                'body' => '<p><strong>更新日期：</strong>2026 年 12 月 29 日</p>'
                    .'<p>我们高度重视您的个人隐私与信息安全。本隐私政策旨在清晰说明您在访问本站、注册会员及下单购买过程中，我们如何收集、使用、存储与保护您的个人信息。</p>'
                    .'<h2>一、我们收集的信息</h2>'
                    .'<ul>'
                    .'<li><strong>账号信息：</strong>昵称、邮箱、手机号及加密存储的登录密码。</li>'
                    .'<li><strong>交易与履约信息：</strong>收货人姓名、联系电话、收货地址、订单明细与售后沟通记录。</li>'
                    .'<li><strong>技术与安全信息：</strong>为保障会话安全、防刷及排查故障所必需的基础访问日志与 Cookie。</li>'
                    .'</ul>'
                    .'<h2>二、信息使用目的</h2>'
                    .'<p>我们仅在完成以下正当用途所必需的范围内处理您的信息：</p>'
                    .'<ol>'
                    .'<li>处理订单、安排配送/自提、办理售后与退款；</li>'
                    .'<li>提供会员中心、地址簿、优惠券、积分与客服咨询服务；</li>'
                    .'<li>维护平台安全、防范欺诈与滥用行为；</li>'
                    .'<li>履行适用的法律法规义务。</li>'
                    .'</ol>'
                    .'<h2>三、信息共享与保护</h2>'
                    .'<p>我们<strong>不会出售</strong>您的个人信息。仅在履约所必需（如向物流服务商提供收件信息）或法律法规要求的情况下进行最小化共享。平台采用加密传输、密码哈希、最小权限访问控制等安全措施保护数据。</p>'
                    .'<h2>四、您的权利</h2>'
                    .'<p>您可随时在会员中心查看、更正个人资料与收货地址；如需注销账号、撤回授权或行使其他个人信息权利，请通过 <strong>shop@example.com</strong> 联系我们。</p>'
                    .'<blockquote><p>演示说明：本文为通用隐私政策示范文本，仅供演示参考。正式上线前请结合您的实际业务主体、第三方服务清单及当地法规（如 PIPL / GDPR）进行合规审定与替换。</p></blockquote>',
            ],
            'zh_TW' => [
                'title' => '隱私政策',
                'excerpt' => '說明我們如何蒐集、使用、保護您的個人資訊，以及您依法享有的權利。',
                'body' => '<p><strong>更新日期：</strong>2026 年 12 月 29 日</p>'
                    .'<p>我們高度重視您的個人隱私與資訊安全。本政策說明您在使用本站、註冊會員與下單過程中，我們如何處理您的個人資訊。</p>'
                    .'<h2>一、我們蒐集的資訊</h2>'
                    .'<ul>'
                    .'<li><strong>帳號資訊：</strong>暱稱、電子郵箱、手機號碼及加密儲存的密碼。</li>'
                    .'<li><strong>交易資訊：</strong>收貨人姓名、電話、地址、訂單明細與售後記錄。</li>'
                    .'<li><strong>安全資訊：</strong>維持會話與防範濫用所需的基本日誌與 Cookie。</li>'
                    .'</ul>'
                    .'<h2>二、資訊使用與保護</h2>'
                    .'<p>您的資訊僅用於履約配送、售後服務、帳號安全與法定義務。我們<strong>不會出售</strong>您的個人資料，並採用加密傳輸與權限控管保護數據安全。</p>'
                    .'<h2>三、您的權利</h2>'
                    .'<p>您可於會員中心查閱或更正個人資料，如需刪除或註銷請聯繫 <strong>shop@example.com</strong>。</p>'
                    .'<blockquote><p>演示說明：本文為示範文本，正式上線前請依實際營運主體與當地法規審定後替換。</p></blockquote>',
            ],
            'en' => [
                'title' => 'Privacy Policy',
                'excerpt' => 'How we collect, use, protect your personal data, and the rights available to you.',
                'body' => '<p><strong>Last updated:</strong> December 29, 2026</p>'
                    .'<p>We respect your privacy and are committed to protecting personal information collected when you browse our store, create an account, or place an order.</p>'
                    .'<h2>1. Information We Collect</h2>'
                    .'<ul>'
                    .'<li><strong>Account data:</strong> Name, email address, phone number, and securely hashed password.</li>'
                    .'<li><strong>Order &amp; delivery data:</strong> Recipient name, shipping address, order items, and after-sales correspondence.</li>'
                    .'<li><strong>Security &amp; essential logs:</strong> Necessary cookies and session logs used to keep the site secure and reliable.</li>'
                    .'</ul>'
                    .'<h2>2. How We Use Information</h2>'
                    .'<ol>'
                    .'<li>Fulfill orders, arrange shipping or pickup, and handle returns or refunds;</li>'
                    .'<li>Provide account features, saved addresses, coupons, points, and customer support;</li>'
                    .'<li>Detect fraud, prevent abuse, and comply with legal obligations.</li>'
                    .'</ol>'
                    .'<h2>3. Sharing &amp; Safeguards</h2>'
                    .'<p>We <strong>do not sell</strong> personal data. Information is shared only on a minimum-necessary basis (such as with delivery partners) or when required by law, protected by encryption and strict access controls.</p>'
                    .'<h2>4. Your Rights</h2>'
                    .'<p>You may review or update your profile and addresses in your account settings. To request deletion or exercise other data rights, contact <strong>shop@example.com</strong>.</p>'
                    .'<blockquote><p>Demo Notice: This template is provided for demonstration only. Have legal counsel review and replace it before production launch.</p></blockquote>',
            ],
            'es' => [
                'title' => 'Política de privacidad',
                'excerpt' => 'Cómo recopilamos, utilizamos y protegemos sus datos personales.',
                'body' => '<p><strong>Última actualización:</strong> 29 de diciembre de 2026</p>'
                    .'<p>Respetamos su privacidad. Solo recopilamos datos necesarios para gestionar cuentas, pedidos, entregas, posventa y seguridad del sitio (nombre, correo, teléfono, dirección y registros esenciales).</p>'
                    .'<h2>Uso y protección</h2>'
                    .'<p><strong>No vendemos</strong> datos personales. Solo los compartimos cuando es indispensable para el envío o por obligación legal, aplicando cifrado y control de acceso.</p>'
                    .'<h2>Sus derechos</h2>'
                    .'<p>Puede acceder, corregir o solicitar la eliminación de sus datos escribiendo a <strong>shop@example.com</strong>.</p>'
                    .'<blockquote><p>Aviso de demostración: sustituya este texto por su política revisada legalmente antes de publicar.</p></blockquote>',
            ],
            'fr' => [
                'title' => 'Politique de confidentialité',
                'excerpt' => 'Comment nous collectons, utilisons et protégeons vos données personnelles.',
                'body' => '<p><strong>Dernière mise à jour :</strong> 29 décembre 2026</p>'
                    .'<p>Nous respectons votre vie privée et ne collectons que les données nécessaires aux commandes, à la livraison, au SAV et à la sécurité du service.</p>'
                    .'<h2>Utilisation et protection</h2>'
                    .'<p>Nous <strong>ne vendons pas</strong> vos données. Elles sont protégées par chiffrement et contrôle d’accès.</p>'
                    .'<h2>Vos droits</h2>'
                    .'<p>Pour consulter, rectifier ou supprimer vos informations, écrivez à <strong>shop@example.com</strong>.</p>'
                    .'<blockquote><p>Modèle de démonstration à faire valider et remplacer avant la mise en production.</p></blockquote>',
            ],
            'de' => [
                'title' => 'Datenschutzerklärung',
                'excerpt' => 'Wie wir Ihre personenbezogenen Daten erheben, nutzen und schützen.',
                'body' => '<p><strong>Stand:</strong> 29. Dezember 2026</p>'
                    .'<p>Wir schützen Ihre Privatsphäre und verarbeiten nur Daten, die für Konto, Bestellung, Versand, Support und Systemsicherheit erforderlich sind.</p>'
                    .'<h2>Nutzung &amp; Schutz</h2>'
                    .'<p>Wir <strong>verkaufen keine</strong> personenbezogenen Daten. Der Schutz erfolgt durch Verschlüsselung und strenge Zugriffsbeschränkungen.</p>'
                    .'<h2>Ihre Rechte</h2>'
                    .'<p>Für Auskunft, Berichtigung oder Löschung kontaktieren Sie bitte <strong>shop@example.com</strong>.</p>'
                    .'<blockquote><p>Demo-Hinweis: Vor dem Produktivbetrieb durch Ihre rechtlich geprüfte Datenschutzerklärung ersetzen.</p></blockquote>',
            ],
            'ja' => [
                'title' => 'プライバシーポリシー',
                'excerpt' => '個人情報の取得・利用目的・安全管理およびお客様の権利について説明します。',
                'body' => '<p><strong>最終更新日：</strong>2026年12月29日</p>'
                    .'<p>当サイトはお客様のプライバシーを尊重し、アカウント管理、注文処理、配送、アフターサービス、セキュリティ維持に必要な範囲でのみ個人情報を取り扱います。</p>'
                    .'<h2>第三者提供と安全管理</h2>'
                    .'<p>個人情報を第三者に<strong>販売することはありません</strong>。暗号化通信やアクセス制御により情報を適切に保護します。</p>'
                    .'<h2>お客様の権利</h2>'
                    .'<p>登録情報の確認・修正はマイページから行えます。削除等のご要望は <strong>shop@example.com</strong> までご連絡ください。</p>'
                    .'<blockquote><p>デモ注記：本文はサンプルです。本番公開前に事業者の実態に合わせて法務確認のうえ差し替えてください。</p></blockquote>',
            ],
        ];
    }

    /**
     * @return array<string, array{title: string, excerpt: string, body: string}>
     */
    private static function terms(): array
    {
        return [
            'zh_CN' => [
                'title' => '使用条款',
                'excerpt' => '使用本站服务及下单前，请仔细阅读有关账号、价格、订单与知识产权的约定。',
                'body' => '<p><strong>更新日期：</strong>2026 年 12 月 29 日</p>'
                    .'<p>欢迎访问并使用本站服务。您浏览、注册账号或提交订单，即表示您已阅读、理解并同意遵守本使用条款。</p>'
                    .'<h2>一、账号与使用规范</h2>'
                    .'<ul>'
                    .'<li>请妥善保管账号与密码，不得将账号用于任何违法、欺诈或干扰平台正常运行的行为。</li>'
                    .'<li>您所填写的收货与联系信息应真实、准确、完整，以便订单顺利履约。</li>'
                    .'</ul>'
                    .'<h2>二、商品、价格与订单</h2>'
                    .'<ul>'
                    .'<li>本站尽力确保商品图片、参数、价格与库存信息准确，如因系统故障出现明显标价错误，我们保留取消异常订单并及时通知您的权利。</li>'
                    .'<li>优惠券、积分、秒杀与拼团等营销活动规则以具体活动页面说明为准。</li>'
                    .'</ul>'
                    .'<h2>三、知识产权</h2>'
                    .'<p>本站展示的版式设计、文字、图片、商标及软件代码均受相关法律保护。未经书面许可，不得擅自复制、改编或用于商业用途。</p>'
                    .'<h2>四、免责与条款变更</h2>'
                    .'<p>因不可抗力、网络波动或第三方服务中断导致的短暂不可用，我们将在合理范围内尽力恢复。我们保留根据业务调整更新本条款的权利，更新后继续使用即视为接受新条款。</p>'
                    .'<blockquote><p>演示说明：本站当前为功能演示环境，不接入真实支付通道。正式上线前请替换为经法务审核的正式用户协议。</p></blockquote>',
            ],
            'zh_TW' => [
                'title' => '使用條款',
                'excerpt' => '使用本站服務及下單前，請閱讀有關帳號、價格、訂單與智慧財產權的約定。',
                'body' => '<p><strong>更新日期：</strong>2026 年 12 月 29 日</p>'
                    .'<p>歡迎使用本站服務。您瀏覽、註冊帳號或提交訂單，即表示同意遵守本使用條款。</p>'
                    .'<h2>一、帳號與訂單規範</h2>'
                    .'<p>請妥善保管帳號密碼，並提供真實準確的收貨資訊。若因系統異常出現明顯標價錯誤，我們保留取消異常訂單並通知您的權利。</p>'
                    .'<h2>二、智慧財產權與免責</h2>'
                    .'<p>本站內容受相關法律保護，未經授權不得用於商業用途。因不可抗力導致的服務中斷，我們將盡力儘快恢復。</p>'
                    .'<blockquote><p>演示說明：本站為功能演示環境，正式上線前請替換為正式條款。</p></blockquote>',
            ],
            'en' => [
                'title' => 'Terms of Use',
                'excerpt' => 'Please review these terms regarding accounts, pricing, orders, and intellectual property.',
                'body' => '<p><strong>Last updated:</strong> December 29, 2026</p>'
                    .'<p>By browsing this website, creating an account, or placing an order, you agree to comply with these Terms of Use.</p>'
                    .'<h2>1. Accounts &amp; Conduct</h2>'
                    .'<ul>'
                    .'<li>Keep your login credentials secure and avoid any unlawful, fraudulent, or disruptive activity.</li>'
                    .'<li>Ensure your contact and shipping information is accurate and up to date.</li>'
                    .'</ul>'
                    .'<h2>2. Products, Pricing &amp; Orders</h2>'
                    .'<ul>'
                    .'<li>We strive for accuracy in product descriptions and pricing. In the event of a clear system pricing error, we reserve the right to cancel affected orders and notify you.</li>'
                    .'<li>Promotions, coupons, flash sales, and group buys follow the terms displayed on each campaign page.</li>'
                    .'</ul>'
                    .'<h2>3. Intellectual Property</h2>'
                    .'<p>All design, copy, imagery, trademarks, and code on this site are protected by law and may not be reproduced commercially without written permission.</p>'
                    .'<h2>4. Availability &amp; Updates</h2>'
                    .'<p>We may update these terms as the service evolves. Continued use constitutes acceptance of the revised terms.</p>'
                    .'<blockquote><p>Demo Notice: This storefront is a feature demonstration with no live payment channel. Replace these terms before launch.</p></blockquote>',
            ],
            'es' => [
                'title' => 'Términos de uso',
                'excerpt' => 'Condiciones sobre cuentas, precios, pedidos y propiedad intelectual.',
                'body' => '<p><strong>Última actualización:</strong> 29 de diciembre de 2026</p>'
                    .'<p>Al utilizar este sitio o realizar un pedido acepta estos términos. Mantenga seguras sus credenciales y proporcione datos veraces. Nos reservamos el derecho de cancelar pedidos afectados por errores evidentes de precio.</p>'
                    .'<p>Todos los contenidos del sitio están protegidos por derechos de propiedad intelectual.</p>'
                    .'<blockquote><p>Aviso de demostración: sustituya este texto antes de pasar a producción.</p></blockquote>',
            ],
            'fr' => [
                'title' => 'Conditions d’utilisation',
                'excerpt' => 'Règles relatives aux comptes, aux prix, aux commandes et à la propriété intellectuelle.',
                'body' => '<p><strong>Dernière mise à jour :</strong> 29 décembre 2026</p>'
                    .'<p>En utilisant ce site ou en passant commande, vous acceptez les présentes conditions. Protégez vos identifiants et fournissez des coordonnées exactes. En cas d’erreur manifeste de prix, nous nous réservons le droit d’annuler la commande concernée.</p>'
                    .'<p>Les contenus du site sont protégés par le droit de la propriété intellectuelle.</p>'
                    .'<blockquote><p>Modèle de démonstration à remplacer avant la mise en production.</p></blockquote>',
            ],
            'de' => [
                'title' => 'Nutzungsbedingungen',
                'excerpt' => 'Hinweise zu Benutzerkonten, Preisen, Bestellungen und Urheberrecht.',
                'body' => '<p><strong>Stand:</strong> 29. Dezember 2026</p>'
                    .'<p>Mit der Nutzung dieser Website oder einer Bestellung akzeptieren Sie diese Bedingungen. Bitte schützen Sie Ihre Zugangsdaten und geben Sie korrekte Kontaktdaten an. Bei offensichtlichen Preisfehlern behalten wir uns vor, betroffene Bestellungen zu stornieren.</p>'
                    .'<p>Alle Inhalte unterliegen dem Urheberrecht.</p>'
                    .'<blockquote><p>Demo-Hinweis: Vor dem Produktivbetrieb durch Ihre endgültigen AGB ersetzen.</p></blockquote>',
            ],
            'ja' => [
                'title' => '利用規約',
                'excerpt' => 'アカウント、価格、注文、知的財産権に関するご利用条件です。',
                'body' => '<p><strong>最終更新日：</strong>2026年12月29日</p>'
                    .'<p>当サイトをご利用またはご注文いただくことで、本規約に同意したものとみなされます。アカウント情報は適切に管理し、正確な配送先情報をご入力ください。明らかな価格誤表示があった場合は注文を取り消すことがあります。</p>'
                    .'<p>掲載内容の無断転載・商用利用を禁じます。</p>'
                    .'<blockquote><p>デモ注記：本番公開前に正式な利用規約へ差し替えてください。</p></blockquote>',
            ],
        ];
    }
}
