<?php

namespace App\Support;

use App\Support\Forum\ForumCatalog;
use App\Support\Shop\ShopLink;

/**
 * 电商演示目录。品牌与商品均为虚构，不复用官网 CMS 产品。
 */
final class ShopCatalog
{
    public const SITE_NAME = 'Jalen优选';

    public const SITE_NAME_EN = 'Jalen Select';

    public const DEMO_ANNOUNCEMENT = 'Jalen优选演示商城：满 99 元包邮，可领券、用积分，结算可选货到付款或演示支付。';

    public static function displaySiteName(string $stored, string $locale): string
    {
        $known = [
            self::SITE_NAME,
            self::SITE_NAME_EN,
            'Jalen優選',
            '',
            '金桥优选',
            'Jinqiao Select',
            '金橋優選',
        ];
        if ($stored !== '' && ! in_array($stored, $known, true) && $stored !== 'Jalen' && $stored !== '东华金龙') {
            return $stored;
        }

        return match ($locale) {
            'zh_TW' => 'Jalen優選',
            'ja' => 'Jalenセレクト',
            'en', 'es', 'fr', 'de', 'ar' => self::SITE_NAME_EN,
            default => self::SITE_NAME,
        };
    }

    public static function displayAnnouncement(string $stored, string $locale): string
    {
        $demo = self::DEMO_ANNOUNCEMENT;
        $legacy = [
            '金桥优选演示商城：满 99 元包邮，结算可选货到付款。',
            '金桥优选演示商城：满 99 元包邮，可领券、用积分，结算可选货到付款或演示支付。',
        ];
        if ($stored !== '' && $stored !== $demo && ! in_array($stored, $legacy, true)) {
            return $stored;
        }

        $code = FrontLocale::normalize($locale);

        return (string) __('front.shop.demo_announcement', [], $code);
    }

