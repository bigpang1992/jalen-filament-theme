<?php

declare(strict_types=1);

namespace App\Support;

/**
 * 商城 / 论坛商城基础文章与帮助中心文案真源（7 语）。
 * 仅使用标准富文本语义 HTML（h2/h3/p/ul/ol/li/strong/blockquote/table/hr），兼容后台 RichEditor。
 */
final class ShopArticleCopy
{
    /**
     * @return array<string, array<string, array{title: string, excerpt: string, body: string}>>
     */
    public static function all(): array
    {
        return [
            'open-notice' => self::openNotice(),
            'free-ship' => self::freeShip(),
            'how-to-buy' => self::howToBuy(),
            'after-sale' => self::afterSale(),
            ...ShopPolicyCopy::all(),
        ];
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: string, 4: string}>
     */
    public static function seedRows(): array
    {
        $all = self::all();
        $meta = [
            ['news', 'open-notice'],
            ['news', 'free-ship'],
            ['help', 'how-to-buy'],
            ['help', 'after-sale'],
            ['page', 'about'],
            ['page', 'shipping'],
            ['page', 'privacy'],
            ['page', 'terms'],
        ];

        $rows = [];
        foreach ($meta as [$kind, $slug]) {
            $zh = $all[$slug]['zh_CN'];
            $rows[] = [$kind, $slug, $zh['title'], $zh['excerpt'], $zh['body']];
        }

        return $rows;
    }

