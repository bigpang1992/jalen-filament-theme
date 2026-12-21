<?php

namespace App\Support\Templates;

/**
 * 电商形态模板：PC 商城首页、分类、详情与购物流程。
 */
final class ShopTemplates
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            [
                'slug' => 'shop-mall',
                'kinds' => ['shop'],
                'industry' => '综合商城',
                'style' => 'PC 商城',
                'title' => '综合商城 · PC 版式',
                'summary' => '顶栏搜索与购物车、左侧分类、热销与新品楼层，适合日常百货演示。',
                'tags' => ['商城', '购物车', '订单'],
                'layout' => 'shop',
                'tone' => 'mall',
                'preview' => [
                    'brand' => 'Jalen优选',
                    'visual' => 'mall',
                    'nav' => ['首页', '全部商品', '热销榜单', '新品推荐', '购物车'],
                    'headline' => '日常好物，明码标价',
                    'lead' => '分类清楚、详情可看规格、结算可选货到付款。',
                    'cta' => '去逛逛',
                    'section_title' => '热销榜单',
                    'section_lead' => '演示商品可在后台改价格与库存。',
                    'blocks' => [
                        ['title' => '居家日用', 'text' => '毛巾、收纳与台灯。'],
                        ['title' => '服饰鞋包', 'text' => '托特包与围巾。'],
                        ['title' => '数码配件', 'text' => '充电线与支架。'],
                    ],
                    'products' => [
                        ['title' => '纯棉毛巾三件套', 'price' => '¥39.90'],
                        ['title' => '护眼台灯', 'price' => '¥89.00'],
                        ['title' => '乌龙茶罐装', 'price' => '¥68.00'],
                    ],
                ],
                'locales' => self::mallLocales(),
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function mallLocales(): array
    {
        return [
            'zh_TW' => self::localeRow(
                '綜合商城', 'PC 商城', '綜合商城 · PC 版式',
                '頂欄搜尋與購物車、左側分類、熱銷與新品樓層，適合日常百貨演示。',
                ['商城', '購物車', '訂單'],
                'Jalen優選', ['首頁', '全部商品', '熱銷榜單', '新品推薦', '購物車'],
                '日常好物，明碼標價', '分類清楚、詳情可看規格、結算可選貨到付款。', '去逛逛',
                '熱銷榜單', '演示商品可在後台改價格與庫存。',
                [['居家日用', '毛巾、收納與檯燈。'], ['服飾鞋包', '托特包與圍巾。'], ['數碼配件', '充電線與支架。']],
                [['純棉毛巾三件套', '¥39.90'], ['護眼檯燈', '¥89.00'], ['烏龍茶罐裝', '¥68.00']],
            ),
            'en' => self::localeRow(
                'General store', 'PC mall', 'General store · PC layout',
                'Top search and cart, left-side categories, bestseller and new-arrival floors. Built for everyday retail demos.',
                ['Store', 'Cart', 'Orders'],
                'Jalen Select', ['Home', 'All products', 'Bestsellers', 'New in', 'Cart'],
                'Everyday goods, clear prices', 'Clear categories, specs on the product page, cash on delivery at checkout.', 'Browse',
                'Bestsellers', 'Demo products can change price and stock in the admin.',
                [['Home living', 'Towels, storage and lamps.'], ['Apparel', 'Tote bags and scarves.'], ['Digital', 'Cables and stands.']],
                [['Cotton towel set', '¥39.90'], ['Eye-care lamp', '¥89.00'], ['Canned oolong tea', '¥68.00']],
            ),
            'es' => self::localeRow(
                'Tienda general', 'Tienda PC', 'Tienda general · diseño PC',
                'Buscador y carrito arriba, categorías a la izquierda, más vendidos y novedades.',
                ['Tienda', 'Carrito', 'Pedidos'],
                'Jalen Select', ['Inicio', 'Productos', 'Más vendidos', 'Novedades', 'Carrito'],
                'Artículos diarios, precios claros', 'Categorías claras, fichas con especificaciones y pago contra entrega.', 'Ver tienda',
                'Más vendidos', 'Los productos demo pueden cambiar precio y stock en el admin.',
                [['Hogar', 'Toallas, orden y lámparas.'], ['Moda', 'Bolsos y bufandas.'], ['Digital', 'Cables y soportes.']],
                [['Juego de toallas', '¥39.90'], ['Lámpara de lectura', '¥89.00'], ['Té oolong en lata', '¥68.00']],
            ),
            'fr' => self::localeRow(
                'Boutique générale', 'Boutique PC', 'Boutique générale · mise en page PC',
                'Recherche et panier en haut, catégories à gauche, meilleures ventes et nouveautés.',
                ['Boutique', 'Panier', 'Commandes'],
                'Jalen Select', ['Accueil', 'Produits', 'Meilleures ventes', 'Nouveautés', 'Panier'],
                'Produits du quotidien, prix clairs', 'Catégories claires, fiches avec caractéristiques, paiement à la livraison.', 'Parcourir',
                'Meilleures ventes', 'Les produits démo peuvent changer de prix et de stock dans l’admin.',
                [['Maison', 'Serviettes, rangement et lampes.'], ['Mode', 'Sacs et écharpes.'], ['Numérique', 'Câbles et supports.']],
                [['Lot de serviettes', '¥39.90'], ['Lampe de lecture', '¥89.00'], ['Thé oolong en boîte', '¥68.00']],
            ),
            'de' => self::localeRow(
                'Kaufhaus', 'PC-Shop', 'Kaufhaus · PC-Layout',
                'Suche und Warenkorb oben, Kategorien links, Bestseller und Neuheiten.',
                ['Shop', 'Warenkorb', 'Bestellungen'],
                'Jalen Select', ['Start', 'Alle Produkte', 'Bestseller', 'Neuheiten', 'Warenkorb'],
                'Alltagswaren, klare Preise', 'Klare Kategorien, Datenblatt mit Angaben, Zahlung bei Lieferung.', 'Stöbern',
                'Bestseller', 'Demo-Produkte können Preis und Bestand im Admin ändern.',
                [['Wohnen', 'Handtücher, Ordnung und Lampen.'], ['Mode', 'Taschen und Schals.'], ['Digital', 'Kabel und Halter.']],
                [['Handtuch-Set', '¥39.90'], ['Leselampe', '¥89.00'], ['Oolong-Tee in der Dose', '¥68.00']],
            ),
            'ja' => self::localeRow(
                '総合ショップ', 'PCショップ', '総合ショップ · PCレイアウト',
                '上部の検索とカート、左の分類、売れ筋と新着フロア。日用品デモ向け。',
                ['ショップ', 'カート', '注文'],
                'Jalenセレクト', ['ホーム', 'すべての商品', '売れ筋', '新着', 'カート'],
                '日用品、価格は明示', '分類が分かり、詳細で仕様を確認、代金引換も選べます。', '見てみる',
                '売れ筋', 'デモ商品は管理画面で価格と在庫を変えられます。',
                [['暮らし', 'タオル、収納、照明。'], ['ファッション', 'トートとスカーフ。'], ['デジタル', 'ケーブルとスタンド。']],
                [['綿タオル3点セット', '¥39.90'], ['デスクライト', '¥89.00'], ['烏龍茶缶', '¥68.00']],
            ),
        ];
    }

    /**
     * @param  list<string>  $tags
     * @param  list<string>  $nav
     * @param  list<array{0: string, 1: string}>  $blocks
     * @param  list<array{0: string, 1: string}>  $products
     * @return array<string, mixed>
     */
    private static function localeRow(
        string $industry,
        string $style,
        string $title,
        string $summary,
        array $tags,
        string $brand,
        array $nav,
        string $headline,
        string $lead,
        string $cta,
        string $sectionTitle,
        string $sectionLead,
        array $blocks,
        array $products,
    ): array {
        $previewBlocks = [];
        foreach ($blocks as [$blockTitle, $text]) {
            $previewBlocks[] = ['title' => $blockTitle, 'text' => $text];
        }
        $previewProducts = [];
        foreach ($products as [$productTitle, $price]) {
            $previewProducts[] = ['title' => $productTitle, 'price' => $price];
        }

        return [
            'industry' => $industry,
            'style' => $style,
            'title' => $title,
            'summary' => $summary,
            'tags' => $tags,
            'preview' => [
                'brand' => $brand,
                'nav' => $nav,
                'headline' => $headline,
                'lead' => $lead,
                'cta' => $cta,
                'cta_primary' => $cta,
                'cta_band' => $headline,
                'section_title' => $sectionTitle,
                'section_lead' => $sectionLead,
                'blocks' => $previewBlocks,
                'products' => $previewProducts,
            ],
        ];
    }
}