    public static function hasProduct(string $slug): bool
    {
        if (AppModules::hasForum() && in_array($slug, ForumCatalog::PRODUCTS, true)) {
            return true;
        }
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
     * @return list<array{slug: string, name: string, names: array<string, string>, parent: string}>
     */
    public static function childCategories(): array
    {
        return [
            self::cat('towels', '毛巾浴巾', '毛巾浴巾', 'Towels', 'Toallas', 'Serviettes', 'Handtücher', 'タオル') + ['parent' => 'home-living'],
            self::cat('storage', '收纳整理', '收納整理', 'Storage', 'Organización', 'Rangement', 'Aufbewahrung', '収納') + ['parent' => 'home-living'],
            self::cat('bags', '箱包配饰', '箱包配飾', 'Bags', 'Bolsos', 'Sacs', 'Taschen', 'バッグ') + ['parent' => 'apparel'],
            self::cat('cables', '充电配件', '充電配件', 'Cables', 'Cables', 'Câbles', 'Kabel', 'ケーブル') + ['parent' => 'digital'],
            self::cat('tea', '茶叶冲饮', '茶葉沖飲', 'Tea', 'Té', 'Thé', 'Tee', 'お茶') + ['parent' => 'food'],
            self::cat('blocks', '积木拼搭', '積木拼搭', 'Blocks', 'Bloques', 'Blocs', 'Bausteine', '積み木') + ['parent' => 'toys'],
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
        foreach (array_merge(self::categories(), self::childCategories()) as $category) {
            if ($category['slug'] === $slug) {
                if ($locale === 'zh_CN' && is_string($fallback) && $fallback !== '') {
                    return $fallback;
                }

                return self::pickName($category['names'], $locale, $fallback ?: $category['name']);
            }
        }

        return ForumCatalog::categoryName($slug, $fallback) ?? self::safeFallback($fallback ?: $slug);
    }

    public static function productName(string $slug, ?string $fallback = null): string
    {
        $locale = app()->getLocale();
        foreach (self::products() as $product) {
            if ($product['slug'] === $slug) {
                if ($locale === 'zh_CN' && is_string($fallback) && $fallback !== '') {
                    return $fallback;
                }

                return self::pickName($product['names'], $locale, $fallback ?: $product['name']);
            }
        }

        return ForumCatalog::productName($slug, $fallback) ?? self::safeFallback($fallback ?: $slug);
    }

    public static function productExcerpt(string $slug, ?string $fallback = null): string
    {
        $locale = app()->getLocale();
        foreach (self::products() as $product) {
            if ($product['slug'] === $slug) {
                if ($locale === 'zh_CN') {
                    return $product['excerpt'];
                }

                return self::pickName($product['excerpts'], $locale, $fallback ?: $product['excerpt']);
            }
        }

        return ForumCatalog::productExcerpt($slug, $fallback) ?? self::safeFallback((string) $fallback);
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

    public static function brandName(string $slug, ?string $fallback = null): string
    {
        $map = [
            'jalen-select' => ['zh_CN' => 'Jalen优选', 'zh_TW' => 'Jalen優選', 'en' => 'Jalen Select', 'es' => 'Jalen Select', 'fr' => 'Jalen Select', 'de' => 'Jalen Select', 'ja' => 'Jalenセレクト'],
            'jalen-home' => ['zh_CN' => 'Jalen日用', 'zh_TW' => 'Jalen日用', 'en' => 'Jalen Home', 'es' => 'Jalen Home', 'fr' => 'Jalen Home', 'de' => 'Jalen Home', 'ja' => 'Jalen日用'],
        ];

        return self::named($map[$slug] ?? [], $fallback ?: $slug);
    }

    public static function brandDescription(?string $fallback = null): string
    {
        return self::named([
            'zh_CN' => '虚构演示品牌，可在后台修改。',
            'zh_TW' => '虛構演示品牌，可在後台修改。',
            'en' => 'Fictional demo brand. Editable in the admin.',
            'es' => 'Marca de demostración ficticia. Editable en el admin.',
            'fr' => 'Marque de démonstration fictive. Modifiable dans l’admin.',
            'de' => 'Fiktive Demo-Marke. Im Admin änderbar.',
            'ja' => '架空のデモブランド。管理画面で変更できます。',
        ], (string) $fallback);
    }

    public static function bannerTitle(?string $fallback = null): string
    {
        return self::display((string) $fallback);
    }

    public static function articleField(string $slug, string $field, ?string $fallback = null): string
    {
        $rows = self::articleCopy();
        $locale = FrontLocale::normalize(app()->getLocale());
        $translated = $rows[$slug][$locale][$field] ?? $rows[$slug]['en'][$field] ?? null;
        if (is_string($translated) && $translated !== '' && $locale !== 'zh_CN') {
            return $translated;
        }
        if ($locale === 'zh_CN') {
            return (string) ($fallback ?: ($rows[$slug]['zh_CN'][$field] ?? ''));
        }

        return self::safeFallback((string) $fallback);
    }

    public static function frontUrl(?string $url): string
    {
        $url = trim((string) $url);
        if (! ShopLink::isSafe($url)) {
            return route('front.cms.products');
        }
        if (preg_match('#^https?://#i', $url) === 1) {
            return $url;
        }

        $locale = FrontLocale::normalize(app()->getLocale());
        $codes = implode('|', array_map(static fn (string $code): string => preg_quote($code, '#'), FrontLocale::codes()));
        if (preg_match('#^/('.$codes.')(/.*)?$#', $url, $match) === 1) {
            return '/'.$locale.($match[2] ?? '');
        }
        if (str_starts_with($url, '/')) {
            return '/'.$locale.$url;
        }

        return $url;
    }

    public static function display(?string $stored): string
    {
        $stored = (string) $stored;
        if ($stored === '') {
            return '';
        }

        return self::named(self::phraseMap()[$stored] ?? [], $stored);
    }

    public static function attrQueryValue(string $stored): string
    {
        $stored = trim($stored);
        $locale = FrontLocale::normalize(app()->getLocale());
        if ($stored === '' || in_array($locale, ['zh_CN', 'zh_TW'], true)) {
            return $locale === 'zh_TW' ? self::display($stored) : $stored;
        }

        $shown = self::display($stored);

        return $shown !== '' ? $shown : $stored;
    }

    public static function attrStoredValue(string $incoming): string
    {
        $incoming = trim($incoming);
        if ($incoming === '') {
            return '';
        }

        foreach (self::phraseMap() as $zh => $map) {
            if ($incoming === $zh) {
                return $zh;
            }
            foreach ($map as $label) {
                if ($incoming === $label) {
                    return $zh;
                }
            }
        }

        return $incoming;
    }

    /**
     * @return list<string>
     */
    public static function matchingProductSlugs(string $term): array
    {
        $term = mb_strtolower(trim($term));
        if ($term === '') {
            return [];
        }

        $slugs = [];
        foreach (self::products() as $product) {
            $haystacks = array_merge(
                [$product['slug'], $product['name'], $product['excerpt']],
                array_values($product['names'] ?? []),
                array_values($product['excerpts'] ?? []),
            );
            foreach ($haystacks as $text) {
                if ($text !== '' && str_contains(mb_strtolower((string) $text), $term)) {
                    $slugs[] = $product['slug'];
                    break;
                }
            }
        }

        return array_values(array_unique([...$slugs, ...ForumCatalog::matchingSlugs($term)]));
    }

    /**
     * @param  array<string, string>  $names
     */
    private static function pickName(array $names, string $locale, string $fallback): string
    {
        $locale = FrontLocale::normalize($locale);
        if (isset($names[$locale]) && $names[$locale] !== '') {
            $value = $names[$locale];
            if ($locale === 'zh_CN' || $locale === 'zh_TW' || $locale === 'ja' || ! preg_match('/\p{Han}/u', $value)) {
                return $value;
            }
        }
        if ($locale !== 'zh_CN' && isset($names['en']) && $names['en'] !== '') {
            return $names['en'];
        }

        return self::safeFallback($fallback);
    }

    /**
     * @param  array<string, string>  $map
     */
    private static function named(array $map, string $fallback): string
    {
        $locale = FrontLocale::normalize(app()->getLocale());
        if ($locale === 'zh_CN') {
            return $fallback !== '' ? $fallback : ($map['zh_CN'] ?? '');
        }
        if (isset($map[$locale]) && $map[$locale] !== '') {
            return $map[$locale];
        }
        if (isset($map['en']) && $map['en'] !== '') {
            return $map['en'];
        }

        return self::safeFallback($fallback);
    }

    private static function safeFallback(string $fallback): string
    {
        $locale = FrontLocale::normalize(app()->getLocale());
        if (in_array($locale, ['zh_CN', 'zh_TW'], true)) {
            return $fallback;
        }
        if ($fallback !== '' && preg_match('/\p{Han}/u', $fallback)) {
            return '';
        }

        return $fallback;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private static function phraseMap(): array
    {
        return [
            '日常好物，明码标价' => ['zh_TW' => '日常好物，明碼標價', 'en' => 'Everyday goods, clear prices', 'es' => 'Artículos diarios, precios claros', 'fr' => 'Produits du quotidien, prix clairs', 'de' => 'Alltagswaren, klare Preise', 'ja' => '日用品、価格は明示'],
            'Jalen优选' => ['zh_TW' => 'Jalen優選', 'en' => 'Jalen Select', 'es' => 'Jalen Select', 'fr' => 'Jalen Select', 'de' => 'Jalen Select', 'ja' => 'Jalenセレクト'],
            'Jalen日用' => ['zh_TW' => 'Jalen日用', 'en' => 'Jalen Home', 'es' => 'Jalen Home', 'fr' => 'Jalen Home', 'de' => 'Jalen Home', 'ja' => 'Jalen日用'],
            '满 50 减 10' => ['zh_TW' => '滿 50 減 10', 'en' => '¥10 off over ¥50', 'es' => '10 ¥ menos desde 50 ¥', 'fr' => '10 ¥ de réduction dès 50 ¥', 'de' => '10 ¥ Rabatt ab 50 ¥', 'ja' => '50元以上で10元引き'],
            '全场 95 折' => ['zh_TW' => '全場 95 折', 'en' => '5% off storewide', 'es' => '5 % en toda la tienda', 'fr' => '5 % sur toute la boutique', 'de' => '5 % auf alles', 'ja' => '全品5%引き'],
            '新会员满 30 减 5' => ['zh_TW' => '新會員滿 30 減 5', 'en' => 'New members: ¥5 off over ¥30', 'es' => 'Nuevos: 5 ¥ menos desde 30 ¥', 'fr' => 'Nouveaux : 5 ¥ dès 30 ¥', 'de' => 'Neu: 5 ¥ ab 30 ¥', 'ja' => '新規会員、30元以上で5元引き'],
            '材质' => ['zh_TW' => '材質', 'en' => 'Material', 'es' => 'Material', 'fr' => 'Matière', 'de' => 'Material', 'ja' => '素材'],
            '产地' => ['zh_TW' => '產地', 'en' => 'Origin', 'es' => 'Origen', 'fr' => 'Origine', 'de' => 'Herkunft', 'ja' => '産地'],
            '纯棉' => ['zh_TW' => '純棉', 'en' => 'Cotton', 'es' => 'Algodón', 'fr' => 'Coton', 'de' => 'Baumwolle', 'ja' => '綿'],
            '针织' => ['zh_TW' => '針織', 'en' => 'Knit', 'es' => 'Punto', 'fr' => 'Maille', 'de' => 'Strick', 'ja' => 'ニット'],
            '帆布' => ['zh_TW' => '帆布', 'en' => 'Canvas', 'es' => 'Lona', 'fr' => 'Toile', 'de' => 'Canvas', 'ja' => 'キャンバス'],
            '塑料' => ['zh_TW' => '塑料', 'en' => 'Plastic', 'es' => 'Plástico', 'fr' => 'Plastique', 'de' => 'Kunststoff', 'ja' => 'プラスチック'],
            '金属' => ['zh_TW' => '金屬', 'en' => 'Metal', 'es' => 'Metal', 'fr' => 'Métal', 'de' => 'Metall', 'ja' => '金属'],
            '演示产区' => ['zh_TW' => '演示產區', 'en' => 'Demo region', 'es' => 'Zona demo', 'fr' => 'Région démo', 'de' => 'Demo-Region', 'ja' => 'デモ産地'],
            '卡其' => ['zh_TW' => '卡其', 'en' => 'Khaki', 'es' => 'Caqui', 'fr' => 'Kaki', 'de' => 'Khaki', 'ja' => 'カーキ'],
            '藏青' => ['zh_TW' => '藏青', 'en' => 'Navy', 'es' => 'Marino', 'fr' => 'Marine', 'de' => 'Marine', 'ja' => 'ネイビー'],
            '暖光' => ['zh_TW' => '暖光', 'en' => 'Warm light', 'es' => 'Luz cálida', 'fr' => 'Lumière chaude', 'de' => 'Warmweiß', 'ja' => '電球色'],
            '白光' => ['zh_TW' => '白光', 'en' => 'Cool light', 'es' => 'Luz fría', 'fr' => 'Lumière froide', 'de' => 'Kaltweiß', 'ja' => '昼白色'],
            '颜色' => ['zh_TW' => '顏色', 'en' => 'Color', 'es' => 'Color', 'fr' => 'Couleur', 'de' => 'Farbe', 'ja' => '色'],
            '色温' => ['zh_TW' => '色溫', 'en' => 'Color temperature', 'es' => 'Temperatura de color', 'fr' => 'Température de couleur', 'de' => 'Farbtemperatur', 'ja' => '色温度'],
            '拍错规格' => ['zh_TW' => '拍錯規格', 'en' => 'Wrong spec', 'es' => 'Especificación incorrecta', 'fr' => 'Mauvaise option', 'de' => 'Falsche Variante', 'ja' => '仕様の選択ミス'],
            '商品破损' => ['zh_TW' => '商品破損', 'en' => 'Damaged item', 'es' => 'Artículo dañado', 'fr' => 'Article endommagé', 'de' => 'Beschädigte Ware', 'ja' => '商品の破損'],
            '与描述不符' => ['zh_TW' => '與描述不符', 'en' => 'Not as described', 'es' => 'No coincide con la descripción', 'fr' => 'Non conforme à la description', 'de' => 'Entspricht nicht der Beschreibung', 'ja' => '説明と異なる'],
            '不想要了' => ['zh_TW' => '不想要了', 'en' => 'Changed mind', 'es' => 'Ya no lo quiero', 'fr' => 'Je n’en veux plus', 'de' => 'Nicht mehr gewollt', 'ja' => '不要になった'],
            'Jalen优选演示自提点' => ['zh_TW' => 'Jalen優選演示自提點', 'en' => 'Jalen Select demo pickup', 'es' => 'Punto de recogida demo Jalen Select', 'fr' => 'Point de retrait démo Jalen Select', 'de' => 'Demo-Abholung Jalen Select', 'ja' => 'Jalenセレクトのデモ受取所'],
            '演示市' => ['zh_TW' => '演示市', 'en' => 'Demo City', 'es' => 'Ciudad Demo', 'fr' => 'Ville Démo', 'de' => 'Demo-Stadt', 'ja' => 'デモ市'],
            '演示园区自提路 8 号' => ['zh_TW' => '演示園區自提路 8 號', 'en' => 'No. 8 Pickup Road, Demo Park', 'es' => 'Calle Recogida 8, Parque Demo', 'fr' => '8 rue du Retrait, Parc Démo', 'de' => 'Abholweg 8, Demo-Park', 'ja' => 'デモパーク受取路8号'],
            '虚构演示品牌，可在后台修改。' => ['zh_TW' => '虛構演示品牌，可在後台修改。', 'en' => 'Fictional demo brand. Editable in the admin.', 'es' => 'Marca de demostración ficticia.', 'fr' => 'Marque de démonstration fictive.', 'de' => 'Fiktive Demo-Marke.', 'ja' => '架空のデモブランド。'],
        ];
    }

    /**
     * @return array<string, array<string, array<string, string>>>
     */
    private static function articleCopy(): array
    {
        return [
            'open-notice' => [
                'zh_CN' => ['title' => 'Jalen优选开业说明', 'excerpt' => '演示商城已开放分类、购物车与会员结算。', 'body' => '<p>这是虚构演示资讯。可在后台「商城资讯」继续维护。</p>'],
                'zh_TW' => ['title' => 'Jalen優選開業說明', 'excerpt' => '演示商城已開放分類、購物車與會員結算。', 'body' => '<p>這是虛構演示資訊。可在後台繼續維護。</p>'],
                'en' => ['title' => 'Jalen Select opening notes', 'excerpt' => 'The demo store has categories, cart and member checkout.', 'body' => '<p>These are fictional demo notes. You can keep editing them in the admin.</p>'],
                'es' => ['title' => 'Apertura de Jalen Select', 'excerpt' => 'La tienda demo ya tiene categorías, carrito y pago de miembros.', 'body' => '<p>Notas ficticias de demostración. Se pueden editar en el admin.</p>'],
                'fr' => ['title' => 'Ouverture de Jalen Select', 'excerpt' => 'La boutique démo propose catégories, panier et paiement membre.', 'body' => '<p>Notes de démonstration fictives, modifiables dans l’admin.</p>'],
                'de' => ['title' => 'Eröffnung von Jalen Select', 'excerpt' => 'Der Demo-Shop hat Kategorien, Warenkorb und Mitgliederkasse.', 'body' => '<p>Fiktive Demo-Hinweise, im Admin pflegbar.</p>'],
                'ja' => ['title' => 'Jalenセレクト開店案内', 'excerpt' => 'デモショップで分類、カート、会員決済を試せます。', 'body' => '<p>架空のデモ記事です。管理画面で更新できます。</p>'],
            ],
            'free-ship' => [
                'zh_CN' => ['title' => '满 99 元包邮', 'excerpt' => '默认运费模板满额包邮，可在后台调整。', 'body' => '<p>运费与包邮门槛以后台运费模板为准。</p>'],
                'zh_TW' => ['title' => '滿 99 元包郵', 'excerpt' => '預設運費模板滿額包郵，可在後台調整。', 'body' => '<p>運費與包郵門檻以後台運費模板為準。</p>'],
                'en' => ['title' => 'Free shipping over ¥99', 'excerpt' => 'The default freight rule ships free above the threshold.', 'body' => '<p>Shipping fees follow the freight template in the admin.</p>'],
                'es' => ['title' => 'Envío gratis desde ¥99', 'excerpt' => 'La regla de flete por defecto envía gratis al superar el umbral.', 'body' => '<p>El flete sigue la plantilla del admin.</p>'],
                'fr' => ['title' => 'Livraison offerte dès ¥99', 'excerpt' => 'Le modèle de port par défaut offre la livraison au-delà du seuil.', 'body' => '<p>Les frais suivent le modèle de l’admin.</p>'],
                'de' => ['title' => 'Versandfrei ab ¥99', 'excerpt' => 'Die Standardregel liefert ab der Schwelle versandfrei.', 'body' => '<p>Versandkosten folgen der Vorlage im Admin.</p>'],
                'ja' => ['title' => '99元以上で送料無料', 'excerpt' => '既定の送料設定で、条件を満たすと送料無料です。', 'body' => '<p>送料は管理画面の設定に従います。</p>'],
            ],
            'how-to-buy' => [
                'zh_CN' => ['title' => '如何下单', 'excerpt' => '选规格、加入购物车、填写地址后提交。', 'body' => '<p>商品详情可选规格。登录后可用地址簿、优惠券、积分和余额。</p>'],
                'zh_TW' => ['title' => '如何下單', 'excerpt' => '選規格、加入購物車、填寫地址後提交。', 'body' => '<p>商品詳情可選規格。登入後可用地址簿、優惠券、積分和餘額。</p>'],
                'en' => ['title' => 'How to order', 'excerpt' => 'Pick a spec, add to cart, fill in the address and submit.', 'body' => '<p>Product pages can offer specs. After login you can use addresses, coupons, points and wallet.</p>'],
                'es' => ['title' => 'Cómo pedir', 'excerpt' => 'Elija especificación, añada al carrito y envíe la dirección.', 'body' => '<p>Tras iniciar sesión puede usar direcciones, cupones, puntos y saldo.</p>'],
                'fr' => ['title' => 'Comment commander', 'excerpt' => 'Choisissez une option, ajoutez au panier et validez l’adresse.', 'body' => '<p>Après connexion : adresses, coupons, points et solde.</p>'],
                'de' => ['title' => 'So bestellen Sie', 'excerpt' => 'Variante wählen, in den Warenkorb, Adresse ausfüllen und senden.', 'body' => '<p>Nach Login: Adressen, Gutscheine, Punkte und Guthaben.</p>'],
                'ja' => ['title' => '注文方法', 'excerpt' => '仕様を選び、カートに入れ、住所を書いて送信します。', 'body' => '<p>ログイン後は住所録、クーポン、ポイント、残高が使えます。</p>'],
            ],
            'after-sale' => [
                'zh_CN' => ['title' => '售后怎么申请', 'excerpt' => '发货后可申请仅退款或退货退款。', 'body' => '<p>退货需填写寄回运单，商家确认收货后完成退款并回滚库存。</p>'],
                'zh_TW' => ['title' => '售後怎麼申請', 'excerpt' => '發貨後可申請僅退款或退貨退款。', 'body' => '<p>退貨需填寫寄回運單，商家確認收貨後完成退款並回滾庫存。</p>'],
                'en' => ['title' => 'How to request after-sales', 'excerpt' => 'After shipping you can ask for a refund or a return.', 'body' => '<p>Returns need a tracking number. Stock is restored after the shop confirms receipt.</p>'],
                'es' => ['title' => 'Cómo pedir posventa', 'excerpt' => 'Tras el envío puede pedir reembolso o devolución.', 'body' => '<p>La devolución necesita seguimiento. El stock vuelve al confirmar la recepción.</p>'],
                'fr' => ['title' => 'Demander un SAV', 'excerpt' => 'Après l’envoi, remboursement ou retour.', 'body' => '<p>Le retour demande un suivi. Le stock revient après réception.</p>'],
                'de' => ['title' => 'After-Sales beantragen', 'excerpt' => 'Nach Versand: Erstattung oder Rücksendung.', 'body' => '<p>Rücksendungen brauchen eine Sendungsnummer. Bestand kehrt nach Eingang zurück.</p>'],
                'ja' => ['title' => 'アフターサービスの申請', 'excerpt' => '発送後に返金または返品を申請できます。', 'body' => '<p>返品には追跡番号が必要です。受領確認後に在庫が戻ります。</p>'],
            ],
            'about' => [
                'zh_CN' => ['title' => '关于我们', 'excerpt' => 'Jalen优选是虚构演示商城。', 'body' => '<p>Jalen优选 / Jalen Select 为虚构演示店。地址、电话 400-000-2608 与邮箱 shop@example.com 均为演示信息。</p>'],
                'zh_TW' => ['title' => '關於我們', 'excerpt' => 'Jalen優選是虛構演示商城。', 'body' => '<p>Jalen優選 / Jalen Select 為虛構演示店。地址、電話與郵箱均為演示資訊。</p>'],
                'en' => ['title' => 'About us', 'excerpt' => 'Jalen Select is a fictional demo store.', 'body' => '<p>Jalen Select is a fictional demo shop. Address, phone 400-000-2608 and email shop@example.com are demo details.</p>'],
                'es' => ['title' => 'Sobre nosotros', 'excerpt' => 'Jalen Select es una tienda demo ficticia.', 'body' => '<p>Dirección, teléfono 400-000-2608 y correo shop@example.com son datos de demostración.</p>'],
                'fr' => ['title' => 'À propos', 'excerpt' => 'Jalen Select est une boutique démo fictive.', 'body' => '<p>Adresse, téléphone 400-000-2608 et e-mail shop@example.com sont des données de démo.</p>'],
                'de' => ['title' => 'Über uns', 'excerpt' => 'Jalen Select ist ein fiktiver Demo-Shop.', 'body' => '<p>Adresse, Telefon 400-000-2608 und E-Mail shop@example.com sind Demo-Angaben.</p>'],
                'ja' => ['title' => '私たちについて', 'excerpt' => 'Jalenセレクトは架空のデモショップです。', 'body' => '<p>住所、電話 400-000-2608、メール shop@example.com はデモ用です。</p>'],
            ],
            'shipping' => [
                'zh_CN' => ['title' => '配送说明', 'excerpt' => '支持快递发货与到店自提。', 'body' => '<p>默认运费以后台运费模板为准。结算时可选择快递或到店自提。</p>'],
                'zh_TW' => ['title' => '配送說明', 'excerpt' => '支持快遞發貨與到店自提。', 'body' => '<p>預設運費以後台運費模板為準。結算時可選擇快遞或到店自提。</p>'],
                'en' => ['title' => 'Shipping', 'excerpt' => 'Express delivery and store pickup are both available.', 'body' => '<p>Default fees follow the freight template. Checkout can use express or pickup.</p>'],
                'es' => ['title' => 'Envío', 'excerpt' => 'Hay envío exprés y recogida en tienda.', 'body' => '<p>El flete sigue la plantilla. En caja puede elegir envío o recogida.</p>'],
                'fr' => ['title' => 'Livraison', 'excerpt' => 'Livraison express et retrait en boutique.', 'body' => '<p>Les frais suivent le modèle. Au paiement : express ou retrait.</p>'],
                'de' => ['title' => 'Versand', 'excerpt' => 'Expressversand und Abholung im Laden.', 'body' => '<p>Kosten folgen der Vorlage. An der Kasse: Versand oder Abholung.</p>'],
                'ja' => ['title' => '配送について', 'excerpt' => '宅配と店舗受取に対応します。', 'body' => '<p>送料は管理画面の設定に従います。決済時に宅配か受取を選べます。</p>'],
            ],
            'privacy' => [
                'zh_CN' => ['title' => '隐私政策', 'excerpt' => '演示站仅保存下单所需资料。', 'body' => '<p>演示环境不向第三方出售会员资料。正式上线前请替换为本店隐私政策。</p>'],
                'zh_TW' => ['title' => '隱私政策', 'excerpt' => '演示站僅保存下單所需資料。', 'body' => '<p>演示環境不向第三方出售會員資料。正式上線前請替換為本店隱私政策。</p>'],
                'en' => ['title' => 'Privacy', 'excerpt' => 'The demo site only stores data needed to place an order.', 'body' => '<p>The demo does not sell member data. Replace this text before production.</p>'],
                'es' => ['title' => 'Privacidad', 'excerpt' => 'La demo solo guarda datos necesarios para pedir.', 'body' => '<p>La demo no vende datos. Sustituya este texto antes de producción.</p>'],
                'fr' => ['title' => 'Confidentialité', 'excerpt' => 'La démo ne conserve que les données de commande.', 'body' => '<p>La démo ne vend pas les données. Remplacez ce texte avant la production.</p>'],
                'de' => ['title' => 'Datenschutz', 'excerpt' => 'Die Demo speichert nur Bestelldaten.', 'body' => '<p>Die Demo verkauft keine Daten. Vor dem Produktivbetrieb ersetzen.</p>'],
                'ja' => ['title' => 'プライバシー', 'excerpt' => 'デモサイトは注文に必要な情報だけを保存します。', 'body' => '<p>会員情報を第三者に販売しません。本番前に本文を差し替えてください。</p>'],
            ],
            'terms' => [
                'zh_CN' => ['title' => '使用条款', 'excerpt' => '下单即表示同意本演示条款。', 'body' => '<p>本站为功能演示，支付不接真实渠道。商品与价格可在后台修改。</p>'],
                'zh_TW' => ['title' => '使用條款', 'excerpt' => '下單即表示同意本演示條款。', 'body' => '<p>本站為功能演示，支付不接真實渠道。商品與價格可在後台修改。</p>'],
                'en' => ['title' => 'Terms', 'excerpt' => 'Placing an order means you accept these demo terms.', 'body' => '<p>This site is a feature demo. Payment is not a live channel. Products and prices stay editable.</p>'],
                'es' => ['title' => 'Términos', 'excerpt' => 'Al pedir acepta estos términos de demostración.', 'body' => '<p>Es una demo. El pago no es un canal real. Productos y precios se editan en el admin.</p>'],
                'fr' => ['title' => 'Conditions', 'excerpt' => 'Commander vaut acceptation de ces conditions de démo.', 'body' => '<p>Site de démonstration. Le paiement n’est pas réel. Produits et prix restent modifiables.</p>'],
                'de' => ['title' => 'Nutzungsbedingungen', 'excerpt' => 'Mit der Bestellung gelten diese Demo-Bedingungen.', 'body' => '<p>Funktionsdemo. Zahlung ist kein Echtkanal. Waren und Preise bleiben änderbar.</p>'],
                'ja' => ['title' => '利用規約', 'excerpt' => '注文すると本デモ規約に同意したことになります。', 'body' => '<p>機能デモです。決済は本番チャネルではありません。商品と価格は管理画面で変更できます。</p>'],
            ],
        ];
    }
}