    /**
     * @return array<string, array{title: string, excerpt: string, body: string}>
     */
    private static function openNotice(): array
    {
        return [
            'zh_CN' => [
                'title' => 'Jalen优选开业说明',
                'excerpt' => '演示商城已开放分类浏览、多规格加购、优惠券与会员结算全流程。',
                'body' => '<p>欢迎来到 <strong>Jalen优选</strong>。本站为系统功能演示商城，已完整开放商品浏览、分类筛选、多规格选择、购物车、优惠券、积分抵扣、自提与快递结算等核心购物流程。</p>'
                    .'<h2>您可以体验的功能</h2>'
                    .'<ul>'
                    .'<li><strong>选品与筛选：</strong>支持按分类、属性、品牌、热度与上新时间浏览商品。</li>'
                    .'<li><strong>会员权益：</strong>登录后可使用收货地址簿、优惠券、积分、钱包余额及订单跟踪。</li>'
                    .'<li><strong>营销与活动：</strong>支持秒杀、拼团、领券中心与新会员注册礼。</li>'
                    .'</ul>'
                    .'<blockquote><p>提示：本站所有商品、价格、品牌与联系方式均为虚构演示数据，不接入真实支付渠道。正式运营前请在后台替换为您的实际资料。</p></blockquote>',
            ],
            'zh_TW' => [
                'title' => 'Jalen優選開業說明',
                'excerpt' => '演示商城已開放分類瀏覽、多規格加購、優惠券與會員結算全流程。',
                'body' => '<p>歡迎來到 <strong>Jalen優選</strong>。本站為系統功能演示商城，已完整開放商品瀏覽、分類篩選、多規格選擇、購物車、優惠券、積分折抵、自提與快遞結算等核心購物流程。</p>'
                    .'<h2>您可以體驗的功能</h2>'
                    .'<ul>'
                    .'<li><strong>選品與篩選：</strong>支援按分類、屬性、品牌、熱度與上新時間瀏覽商品。</li>'
                    .'<li><strong>會員權益：</strong>登入後可使用收貨地址簿、優惠券、積分、錢包餘額及訂單追蹤。</li>'
                    .'<li><strong>營銷與活動：</strong>支援秒殺、拼團、領券中心與新會員註冊禮。</li>'
                    .'</ul>'
                    .'<blockquote><p>提示：本站所有商品、價格、品牌與聯繫方式均為虛構演示資料，不接入真實支付渠道。正式營運前請在後台替換為您的實際資料。</p></blockquote>',
            ],
            'en' => [
                'title' => 'Welcome to Jalen Select',
                'excerpt' => 'Explore categories, multi-variant products, coupons, and member checkout in our demo store.',
                'body' => '<p>Welcome to <strong>Jalen Select</strong>. This demonstration storefront provides the complete shopping flow, including catalog filtering, SKU selection, shopping cart, coupons, loyalty points, pickup, and express checkout.</p>'
                    .'<h2>What You Can Explore</h2>'
                    .'<ul>'
                    .'<li><strong>Catalog &amp; Filtering:</strong> Browse by category, attribute, brand, popularity, and release date.</li>'
                    .'<li><strong>Member Features:</strong> Sign in to manage saved addresses, coupons, points, wallet balance, and orders.</li>'
                    .'<li><strong>Promotions:</strong> Try flash sales, group buys, the coupon center, and new-member gifts.</li>'
                    .'</ul>'
                    .'<blockquote><p>Note: All products, prices, brands, and contact details are fictional demo data with no live payment gateway connected. Replace them in the admin panel before going live.</p></blockquote>',
            ],
            'es' => [
                'title' => 'Apertura de Jalen Select',
                'excerpt' => 'Explore categorías, variantes, cupones y pago de miembros en la tienda de demostración.',
                'body' => '<p>Bienvenido a <strong>Jalen Select</strong>. Esta tienda de demostración ofrece el flujo completo de compra: catálogo, variantes, carrito, cupones, puntos, recogida y envío exprés.</p>'
                    .'<h2>Funciones disponibles</h2>'
                    .'<ul>'
                    .'<li><strong>Catálogo y filtros:</strong> Explore por categoría, atributo, marca y novedades.</li>'
                    .'<li><strong>Ventajas de socio:</strong> Gestione direcciones, cupones, puntos, saldo y pedidos.</li>'
                    .'<li><strong>Promociones:</strong> Pruebe ofertas flash, compras en grupo y centro de cupones.</li>'
                    .'</ul>'
                    .'<blockquote><p>Nota: Todos los productos, precios y datos de contacto son ficticios. No se procesan pagos reales.</p></blockquote>',
            ],
            'fr' => [
                'title' => 'Ouverture de Jalen Select',
                'excerpt' => 'Découvrez les catégories, variantes, coupons et le paiement membre sur la boutique de démo.',
                'body' => '<p>Bienvenue sur <strong>Jalen Select</strong>. Cette boutique de démonstration couvre tout le parcours d’achat : catalogue, choix de variantes, panier, coupons, points, retrait et livraison express.</p>'
                    .'<h2>Fonctionnalités à tester</h2>'
                    .'<ul>'
                    .'<li><strong>Catalogue et filtres :</strong> Parcourez par catégorie, attribut, marque et nouveautés.</li>'
                    .'<li><strong>Espace membre :</strong> Adresses, coupons, points, solde et suivi de commande.</li>'
                    .'<li><strong>Promotions :</strong> Ventes flash, achats groupés et centre de coupons.</li>'
                    .'</ul>'
                    .'<blockquote><p>Remarque : Tous les produits, prix et coordonnées sont fictifs. Aucun paiement réel n’est effectué.</p></blockquote>',
            ],
            'de' => [
                'title' => 'Eröffnung von Jalen Select',
                'excerpt' => 'Entdecken Sie Kategorien, Varianten, Gutscheine und Mitgliederkasse im Demo-Shop.',
                'body' => '<p>Willkommen bei <strong>Jalen Select</strong>. Dieser Demo-Shop bildet den gesamten Bestellprozess ab: Kategorien, Variantenauswahl, Warenkorb, Gutscheine, Punkte, Abholung und Versand.</p>'
                    .'<h2>Was Sie testen können</h2>'
                    .'<ul>'
                    .'<li><strong>Katalog &amp; Filter:</strong> Nach Kategorie, Attribut, Marke und Neuheiten filtern.</li>'
                    .'<li><strong>Mitgliederbereich:</strong> Adressbuch, Gutscheine, Punkte, Guthaben und Bestellungen.</li>'
                    .'<li><strong>Aktionen:</strong> Blitzangebote, Gruppenkäufe und Gutschein-Center.</li>'
                    .'</ul>'
                    .'<blockquote><p>Hinweis: Alle Produkte, Preise und Kontaktdaten sind fiktive Demo-Angaben ohne echte Zahlungsanbindung.</p></blockquote>',
            ],
            'ja' => [
                'title' => 'Jalenセレクト開店案内',
                'excerpt' => '分類検索、仕様選択、クーポン、会員決済をデモショップで体験できます。',
                'body' => '<p><strong>Jalenセレクト</strong>へようこそ。本サイトは商品閲覧、仕様選択、カート、クーポン、ポイント、店舗受取、宅配決済まで一通り確認できるデモショップです。</p>'
                    .'<h2>お試しいただける機能</h2>'
                    .'<ul>'
                    .'<li><strong>商品検索・絞り込み：</strong>分類、属性、ブランド、人気順・新着順で探せます。</li>'
                    .'<li><strong>会員機能：</strong>住所録、クーポン、ポイント、残高、注文履歴を管理できます。</li>'
                    .'<li><strong>キャンペーン：</strong>タイムセール、共同購入、クーポンセンターに対応しています。</li>'
                    .'</ul>'
                    .'<blockquote><p>注記：掲載の商品・価格・連絡先は架空のデモデータであり、実際の決済は行われません。</p></blockquote>',
            ],
        ];
    }

