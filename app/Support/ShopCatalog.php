<?php

namespace App\Support;

/**
 * 电商演示目录。品牌与商品均为虚构，不复用官网 CMS 产品。
 */
final class ShopCatalog
{
    public const SITE_NAME = '金桥优选';

    public const SITE_NAME_EN = 'Jinqiao Select';

    public const DEMO_ANNOUNCEMENT = '金桥优选演示商城：满 99 元包邮，可领券、用积分，结算可选货到付款或演示支付。';

    public static function displaySiteName(string $stored, string $locale): string
    {
        $known = [self::SITE_NAME, self::SITE_NAME_EN, '金橋優選', ''];
        if ($stored !== '' && ! in_array($stored, $known, true) && $stored !== 'Jalen' && $stored !== '东华金龙') {
            return $stored;
        }

        return match ($locale) {
            'zh_TW', 'ja' => '金橋優選',
            'en', 'es', 'fr', 'de' => self::SITE_NAME_EN,
            default => self::SITE_NAME,
        };
    }

    public static function displayAnnouncement(string $stored, string $locale): string
    {
        $demo = self::DEMO_ANNOUNCEMENT;
        $legacy = '金桥优选演示商城：满 99 元包邮，结算可选货到付款。';
        if ($stored !== '' && $stored !== $demo && $stored !== $legacy) {
            return $stored;
        }

        return match ($locale) {
            'zh_TW' => '金橋優選演示商城：滿 99 元包郵，可領券、用積分，結算可選貨到付款或演示支付。',
            'en' => 'Jinqiao Select demo store: free shipping over ¥99. Coupons, points, cash on delivery or demo payment.',
            'es' => 'Tienda demo Jinqiao Select: envío gratis desde ¥99. Cupones, puntos y pago demo.',
            'fr' => 'Boutique démo Jinqiao Select : livraison offerte dès ¥99. Coupons, points et paiement démo.',
            'de' => 'Demo-Shop Jinqiao Select: Versandfrei ab ¥99. Gutscheine, Punkte und Demo-Zahlung.',
            'ja' => '金橋優選デモショップ：99元以上で送料無料。クーポン、ポイント、デモ決済に対応。',
            default => $demo,
        };
    }