    /**
     * @return array<string, array{title: string, excerpt: string, body: string}>
     */
    private static function freeShip(): array
    {
        return [
            'zh_CN' => [
                'title' => '满 99 元包邮规则',
                'excerpt' => '默认运费模板单笔满 99 元免运费，不足时统一收取基础运费 8 元。',
                'body' => '<p>为了让购物体验更透明，本站采用统一的阶梯运费策略，结算页面会实时显示是否已达包邮门槛。</p>'
                    .'<h2>默认运费标准</h2>'
                    .'<table><thead><tr><th>订单实付金额</th><th>运费标准</th><th>说明</th></tr></thead><tbody>'
                    .'<tr><td>满 99 元</td><td><strong>免运费</strong></td><td>系统自动减免基础运费</td></tr>'
                    .'<tr><td>未满 99 元</td><td>8 元 / 单</td><td>可与其他在售商品合并下单</td></tr>'
                    .'<tr><td>到店自提</td><td><strong>免运费</strong></td><td>下单时选择可用自提点即可</td></tr>'
                    .'</tbody></table>'
                    .'<p>运费与包邮门槛以后台最新生效的运费模板为准，最终金额以结算页展示为准。</p>',
            ],
            'zh_TW' => [
                'title' => '滿 99 元包郵規則',
                'excerpt' => '預設運費模板單筆滿 99 元免運費，不足時統一收取基礎運費 8 元。',
                'body' => '<p>為了讓購物體驗更透明，本站採用統一的運費策略，結算頁面會即時顯示是否已達包郵門檻。</p>'
                    .'<h2>預設運費標準</h2>'
                    .'<table><thead><tr><th>訂單實付金額</th><th>運費標準</th><th>說明</th></tr></thead><tbody>'
                    .'<tr><td>滿 99 元</td><td><strong>免運費</strong></td><td>系統自動減免基礎運費</td></tr>'
                    .'<tr><td>未滿 99 元</td><td>8 元 / 單</td><td>可與其他在售商品合併下單</td></tr>'
                    .'<tr><td>到店自提</td><td><strong>免運費</strong></td><td>下單時選擇可用自提點即可</td></tr>'
                    .'</tbody></table>'
                    .'<p>運費與包郵門檻以後台最新生效的運費模板為準，最終金額以結算頁展示為準。</p>',
            ],
            'en' => [
                'title' => 'Free Shipping Over ¥99',
                'excerpt' => 'Orders reaching ¥99 ship free under the default freight template; otherwise a flat ¥8 applies.',
                'body' => '<p>To keep pricing transparent, our default shipping rule automatically calculates eligibility at checkout.</p>'
                    .'<h2>Standard Shipping Rates</h2>'
                    .'<table><thead><tr><th>Order Subtotal</th><th>Shipping Fee</th><th>Notes</th></tr></thead><tbody>'
                    .'<tr><td>¥99 or more</td><td><strong>Free</strong></td><td>Discount applied automatically</td></tr>'
                    .'<tr><td>Under ¥99</td><td>¥8 / order</td><td>Combine items in one order to qualify</td></tr>'
                    .'<tr><td>Store pickup</td><td><strong>Free</strong></td><td>Choose an available pickup point at checkout</td></tr>'
                    .'</tbody></table>'
                    .'<p>Shipping fees always follow the active freight template configured in the admin panel.</p>',
            ],
            'es' => [
                'title' => 'Envío gratis desde ¥99',
                'excerpt' => 'Los pedidos de ¥99 o más disfrutan de envío gratis; por debajo se aplica una tarifa fija de ¥8.',
                'body' => '<p>Nuestra regla de envío calcula automáticamente si su pedido alcanza el umbral en la página de pago.</p>'
                    .'<h2>Tarifas estándar</h2>'
                    .'<table><thead><tr><th>Importe del pedido</th><th>Envío</th><th>Notas</th></tr></thead><tbody>'
                    .'<tr><td>¥99 o más</td><td><strong>Gratis</strong></td><td>Aplicado automáticamente</td></tr>'
                    .'<tr><td>Menos de ¥99</td><td>¥8 / pedido</td><td>Combine productos para alcanzar el umbral</td></tr>'
                    .'<tr><td>Recogida en tienda</td><td><strong>Gratis</strong></td><td>Seleccione un punto disponible al pagar</td></tr>'
                    .'</tbody></table>'
                    .'<p>Las tarifas finales siguen la plantilla de flete activa en el panel de administración.</p>',
            ],
            'fr' => [
                'title' => 'Livraison offerte dès ¥99',
                'excerpt' => 'Livraison gratuite à partir de ¥99 ; en dessous, un forfait de ¥8 s’applique.',
                'body' => '<p>Notre règle de port calcule automatiquement l’éligibilité dès la page de commande.</p>'
                    .'<h2>Tarifs standard</h2>'
                    .'<table><thead><tr><th>Montant de la commande</th><th>Frais de port</th><th>Remarque</th></tr></thead><tbody>'
                    .'<tr><td>¥99 et plus</td><td><strong>Offert</strong></td><td>Remise appliquée automatiquement</td></tr>'
                    .'<tr><td>Moins de ¥99</td><td>¥8 / commande</td><td>Regroupez vos articles pour en bénéficier</td></tr>'
                    .'<tr><td>Retrait en boutique</td><td><strong>Offert</strong></td><td>Sélectionnez un point de retrait disponible</td></tr>'
                    .'</tbody></table>'
                    .'<p>Les frais définitifs suivent le modèle de transport actif dans l’administration.</p>',
            ],
            'de' => [
                'title' => 'Versandfrei ab ¥99',
                'excerpt' => 'Ab ¥99 Bestellwert liefern wir versandfrei; darunter gilt eine Pauschale von ¥8.',
                'body' => '<p>Unsere Versandregel prüft die Schwelle automatisch direkt an der Kasse.</p>'
                    .'<h2>Standardtarife</h2>'
                    .'<table><thead><tr><th>Bestellwert</th><th>Versandkosten</th><th>Hinweis</th></tr></thead><tbody>'
                    .'<tr><td>Ab ¥99</td><td><strong>Kostenlos</strong></td><td>Automatisch abgezogen</td></tr>'
                    .'<tr><td>Unter ¥99</td><td>¥8 / Bestellung</td><td>Artikel kombinieren, um Schwelle zu erreichen</td></tr>'
                    .'<tr><td>Abholung im Laden</td><td><strong>Kostenlos</strong></td><td>Verfügbaren Abholpunkt wählen</td></tr>'
                    .'</tbody></table>'
                    .'<p>Maßgeblich ist stets die aktive Versandvorlage im Admin-Bereich.</p>',
            ],
            'ja' => [
                'title' => '99元以上で送料無料',
                'excerpt' => '既定の送料ルールでは99元以上で送料無料、未満の場合は一律8元です。',
                'body' => '<p>送料を分かりやすく保つため、決済画面で送料無料の適用可否を自動判定します。</p>'
                    .'<h2>標準送料</h2>'
                    .'<table><thead><tr><th>注文金額</th><th>送料</th><th>備考</th></tr></thead><tbody>'
                    .'<tr><td>99元以上</td><td><strong>無料</strong></td><td>自動で適用されます</td></tr>'
                    .'<tr><td>99元未満</td><td>8元 / 件</td><td>まとめ買いで対象になります</td></tr>'
                    .'<tr><td>店舗受取</td><td><strong>無料</strong></td><td>決済時に受取場所を選択してください</td></tr>'
                    .'</tbody></table>'
                    .'<p>実際の送料は管理画面の最新設定に従います。</p>',
            ],
        ];
    }

    /**
     * @return array<string, array{title: string, excerpt: string, body: string}>
     */
    private static function howToBuy(): array
    {
        return [
            'zh_CN' => [
                'title' => '如何下单',
                'excerpt' => '从挑选规格、使用优惠到提交订单与跟踪物流，五步完成购物。',
                'body' => '<p>在 <strong>Jalen优选</strong> 下单非常便捷，建议先登录会员账号，以便自动保存收货地址并享受优惠券与积分权益。</p>'
                    .'<h2>下单流程</h2>'
                    .'<ol>'
                    .'<li><strong>浏览与选品：</strong>通过顶部搜索、分类筛选或活动专区找到目标商品，进入详情页查看参数与评价。</li>'
                    .'<li><strong>选择规格：</strong>若商品包含多种颜色、尺寸或色温，请先选定具体规格，再点击「加入购物车」或「立即购买」。</li>'
                    .'<li><strong>核对购物车：</strong>调整数量、勾选本次要结算的商品，确认价格与预计包邮状态。</li>'
                    .'<li><strong>填写配送与优惠：</strong>选择快递发货或到店自提，填选收货地址，并按需叠加优惠券、积分或钱包余额。</li>'
                    .'<li><strong>提交并支付：</strong>核对应付金额无误后提交订单，选择支持的支付方式完成下单。</li></ol>'
                    .'<h2>常见问题</h2><ul>'
                    .'<li><strong>修改地址：</strong>订单发货前可联系客服协助确认；若已发出则按物流拦截规则处理。</li>'
                    .'<li><strong>取消订单：</strong>未支付或尚未发货的订单，可在「我的订单」中申请取消。</li>'
                    .'<li><strong>优惠叠加：</strong>同一订单通常仅限使用一张优惠券，具体门槛以券面说明为准。</li>'
                    .'</ul>'
                    .'<blockquote><p>需要协助？请通过页面右下角智能客服或联系邮箱 <strong>shop@example.com</strong> 与我们联系。</p></blockquote>',
            ],
            'zh_TW' => [
                'title' => '如何下單',
                'excerpt' => '從挑選規格、使用優惠到提交訂單與追蹤物流，五步完成購物。',
                'body' => '<p>在 <strong>Jalen優選</strong> 下單非常便捷，建議先登入會員帳號，以便自動保存收貨地址並享受優惠券與積分權益。</p>'
                    .'<h2>下單流程</h2>'
                    .'<ol>'
                    .'<li><strong>瀏覽與選品：</strong>通過頂部搜尋、分類篩選或活動專區找到目標商品，進入詳情頁查看參數與評價。</li>'
                    .'<li><strong>選擇規格：</strong>若商品包含多種顏色、尺寸或色溫，請先選定具體規格，再點擊「加入購物車」或「立即購買」。</li>'
                    .'<li><strong>核對購物車：</strong>調整數量、勾選本次要結算的商品，確認價格與預計包郵狀態。</li>'
                    .'<li><strong>填寫配送與優惠：</strong>選擇快遞發貨或到店自提，填選收貨地址，並按需疊加優惠券、積分或錢包餘額。</li>'
                    .'<li><strong>提交並支付：</strong>核對應付金額無誤後提交訂單，選擇支援的支付方式完成下單。</li>'
                    .'</ol>'
                    .'<h2>常見問題</h2>'
                    .'<ul>'
                    .'<li><strong>修改地址：</strong>訂單發貨前可聯繫客服協助確認；若已發出則按物流規則處理。</li>'
                    .'<li><strong>取消訂單：</strong>未支付或尚未發貨的訂單，可在「我的訂單」中申請取消。</li>'
                    .'<li><strong>優惠疊加：</strong>同一訂單通常僅限使用一張優惠券，具體門檻以券面說明為準。</li>'
                    .'</ul>'
                    .'<blockquote><p>需要協助？請通過頁面右下角智能客服或聯繫郵箱 <strong>shop@example.com</strong> 與我們聯繫。</p></blockquote>',
            ],
            'en' => [
                'title' => 'How to Order',
                'excerpt' => 'Place an order in five simple steps, from picking variants to applying rewards and tracking delivery.',
                'body' => '<p>Ordering on <strong>Jalen Select</strong> takes just a few minutes. Signing in first lets you reuse saved addresses and apply coupons, points, or wallet balance.</p>'
                    .'<h2>Five-Step Checkout</h2>'
                    .'<ol>'
                    .'<li><strong>Browse &amp; Compare:</strong> Use search, category filters, or promotions to open a product page and review specifications.</li>'
                    .'<li><strong>Select a Variant:</strong> Choose the color, size, or option you need, then add to cart or proceed directly to checkout.</li>'
                    .'<li><strong>Review Your Cart:</strong> Adjust quantities, pick the items to purchase, and check free-shipping eligibility.</li>'
                    .'<li><strong>Delivery &amp; Rewards:</strong> Select express delivery or store pickup, confirm your address, and apply eligible coupons, points, or wallet balance.</li>'
                    .'<li><strong>Confirm &amp; Pay:</strong> Verify the final total, submit your order, and complete payment using an available method.</li>'
                    .'</ol>'
                    .'<h2>Helpful Reminders</h2>'
                    .'<ul>'
                    .'<li><strong>Address Changes:</strong> Contact support before shipment; changes cannot be guaranteed once dispatched.</li>'
                    .'<li><strong>Order Cancellation:</strong> Unpaid or unshipped orders can be canceled directly from your order history.</li>'
                    .'<li><strong>Coupon Rules:</strong> Generally one coupon applies per order, subject to minimum spend and validity dates.</li>'
                    .'</ul>'
                    .'<blockquote><p>Need help? Open the chat widget or write to <strong>shop@example.com</strong>.</p></blockquote>',
            ],
            'es' => [
                'title' => 'Cómo realizar un pedido',
                'excerpt' => 'Complete su compra en cinco pasos: elija variantes, aplique descuentos y haga seguimiento.',
                'body' => '<p>Comprar en <strong>Jalen Select</strong> es sencillo. Le recomendamos iniciar sesión para utilizar direcciones guardadas, cupones, puntos y saldo.</p>'
                    .'<h2>Pasos para comprar</h2>'
                    .'<ol>'
                    .'<li><strong>Buscar productos:</strong> Use el buscador o los filtros por categoría para consultar los detalles.</li>'
                    .'<li><strong>Elegir variante:</strong> Seleccione color o opción y añada el artículo al carrito.</li>'
                    .'<li><strong>Revisar el carrito:</strong> Ajuste cantidades y verifique el umbral de envío gratis.</li>'
                    .'<li><strong>Envío y descuentos:</strong> Elija envío exprés o recogida, confirme la dirección y aplique cupones o puntos.</li>'
                    .'<li><strong>Confirmar pedido:</strong> Revise el importe total y finalice con el método disponible.</li>'
                    .'</ol>'
                    .'<blockquote><p>¿Necesita ayuda? Escriba a <strong>shop@example.com</strong> o use el asistente en línea.</p></blockquote>',
            ],
            'fr' => [
                'title' => 'Comment commander',
                'excerpt' => 'Passez commande en cinq étapes : choix de variante, avantages membre et suivi de livraison.',
                'body' => '<p>Commander sur <strong>Jalen Select</strong> est rapide. Connectez-vous pour retrouver vos adresses, coupons, points et solde.</p>'
                    .'<h2>Étapes de commande</h2>'
                    .'<ol>'
                    .'<li><strong>Parcourir :</strong> Utilisez la recherche ou les filtres de catégorie pour consulter les fiches produit.</li>'
                    .'<li><strong>Choisir une option :</strong> Sélectionnez la variante souhaitée puis ajoutez au panier.</li>'
                    .'<li><strong>Vérifier le panier :</strong> Ajustez les quantités et contrôlez le seuil de livraison offerte.</li>'
                    .'<li><strong>Livraison et remises :</strong> Choisissez express ou retrait, validez l’adresse et appliquez vos coupons ou points.</li>'
                    .'<li><strong>Valider :</strong> Vérifiez le total et terminez la commande.</li>'
                    .'</ol>'
                    .'<blockquote><p>Besoin d’aide ? Contactez <strong>shop@example.com</strong> ou utilisez l’assistant en ligne.</p></blockquote>',
            ],
            'de' => [
                'title' => 'So bestellen Sie',
                'excerpt' => 'In fünf Schritten zur Bestellung: Variante wählen, Vorteile nutzen und Lieferung verfolgen.',
                'body' => '<p>Bei <strong>Jalen Select</strong> bestellen Sie schnell und übersichtlich. Nach dem Login stehen Adressbuch, Gutscheine, Punkte und Guthaben bereit.</p>'
                    .'<h2>Bestellschritte</h2>'
                    .'<ol>'
                    .'<li><strong>Artikel finden:</strong> Suche oder Kategoriefilter nutzen und Produktdetails prüfen.</li>'
                    .'<li><strong>Variante wählen:</strong> Farbe oder Ausführung festlegen und in den Warenkorb legen.</li>'
                    .'<li><strong>Warenkorb prüfen:</strong> Mengen anpassen und Versandfreigrenze kontrollieren.</li>'
                    .'<li><strong>Lieferung &amp; Rabatte:</strong> Versand oder Abholung wählen, Adresse bestätigen, Gutscheine/Punkte anwenden.</li>'
                    .'<li><strong>Absenden:</strong> Gesamtbetrag prüfen und Bestellung abschließen.</li>'
                    .'</ol>'
                    .'<blockquote><p>Hilfe nötig? Schreiben Sie an <strong>shop@example.com</strong> oder nutzen Sie den Chat-Assistenten.</p></blockquote>',
            ],
            'ja' => [
                'title' => '注文方法',
                'excerpt' => '仕様選択からクーポン適用、注文確定・配送確認まで5ステップで完了します。',
                'body' => '<p><strong>Jalenセレクト</strong>では簡単に注文できます。先にログインすると住所録、クーポン、ポイント、残高をご利用いただけます。</p>'
                    .'<h2>ご注文の流れ</h2>'
                    .'<ol>'
                    .'<li><strong>商品を探す：</strong>検索や分類フィルターで商品を見つけ、詳細や仕様を確認します。</li>'
                    .'<li><strong>仕様を選ぶ：</strong>色やタイプを選択し、カートに追加またはそのまま購入へ進みます。</li>'
                    .'<li><strong>カートを確認：</strong>数量を調整し、送料無料条件を確認します。</li>'
                    .'<li><strong>配送と割引：</strong>宅配または店舗受取、住所、クーポン・ポイントを指定します。</li>'
                    .'<li><strong>注文を確定：</strong>合計金額をご確認のうえ、お支払いを完了します。</li>'
                    .'</ol>'
                    .'<blockquote><p>ご不明点はチャットまたは <strong>shop@example.com</strong> までお問い合わせください。</p></blockquote>',
            ],
        ];
    }