    public static function hasProduct(string $slug): bool
    {
        foreach (self::products() as $product) {
            if ($product['slug'] === $slug) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array{slug: string, name: string, names: array<string, string>}>
     */
    public static function categories(): array
    {
        return [
            self::cat('home-living', '居家日用', '居家日用', 'Home living', 'Hogar', 'Maison', 'Wohnen', '暮らし'),
            self::cat('apparel', '服饰鞋包', '服飾鞋包', 'Apparel', 'Moda', 'Mode', 'Mode', 'ファッション'),
            self::cat('digital', '数码配件', '數碼配件', 'Digital', 'Digital', 'Numérique', 'Digital', 'デジタル'),
            self::cat('food', '食品茶饮', '食品茶飲', 'Food & tea', 'Alimentación', 'Épicerie', 'Lebensmittel', '食品・茶'),
            self::cat('toys', '玩具文创', '玩具文創', 'Toys & gifts', 'Juguetes', 'Jouets', 'Spielzeug', '玩具・雑貨'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function products(): array
    {
        $rows = [
            self::item('home-living', 'cotton-towel', '纯棉毛巾三件套', '柔软吸水，适合日常洗漱。', 39.90, 59.00, 80, true, false),
            self::item('home-living', 'storage-box', '折叠收纳箱', '可叠放，换季衣物好整理。', 49.00, 69.00, 60, false, true),
            self::item('home-living', 'desk-lamp', '护眼台灯', '三档亮度，适合书桌阅读。', 89.00, 129.00, 40, true, true),
            self::item('apparel', 'canvas-tote', '帆布托特包', '轻便耐用，通勤与短途都能用。', 59.00, 79.00, 50, true, false),
            self::item('apparel', 'knit-scarf', '针织围巾', '秋冬保暖，颜色克制。', 45.00, null, 70, false, true),
            self::item('digital', 'usb-c-cable', '编织快充线', '日常充电备用，接口稳固。', 29.90, 39.90, 120, true, true),
            self::item('digital', 'phone-stand', '铝合金手机支架', '桌面追剧与视频会议都能用。', 35.00, null, 90, false, false),
            self::item('food', 'oolong-tin', '乌龙茶罐装', '演示茶礼，口感清香。', 68.00, 88.00, 55, true, false),
            self::item('food', 'nut-mix', '每日坚果盒', '独立小袋，方便随身。', 52.00, null, 75, false, true),
            self::item('toys', 'block-set', '积木创意盒', '亲子拼搭，零件可收纳。', 79.00, 99.00, 35, true, true),
            self::item('toys', 'sketch-book', '空白速写本', '封面素净，适合随手画。', 18.00, null, 100, false, false),
            self::item('toys', 'puzzle-map', '城市拼图', '完成后可当装饰画。', 46.00, 58.00, 42, false, true),
        ];

        $i18n = self::productI18n();
        foreach ($rows as &$row) {
            foreach ($i18n[$row['slug']] ?? [] as $locale => $copy) {
                $row['names'][$locale] = $copy['name'];
                $row['excerpts'][$locale] = $copy['excerpt'];
            }
        }
        unset($row);

        return $rows;
    }

    public static function categoryName(string $slug, ?string $fallback = null): string
    {
        $locale = app()->getLocale();
        foreach (self::categories() as $category) {
            if ($category['slug'] === $slug) {
                if ($locale === 'zh_CN' && is_string($fallback) && $fallback !== '') {
                    return $fallback;
                }

                return $category['names'][$locale] ?? ($fallback ?: $category['name']);
            }
        }

        return $fallback ?: $slug;
    }

    public static function productName(string $slug, ?string $fallback = null): string
    {
        $locale = app()->getLocale();
        foreach (self::products() as $product) {
            if ($product['slug'] === $slug) {
                if ($locale === 'zh_CN' && is_string($fallback) && $fallback !== '') {
                    return $fallback;
                }

                return $product['names'][$locale] ?? ($fallback ?: $product['name']);
            }
        }

        return $fallback ?: $slug;
    }

    public static function productExcerpt(string $slug, ?string $fallback = null): string
    {
        $locale = app()->getLocale();
        foreach (self::products() as $product) {
            if ($product['slug'] === $slug) {
                if ($locale === 'zh_CN') {
                    return $product['excerpt'];
                }

                return $product['excerpts'][$locale] ?? ($fallback ?: $product['excerpt']);
            }
        }

        return (string) $fallback;
    }

    /**
     * @return array<string, array<string, array{name: string, excerpt: string}>>
     */
    private static function productI18n(): array
    {
        return [
            'cotton-towel' => [
                'zh_TW' => ['name' => '純棉毛巾三件套', 'excerpt' => '柔軟吸水，適合日常洗漱。'],
                'en' => ['name' => 'Cotton towel set', 'excerpt' => 'Soft and absorbent for daily washing.'],
                'es' => ['name' => 'Juego de toallas de algodón', 'excerpt' => 'Suaves y absorbentes para el aseo diario.'],
                'fr' => ['name' => 'Lot de serviettes en coton', 'excerpt' => 'Douces et absorbantes pour la toilette.'],
                'de' => ['name' => 'Baumwoll-Handtuchset', 'excerpt' => 'Weich und saugfähig für den Alltag.'],
                'ja' => ['name' => '綿タオル3点セット', 'excerpt' => 'やわらかく吸水し、毎日の洗面に使えます。'],
            ],
            'storage-box' => [
                'zh_TW' => ['name' => '摺疊收納箱', 'excerpt' => '可疊放，換季衣物好整理。'],
                'en' => ['name' => 'Folding storage box', 'excerpt' => 'Stackable boxes for seasonal clothes.'],
                'es' => ['name' => 'Caja de almacenaje plegable', 'excerpt' => 'Se apilan y ordenan la ropa de temporada.'],
                'fr' => ['name' => 'Boîte de rangement pliable', 'excerpt' => 'Empilable pour ranger les vêtements de saison.'],
                'de' => ['name' => 'Faltbare Aufbewahrungsbox', 'excerpt' => 'Stapelbar für Kleidung zum Saisonwechsel.'],
                'ja' => ['name' => '折りたたみ収納ボックス', 'excerpt' => '積み重ねでき、衣替えの整理に便利です。'],
            ],
            'desk-lamp' => [
                'zh_TW' => ['name' => '護眼檯燈', 'excerpt' => '三檔亮度，適合書桌閱讀。'],
                'en' => ['name' => 'Eye-care desk lamp', 'excerpt' => 'Three brightness levels for reading.'],
                'es' => ['name' => 'Lámpara de escritorio', 'excerpt' => 'Tres niveles de luz para leer.'],
                'fr' => ['name' => 'Lampe de bureau', 'excerpt' => 'Trois niveaux de luminosité pour lire.'],
                'de' => ['name' => 'Schreibtischlampe', 'excerpt' => 'Drei Helligkeitsstufen zum Lesen.'],
                'ja' => ['name' => 'デスクライト', 'excerpt' => '明るさは3段階。読書向きです。'],
            ],
            'canvas-tote' => [
                'zh_TW' => ['name' => '帆布托特包', 'excerpt' => '輕便耐用，通勤與短途都能用。'],
                'en' => ['name' => 'Canvas tote bag', 'excerpt' => 'Light and sturdy for commuting.'],
                'es' => ['name' => 'Bolsa tote de lona', 'excerpt' => 'Ligera y resistente para el día a día.'],
                'fr' => ['name' => 'Cabas en toile', 'excerpt' => 'Léger et solide pour les trajets.'],
                'de' => ['name' => 'Canvas-Shopper', 'excerpt' => 'Leicht und robust für den Alltag.'],
                'ja' => ['name' => 'キャンバストート', 'excerpt' => '軽く丈夫で、通勤や外出に使えます。'],
            ],
            'knit-scarf' => [
                'zh_TW' => ['name' => '針織圍巾', 'excerpt' => '秋冬保暖，顏色克制。'],
                'en' => ['name' => 'Knit scarf', 'excerpt' => 'Warm for autumn and winter.'],
                'es' => ['name' => 'Bufanda de punto', 'excerpt' => 'Abriga en otoño e invierno.'],
                'fr' => ['name' => 'Écharpe en maille', 'excerpt' => 'Chaude pour l’automne et l’hiver.'],
                'de' => ['name' => 'Strickschal', 'excerpt' => 'Warm für Herbst und Winter.'],
                'ja' => ['name' => 'ニットマフラー', 'excerpt' => '秋冬の防寒に。色は控えめです。'],
            ],
            'usb-c-cable' => [
                'zh_TW' => ['name' => '編織快充線', 'excerpt' => '日常充電備用，接口穩固。'],
                'en' => ['name' => 'Braided charging cable', 'excerpt' => 'A spare cable with a firm connector.'],
                'es' => ['name' => 'Cable de carga trenzado', 'excerpt' => 'Cable de recambio con conector firme.'],
                'fr' => ['name' => 'Câble de charge tressé', 'excerpt' => 'Câble de secours au connecteur stable.'],
                'de' => ['name' => 'Geflochtenes Ladekabel', 'excerpt' => 'Ersatzkabel mit festem Stecker.'],
                'ja' => ['name' => '編み込み充電ケーブル', 'excerpt' => '予備用。端子がしっかりしています。'],
            ],
            'phone-stand' => [
                'zh_TW' => ['name' => '鋁合金手機支架', 'excerpt' => '桌面追劇與視訊會議都能用。'],
                'en' => ['name' => 'Aluminum phone stand', 'excerpt' => 'Handy for video calls and watching.'],
                'es' => ['name' => 'Soporte de aluminio', 'excerpt' => 'Útil para videollamadas y vídeos.'],
                'fr' => ['name' => 'Support téléphone en aluminium', 'excerpt' => 'Pratique pour les appels vidéo.'],
                'de' => ['name' => 'Aluminium-Handyhalter', 'excerpt' => 'Praktisch für Videoanrufe.'],
                'ja' => ['name' => 'アルミ製スマホスタンド', 'excerpt' => '動画視聴やビデオ会議に使えます。'],
            ],
            'oolong-tin' => [
                'zh_TW' => ['name' => '烏龍茶罐裝', 'excerpt' => '演示茶禮，口感清香。'],
                'en' => ['name' => 'Oolong tea tin', 'excerpt' => 'A demo tea gift with a light taste.'],
                'es' => ['name' => 'Lata de té oolong', 'excerpt' => 'Té de demostración de sabor ligero.'],
                'fr' => ['name' => 'Boîte de thé oolong', 'excerpt' => 'Thé de démonstration au goût léger.'],
                'de' => ['name' => 'Oolong-Teedose', 'excerpt' => 'Demo-Tee mit leichtem Geschmack.'],
                'ja' => ['name' => '烏龍茶の缶', 'excerpt' => 'デモ用の茶葉ギフト。香りはすっきり。'],
            ],
            'nut-mix' => [
                'zh_TW' => ['name' => '每日堅果盒', 'excerpt' => '獨立小袋，方便隨身。'],
                'en' => ['name' => 'Daily nut mix', 'excerpt' => 'Single packs that travel easily.'],
                'es' => ['name' => 'Mix de frutos secos', 'excerpt' => 'Bolsitas individuales para llevar.'],
                'fr' => ['name' => 'Mélange de fruits secs', 'excerpt' => 'Sachets individuels faciles à emporter.'],
                'de' => ['name' => 'Nussmischung', 'excerpt' => 'Einzelbeutel zum Mitnehmen.'],
                'ja' => ['name' => 'デイリーナッツ', 'excerpt' => '小袋入りで持ち歩きやすいです。'],
            ],
            'block-set' => [
                'zh_TW' => ['name' => '積木創意盒', 'excerpt' => '親子拼搭，零件可收納。'],
                'en' => ['name' => 'Building block set', 'excerpt' => 'Family building with a storage box.'],
                'es' => ['name' => 'Caja de bloques', 'excerpt' => 'Para construir en familia y guardar las piezas.'],
                'fr' => ['name' => 'Boîte de briques', 'excerpt' => 'À assembler en famille, pièces rangeables.'],
                'de' => ['name' => 'Bausteine-Set', 'excerpt' => 'Gemeinsam bauen und Teile verstauen.'],
                'ja' => ['name' => '積み木セット', 'excerpt' => '親子で組み立て、部品もしまえます。'],
            ],
            'sketch-book' => [
                'zh_TW' => ['name' => '空白速寫本', 'excerpt' => '封面素淨，適合隨手畫。'],
                'en' => ['name' => 'Blank sketchbook', 'excerpt' => 'A plain cover for quick sketches.'],
                'es' => ['name' => 'Cuaderno de bocetos', 'excerpt' => 'Cubierta sencilla para dibujar.'],
                'fr' => ['name' => 'Carnet de croquis', 'excerpt' => 'Couverture simple pour dessiner.'],
                'de' => ['name' => 'Skizzenbuch', 'excerpt' => 'Schlichtes Cover für schnelle Skizzen.'],
                'ja' => ['name' => 'スケッチブック', 'excerpt' => '表紙はシンプルで、気軽に描けます。'],
            ],
            'puzzle-map' => [
                'zh_TW' => ['name' => '城市拼圖', 'excerpt' => '完成後可當裝飾畫。'],
                'en' => ['name' => 'City puzzle', 'excerpt' => 'Hang it as wall art when finished.'],
                'es' => ['name' => 'Puzzle de ciudad', 'excerpt' => 'Al terminarlo puede decorar la pared.'],
                'fr' => ['name' => 'Puzzle de ville', 'excerpt' => 'Une fois fini, il peut décorer le mur.'],
                'de' => ['name' => 'Stadt-Puzzle', 'excerpt' => 'Fertig gestellt als Wandbild nutzbar.'],
                'ja' => ['name' => '都市パズル', 'excerpt' => '完成したら飾り絵としても使えます。'],
            ],
        ];
    }

    /**
     * @return array{slug: string, name: string, names: array<string, string>}
     */
    private static function cat(string $slug, string $zh, string $tw, string $en, string $es, string $fr, string $de, string $ja): array
    {
        return [
            'slug' => $slug,
            'name' => $zh,
            'names' => [
                'zh_CN' => $zh,
                'zh_TW' => $tw,
                'en' => $en,
                'es' => $es,
                'fr' => $fr,
                'de' => $de,
                'ja' => $ja,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function item(
        string $category,
        string $slug,
        string $name,
        string $excerpt,
        float $price,
        ?float $oldPrice,
        int $qty,
        bool $featured,
        bool $isNew,
    ): array {
        return [
            'category' => $category,
            'slug' => $slug,
            'name' => $name,
            'excerpt' => $excerpt,
            'price' => $price,
            'old_price' => $oldPrice,
            'qty' => $qty,
            'featured' => $featured,
            'is_new' => $isNew,
            'names' => [
                'zh_CN' => $name,
                'zh_TW' => $name,
                'en' => $name,
                'es' => $name,
                'fr' => $name,
                'de' => $name,
                'ja' => $name,
            ],
            'excerpts' => [
                'zh_CN' => $excerpt,
                'zh_TW' => $excerpt,
                'en' => $excerpt,
                'es' => $excerpt,
                'fr' => $excerpt,
                'de' => $excerpt,
                'ja' => $excerpt,
            ],
        ];
    }
}