    /**
     * @return array<string, array{title: string, excerpt: string, body: string}>
     */
    private static function afterSale(): array
    {
        return [
            'zh_CN' => [
                'title' => '售后与退换货指南',
                'excerpt' => '了解仅退款、退货退款的申请条件、办理步骤与时效说明。',
                'body' => '<p>我们重视您的每一次购物体验。如收到的商品存在破损、发错规格、与描述不符等情况，您可在订单发货后通过「我的订单 → 申请售后」发起处理。</p>'
                    .'<h2>售后类型</h2>'
                    .'<table><thead><tr><th>类型</th><th>适用场景</th><th>办理要点</th></tr></thead><tbody>'
                    .'<tr><td><strong>仅退款</strong></td><td>未收到货、确认丢失或经双方协商无需寄回</td><td>填写原因并上传必要凭证，等待审核</td></tr>'
                    .'<tr><td><strong>退货退款</strong></td><td>商品完好可退回、破损或发错货需退换</td><td>审核通过后寄回商品并填写运单号</td></tr>'
                    .'</tbody></table>'
                    .'<h2>办理步骤</h2>'
                    .'<ol>'
                    .'<li>进入「会员中心 → 我的订单」，找到对应订单并点击「申请售后」。</li>'
                    .'<li>选择售后类型、退款原因，填写问题说明（如有破损建议附清晰照片）。</li>'
                    .'<li>如为退货退款，审核通过后请妥善包装商品，并在售后详情中填写真实寄回运单号。</li>'
                    .'<li>商家确认收货并核验无误后，按原支付路径完成退款并恢复对应库存。</li>'
                    .'</ol>'
                    .'<h2>温馨提示</h2>'
                    .'<ul>'
                    .'<li>请保持商品主体、配件、赠品与包装完整，避免影响二次核验。</li>'
                    .'<li>因商品质量问题或发错货产生的退回运费由商家承担；个人原因退换以售后沟通为准。</li>'
                    .'<li>数字内容、兑换码类商品发放后如无系统故障，通常不支持退货。</li>'
                    .'</ul>',
            ],
            'zh_TW' => [
                'title' => '售後與退換貨指南',
                'excerpt' => '了解僅退款、退貨退款的申請條件、辦理步驟與時效說明。',
                'body' => '<p>我們重視您的每一次購物體驗。如收到的商品存在破損、發錯規格、與描述不符等情況，您可在訂單發貨後通過「我的訂單 → 申請售後」發起處理。</p>'
                    .'<h2>售後類型</h2>'
                    .'<table><thead><tr><th>類型</th><th>適用場景</th><th>辦理要點</th></tr></thead><tbody>'
                    .'<tr><td><strong>僅退款</strong></td><td>未收到貨、確認遺失或經協商無需寄回</td><td>填寫原因並上傳必要憑證，等待審核</td></tr>'
                    .'<tr><td><strong>退貨退款</strong></td><td>商品完好可退回、破損或發錯貨需退換</td><td>審核通過後寄回商品並填寫運單號</td></tr>'
                    .'</tbody></table>'
                    .'<h2>辦理步驟</h2>'
                    .'<ol>'
                    .'<li>進入「會員中心 → 我的訂單」，找到對應訂單並點擊「申請售後」。</li>'
                    .'<li>選擇售後類型、退款原因，填寫問題說明。</li>'
                    .'<li>如為退貨退款，審核通過後請妥善包裝商品並填寫寄回運單號。</li>'
                    .'<li>商家確認收貨並核驗無誤後，按原支付路徑完成退款並恢復庫存。</li>'
                    .'</ol>'
                    .'<h2>溫馨提示</h2>'
                    .'<ul>'
                    .'<li>請保持商品主體、配件、贈品與包裝完整。</li>'
                    .'<li>品質問題或發錯貨導致的退回運費由商家承擔。</li>'
                    .'<li>數位內容、兌換碼類商品發放後如無系統故障，通常不支援退貨。</li>'
                    .'</ul>',
            ],
            'en' => [
                'title' => 'Returns & After-Sales Guide',
                'excerpt' => 'How to request a refund or return, required steps, and eligibility rules.',
                'body' => '<p>If an item arrives damaged, incorrect, or different from its description, you can submit an after-sales request from <strong>My Orders</strong> after dispatch.</p>'
                    .'<h2>Request Types</h2>'
                    .'<table><thead><tr><th>Type</th><th>When to Use</th><th>Key Requirement</th></tr></thead><tbody>'
                    .'<tr><td><strong>Refund only</strong></td><td>Missing parcel or agreed no-return resolution</td><td>Provide reason and supporting details</td></tr>'
                    .'<tr><td><strong>Return &amp; refund</strong></td><td>Item must be sent back for inspection</td><td>Submit a valid return tracking number</td></tr>'
                    .'</tbody></table>'
                    .'<h2>Step-by-Step Process</h2>'
                    .'<ol>'
                    .'<li>Open <strong>Account → My Orders</strong> and select <strong>Request After-Sales</strong>.</li>'
                    .'<li>Choose the request type, reason, and describe the issue clearly.</li>'
                    .'<li>For returns, pack the item securely once approved and enter the return tracking number.</li>'
                    .'<li>After receipt and inspection, we process the refund to the original payment method and restore stock.</li>'
                    .'</ol>'
                    .'<h2>Important Notes</h2>'
                    .'<ul>'
                    .'<li>Please keep items, accessories, and original packaging intact.</li>'
                    .'<li>Return shipping for defective or wrong items is covered by the store.</li>'
                    .'<li>Digital items and redemption codes are generally non-refundable once delivered.</li>'
                    .'</ul>',
            ],
            'es' => [
                'title' => 'Devoluciones y posventa',
                'excerpt' => 'Requisitos y pasos para solicitar reembolso o devolución.',
                'body' => '<p>Si su pedido llega dañado o no coincide con lo solicitado, puede abrir una solicitud desde <strong>Mis pedidos</strong> tras el envío.</p>'
                    .'<h2>Opciones</h2>'
                    .'<ul>'
                    .'<li><strong>Solo reembolso:</strong> Para paquetes no recibidos o acuerdos sin devolución física.</li>'
                    .'<li><strong>Devolución y reembolso:</strong> Requiere enviar el artículo e indicar el número de seguimiento.</li>'
                    .'</ul>'
                    .'<p>Tras confirmar la recepción y el estado del producto, procesamos el reembolso por el mismo medio de pago. Los artículos digitales ya entregados suelen no admitir devolución.</p>',
            ],
            'fr' => [
                'title' => 'Retours et service après-vente',
                'excerpt' => 'Conditions et étapes pour demander un remboursement ou un retour.',
                'body' => '<p>En cas d’article endommagé ou non conforme, vous pouvez créer une demande depuis <strong>Mes commandes</strong> après expédition.</p>'
                    .'<h2>Types de demande</h2>'
                    .'<ul>'
                    .'<li><strong>Remboursement seul :</strong> Colis non reçu ou accord sans renvoi.</li>'
                    .'<li><strong>Retour et remboursement :</strong> Après validation, renvoyez le produit et saisissez le numéro de suivi.</li>'
                    .'</ul>'
                    .'<p>Le remboursement est effectué après réception et vérification. Les contenus numériques déjà livrés ne sont généralement pas remboursables.</p>',
            ],
            'de' => [
                'title' => 'Rücksendung & After-Sales',
                'excerpt' => 'Bedingungen und Ablauf für Erstattungen und Rücksendungen.',
                'body' => '<p>Bei beschädigten oder falschen Artikeln können Sie nach dem Versand über <strong>Meine Bestellungen</strong> eine Anfrage stellen.</p>'
                    .'<h2>Antragsarten</h2>'
                    .'<ul>'
                    .'<li><strong>Nur Erstattung:</strong> Bei Verlust oder ohne Rücksendung vereinbart.</li>'
                    .'<li><strong>Rücksendung &amp; Erstattung:</strong> Nach Freigabe Artikel gut verpackt zurücksenden und Sendungsnummer angeben.</li>'
                    .'</ul>'
                    .'<p>Nach Eingang und Prüfung erstatten wir auf dem ursprünglichen Zahlungsweg. Digitale Produkte sind nach Zustellung in der Regel vom Umtausch ausgeschlossen.</p>',
            ],
            'ja' => [
                'title' => '返品・アフターサービス案内',
                'excerpt' => '返金・返品の申請条件と手続きの流れをご案内します。',
                'body' => '<p>破損や誤配送、説明との相違があった場合は、発送後に<strong>注文履歴</strong>からアフターサービスを申請できます。</p>'
                    .'<h2>申請種別</h2>'
                    .'<ul>'
                    .'<li><strong>返金のみ：</strong>未着や返送不要と合意した場合。</li>'
                    .'<li><strong>返品・返金：</strong>承認後に商品を返送し、追跡番号をご入力ください。</li>'
                    .'</ul>'
                    .'<p>受領・検品完了後に元のお支払い方法へ返金します。配信済みのデジタル商品・引き換えコードは原則返品対象外です。</p>',
            ],
        ];
    }
}
