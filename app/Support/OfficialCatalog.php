<?php

namespace App\Support;

/**
 * 官网默认演示目录：制造型化工企业结构。品牌、地址与联系方式均为虚构演示信息。
 */
final class OfficialCatalog
{
    /**
     * @param  array<string, list<mixed>>  $rows
     * @param  list<mixed>  $fallback
     * @return list<mixed>
     */
    private static function localeRows(array $rows, array $fallback, ?string $locale): array
    {
        $locale = FrontLocale::normalize($locale ?? app()->getLocale());
        if (isset($rows[$locale])) {
            return $rows[$locale];
        }
        if ($locale === 'zh_CN') {
            return $fallback;
        }

        return $rows['en'] ?? $fallback;
    }

    public const SITE_NAME = '东华金龙';

    public const SITE_NAME_EN = 'Donghua Jinlong';

    /**
     * @return array<string, mixed>
     */
    public static function site(): array
    {
        return [
            'site_name' => self::SITE_NAME,
            'phone' => '400-000-1979',
            'email' => 'donghua@example.com',
            'contact_note' => '工作日接待来访与书面咨询，留言后我们会尽快回复。',
            'announcement' => '',
        ];
    }

    public static function displaySiteName(string $stored, string $locale): string
    {
        $known = [
            self::SITE_NAME,
            self::SITE_NAME_EN,
            '東華金龍',
            '石家庄东华金龙',
            '石家庄东华金龙化工有限公司',
            '石家莊東華金龍',
            '石家莊東華金龍化工有限公司',
            '石家荘東華金龍化工有限公司',
            'Shijiazhuang Donghua Jinlong Chemical Co., Ltd.',
            'Jalen优选',
            'Jalen Select',
            'Jalen優選',
            'Jalenセレクト',
            'Jalen日用',
            'Jalen Home',
            '金桥优选',
            'Jinqiao Select',
            '金橋優選',
        ];
        if ($stored !== '' && ! in_array($stored, $known, true)) {
            return $stored;
        }

        return match ($locale) {
            'zh_TW', 'ja' => '東華金龍',
            'en', 'es', 'fr', 'de' => self::SITE_NAME_EN,
            default => self::SITE_NAME,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public static function profile(): array
    {
        return [
            'address' => '演示园区科创路18号',
            'hours' => '周一至周五 8:30–17:30',
            'wechat' => '',
            'about_lead' => '东华金龙从事食品添加剂与精细化工产品的研发生产，产品覆盖甘氨酸、微量元素螯合物、医药中间体、化妆品原料和饲料添加剂。',
            'stats' => self::stats(),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function stats(): array
    {
        return [
            ['value' => '1979', 'label' => '年创立'],
            ['value' => '38', 'label' => '项专利'],
            ['value' => '700+', 'label' => '人'],
            ['value' => '11 万吨', 'label' => '年产量'],
            ['value' => '2 万吨', 'label' => '精制品'],
        ];
    }

    /**
     * @param  list<array{value?: string, label?: string}>  $stats
     * @return list<array{value: string, label: string}>
     */
    public static function localizedStats(array $stats, ?string $locale = null): array
    {
        $locale = FrontLocale::normalize($locale ?? app()->getLocale());
        $labels = [
            '年创立' => ['zh_TW' => '年創立', 'en' => 'Founded', 'es' => 'Fundación', 'fr' => 'Création', 'de' => 'Gegründet', 'ja' => '創業年'],
            '项专利' => ['zh_TW' => '項專利', 'en' => 'Patents', 'es' => 'Patentes', 'fr' => 'Brevets', 'de' => 'Patente', 'ja' => '特許'],
            '人' => ['zh_TW' => '人', 'en' => 'People', 'es' => 'Personas', 'fr' => 'Personnes', 'de' => 'Mitarbeitende', 'ja' => '人'],
            '年产量' => ['zh_TW' => '年產量', 'en' => 'Annual output', 'es' => 'Producción anual', 'fr' => 'Production annuelle', 'de' => 'Jahresmenge', 'ja' => '年産量'],
            '精制品' => ['zh_TW' => '精製品', 'en' => 'Refined grades', 'es' => 'Grados refinados', 'fr' => 'Grades raffinés', 'de' => 'Raffinierte Qualitäten', 'ja' => '精製品'],
            '可到访' => ['zh_TW' => '可到訪', 'en' => 'Can visit', 'es' => 'Visitables', 'fr' => 'Visitables', 'de' => 'Besuchbar', 'ja' => '来店可'],
            '公开' => ['zh_TW' => '公開', 'en' => 'Public', 'es' => 'Público', 'fr' => 'Public', 'de' => 'Öffentlich', 'ja' => '公開'],
            '工作日回' => ['zh_TW' => '工作日回', 'en' => 'Weekday reply', 'es' => 'Respuesta laborable', 'fr' => 'Réponse en semaine', 'de' => 'Werktags', 'ja' => '平日返信'],
        ];
        $values = [
            '11 万吨' => ['zh_TW' => '11 萬噸', 'en' => '110,000 t', 'es' => '110.000 t', 'fr' => '110 000 t', 'de' => '110.000 t', 'ja' => '11万トン'],
            '2 万吨' => ['zh_TW' => '2 萬噸', 'en' => '20,000 t', 'es' => '20.000 t', 'fr' => '20 000 t', 'de' => '20.000 t', 'ja' => '2万トン'],
            '直营店' => ['zh_TW' => '直營店', 'en' => 'Shops', 'es' => 'Tiendas', 'fr' => 'Boutiques', 'de' => 'Läden', 'ja' => '直営店'],
            '工艺说明' => ['zh_TW' => '工藝說明', 'en' => 'Craft notes', 'es' => 'Oficio', 'fr' => 'Métier', 'de' => 'Handwerk', 'ja' => '工芸説明'],
            '合作来信' => ['zh_TW' => '合作來信', 'en' => 'Partner mail', 'es' => 'Correo socio', 'fr' => 'Mail partenaire', 'de' => 'Partnerpost', 'ja' => '協業メール'],
        ];

        $out = [];
        foreach ($stats as $row) {
            if (! is_array($row)) {
                continue;
            }
            $value = trim((string) ($row['value'] ?? ''));
            $label = trim((string) ($row['label'] ?? ''));
            if ($locale !== 'zh_CN') {
                $value = $values[$value][$locale] ?? $values[$value]['en'] ?? $value;
                $label = $labels[$label][$locale] ?? $labels[$label]['en'] ?? $label;
            }
            if ($value === '' && $label === '') {
                continue;
            }
            $out[] = ['value' => $value, 'label' => $label];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function channels(): array
    {
        return [
            ['title' => '首页', 'slug' => 'home', 'type' => 'home', 'target' => null, 'sort' => 1, 'is_visible' => true],
            ['title' => '关于我们', 'slug' => 'about', 'type' => 'page', 'target' => 'about', 'sort' => 2, 'is_visible' => true],
            ['title' => '产品中心', 'slug' => 'products', 'type' => 'products', 'target' => null, 'sort' => 3, 'is_visible' => true],
            ['title' => '可持续发展', 'slug' => 'sustainability', 'type' => 'page', 'target' => 'sustainability', 'sort' => 4, 'is_visible' => true],
            ['title' => '新闻中心', 'slug' => 'news', 'type' => 'news', 'target' => null, 'sort' => 5, 'is_visible' => true],
            ['title' => '加入我们', 'slug' => 'careers', 'type' => 'page', 'target' => 'careers', 'sort' => 6, 'is_visible' => true],
            ['title' => '联系我们', 'slug' => 'contact', 'type' => 'contact', 'target' => null, 'sort' => 7, 'is_visible' => true],
            ['title' => '案例', 'slug' => 'cases', 'type' => 'cases', 'target' => null, 'sort' => 90, 'is_visible' => false],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function pages(): array
    {
        return [
            [
                'title' => '专业的甘氨酸研发生产地',
                'slug' => 'home',
                'kind' => 'home',
                'excerpt' => '始于 1979。面向食品、医药、饲料与日化客户，持续把氨基酸原料做稳、做细。',
                'body' => '<p>我们把研发、生产和质量放在同一条公开说明里，方便合作方先看清能力，再决定是否来访或索样。</p>',
                'seo_title' => '东华金龙 · 甘氨酸研发生产',
                'seo_description' => '东华金龙官网演示：产品、质量与联系方式可在后台维护。',
                'sort' => 1,
            ],
            [
                'title' => '关于我们',
                'slug' => 'about',
                'kind' => 'about',
                'excerpt' => '食品添加剂与精细化工生产企业，公开介绍产能、标准与发展节点。',
                'body' => self::aboutBody(),
                'seo_title' => '关于东华金龙',
                'seo_description' => '公司介绍、标准认证与发展历程。',
                'sort' => 2,
            ],
            [
                'title' => '可持续发展',
                'slug' => 'sustainability',
                'kind' => 'custom',
                'excerpt' => '为人类更健康、为生活更美好而不懈努力。',
                'body' => self::sustainBody(),
                'seo_title' => '可持续发展',
                'seo_description' => '环保升级、智能制造与清洁能源的演示说明。',
                'sort' => 3,
            ],
            [
                'title' => '服务说明',
                'slug' => 'services',
                'kind' => 'custom',
                'excerpt' => '索样、验厂与日常沟通的合作方式。',
                'body' => '<p>合作前可先核对产品规格与用途。需要样品、验厂或资料时，请通过联系页留言，我们按事项回复。</p>',
                'seo_title' => '服务说明',
                'seo_description' => '索样、验厂与沟通方式。',
                'sort' => 4,
            ],
            [
                'title' => '加入我们',
                'slug' => 'careers',
                'kind' => 'custom',
                'excerpt' => '生产、质量、研发与职能岗位持续开放。投递后我们按岗位回复。',
                'body' => self::careersBody(),
                'seo_title' => '加入东华金龙',
                'seo_description' => '演示园区招聘岗位与投递方式。',
                'sort' => 5,
            ],
            ...OfficialPageCopy::extraSeedPages(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function articles(): array
    {
        return [
            ['title' => '建设项目环境影响评价公示', 'slug' => 'eia-notice', 'category' => '公示', 'excerpt' => '就扩建项目环境影响征求意见，公示期与查阅方式见正文。', 'days' => 2],
            ['title' => '安全生产月活动安排', 'slug' => 'safety-month', 'category' => '公司动态', 'excerpt' => '本月围绕隐患排查、应急演练和岗位培训展开。', 'days' => 8],
            ['title' => '清真管理政策说明', 'slug' => 'halal-policy', 'category' => '公示', 'excerpt' => '公开清真原料、生产与仓储的管理要求，便于客户查阅。', 'days' => 16],
            ['title' => '质量与安全专项培训', 'slug' => 'quality-training', 'category' => '公司动态', 'excerpt' => '组织质检、仓储和班组人员完成当期培训。', 'days' => 24],
            ['title' => '接待客户参观与技术交流', 'slug' => 'visit-exchange', 'category' => '公司动态', 'excerpt' => '来访团队参观公开区域，并就规格与交付交换意见。', 'days' => 33],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function categories(): array
    {
        return [
            ['title' => '甘氨酸', 'slug' => 'glycine', 'excerpt' => '工业、食品、医药与饲料用途的氨基乙酸系列。', 'sort' => 1],
            ['title' => '医药中间体', 'slug' => 'intermediates', 'excerpt' => '海因及甘氨酸衍生中间体。', 'sort' => 2],
            ['title' => '甘氨酸微量元素螯合物', 'slug' => 'chelates', 'excerpt' => '镁、锌、亚铁、钙、铜、锰等螯合与络合产品。', 'sort' => 3],
            ['title' => '甘氨酸衍生物', 'slug' => 'derivatives', 'excerpt' => '甘氨酸钠、甘氨酸硼等衍生品种。', 'sort' => 4],
            ['title' => '其他产品', 'slug' => 'others', 'excerpt' => '配套无机盐与添加剂品种。', 'sort' => 5],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function products(): array
    {
        $rows = [
            ['glycine', 'glycine-industrial', '工业用氨基乙酸', '用于工业合成与下游加工的甘氨酸。', "用途：工业合成\n形态：结晶粉末\n咨询索样", true, 1],
            ['glycine', 'glycine-food', '食品添加剂用甘氨酸', '面向食品加工的氨基酸原料，规格可按用途沟通。', "用途：食品添加剂\n关注指标：含量与杂质\n可提供资料目录", true, 2],
            ['glycine', 'glycine-pharma', '医药领域用甘氨酸', '供医药相关客户评估的甘氨酸品种。', "用途：医药领域\n资料：规格说明\n批次可追溯", false, 3],
            ['glycine', 'glycine-feed', '饲料添加剂用甘氨酸', '用于饲料配方的氨基酸原料。', "用途：饲料添加\n包装：按合同\n支持索样", false, 4],
            ['intermediates', 'hydantoin', '海因（乙内酰脲）', '常用医药中间体，可供下游合成评估。', "品类：医药中间体\n形态：结晶\n按需提供规格", true, 5],
            ['intermediates', 'sodium-glycinate-carbonate', '一甘氨酸钠碳酸盐', '亦称 N-羧基甘氨酸二钠，用于相关合成路线。', "别名：N-羧基甘氨酸二钠\n用途：中间体\n详情见咨询", false, 6],
            ['intermediates', 'disodium-glycinate-carbonate', '二甘氨酸钠碳酸盐', '甘氨酸衍生中间体，供配方与合成客户选用。', "品类：中间体\n包装按订单\n可索取资料", false, 7],
            ['intermediates', 'benzylidene-hydantoin', '5-亚苄基海因', '海因系列下游品种。', "品类：中间体\n用途：合成评估\n支持技术沟通", false, 8],
            ['chelates', 'chelate-magnesium', '甘氨酸镁', '微量元素螯合系列中的镁品种。', "元素：镁\n用途：营养强化相关\n规格可询", true, 9],
            ['chelates', 'chelate-zinc', '甘氨酸锌', '微量元素螯合系列中的锌品种。', "元素：锌\n形态：粉末\n可索样", false, 10],
            ['chelates', 'chelate-ferrous', '甘氨酸亚铁', '亚铁螯合品种，供配方客户评估。', "元素：亚铁\n关注稳定性\n资料可询", false, 11],
            ['chelates', 'chelate-calcium', '甘氨酸钙', '钙源螯合品种。', "元素：钙\n用途：配方添加\n包装按合同", false, 12],
            ['chelates', 'chelate-iron-complex', '甘氨酸铁络合物', '铁络合品种，与亚铁规格分开维护。', "元素：铁\n品类：络合物\n详情见规格", false, 13],
            ['chelates', 'chelate-copper', '甘氨酸铜', '铜螯合品种。', "元素：铜\n用途：微量元素\n可咨询包装", false, 14],
            ['chelates', 'chelate-manganese', '甘氨酸锰', '锰螯合品种。', "元素：锰\n形态：粉末\n支持索样", false, 15],
            ['derivatives', 'sodium-glycinate', '甘氨酸钠', '甘氨酸衍生品种。', "品类：衍生物\n用途：下游加工\n规格可询", false, 16],
            ['derivatives', 'boron-glycine', '甘氨酸硼', '甘氨酸衍生品种。', "品类：衍生物\n资料目录可询\n不提供在线下单", false, 17],
            ['others', 'ammonium-chloride', '氯化铵', '配套无机盐品种。', "品类：其他产品\n用途：工业配套\n按合同供货说明", false, 18],
            ['others', 'betaine-hcl', '盐酸甜菜碱', '配套添加剂品种。', "品类：其他产品\n用途：配方评估\n可留言咨询", false, 19],
        ];

        $out = [];
        foreach ($rows as [$category, $slug, $title, $excerpt, $specs, $featured, $sort]) {
            $out[] = [
                'category' => $category,
                'slug' => $slug,
                'title' => $title,
                'excerpt' => $excerpt,
                'body' => '<p>'.$excerpt.'</p><p>本页为官网演示资料，应用领域与规格可在后台继续修改。前台仅作展示与咨询，不提供下单。</p>',
                'specs' => $specs,
                'is_featured' => $featured,
                'sort' => $sort,
            ];
        }

        return $out;
    }

    public static function aboutBody(): string
    {
        return '<p>东华金龙扎根演示园区，主营食品添加剂与精细化工。公开介绍侧重研发生产、质量体系和可核验的经营数据，方便客户在来访前建立基本判断。</p>'
            .'<p>产品线覆盖甘氨酸及其螯合物、医药中间体、化妆品原料和饲料添加剂。质量工作围绕原料、过程与出厂检验展开，批次资料可按约定提供。</p>';
    }

    public static function careersBody(): string
    {
        return '<p>我们欢迎把质量、安全和协作放在日常工作里的同事。以下岗位为演示信息，可在后台页面中继续改写。投递请在本页留言，或通过联系页说明意向岗位。</p>';
    }

    /**
     * @return list<array{code: string, title: string, note: string}>
     */
    public static function certs(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $rows = [
            'zh_TW' => [
                ['ISO 9001', '質量管理體系', '過程與出廠檢驗按體系文件執行。'],
                ['ISO 14001', '環境管理體系', '排放與廢棄物按公開要求管理。'],
                ['HALAL / KOSHER', '飲食合規', '原料、生產與倉儲分開說明。'],
                ['GMP 對照', '規格溝通', '可按用途對照常見藥典與食品標準。'],
            ],
            'en' => [
                ['ISO 9001', 'Quality system', 'Incoming, in-process and outgoing checks follow documented procedures.'],
                ['ISO 14001', 'Environmental system', 'Emissions and waste are managed against published rules.'],
                ['HALAL / KOSHER', 'Dietary compliance', 'Raw materials, production and storage are described separately.'],
                ['GMP notes', 'Spec talks', 'Specs can be discussed against common pharmacopeia and food standards.'],
            ],
            'es' => [
                ['ISO 9001', 'Sistema de calidad', 'Los controles siguen procedimientos documentados.'],
                ['ISO 14001', 'Sistema ambiental', 'Emisiones y residuos se gestionan según normas publicadas.'],
                ['HALAL / KOSHER', 'Cumplimiento dietético', 'Materias, producción y almacén se explican por separado.'],
                ['Notas GMP', 'Especificaciones', 'Las specs pueden contrastarse con farmacopeas y normas alimentarias.'],
            ],
            'fr' => [
                ['ISO 9001', 'Système qualité', 'Les contrôles suivent des procédures écrites.'],
                ['ISO 14001', 'Système environnemental', 'Émissions et déchets suivent des règles publiées.'],
                ['HALAL / KOSHER', 'Conformité alimentaire', 'Matières, production et stockage sont décrits séparément.'],
                ['Notes GMP', 'Spécifications', 'Les specs peuvent être discutées selon les pharmacopées et normes alimentaires.'],
            ],
            'de' => [
                ['ISO 9001', 'Qualitätssystem', 'Prüfungen folgen dokumentierten Abläufen.'],
                ['ISO 14001', 'Umweltsystem', 'Emissionen und Abfälle folgen veröffentlichten Regeln.'],
                ['HALAL / KOSHER', 'Ernährungsvorgaben', 'Rohstoffe, Produktion und Lager werden getrennt beschrieben.'],
                ['GMP-Hinweise', 'Spezifikationen', 'Specs lassen sich an Arzneibücher und Lebensmittelstandards anlehnen.'],
            ],
            'ja' => [
                ['ISO 9001', '品質マネジメント', '受入・工程・出荷検査は文書手順に沿います。'],
                ['ISO 14001', '環境マネジメント', '排出と廃棄物は公開ルールで管理します。'],
                ['HALAL / KOSHER', '食事適合', '原料、生産、保管を分けて説明します。'],
                ['GMP 対照', '仕様の相談', '用途に応じて一般的な薬局方や食品規格と対照できます。'],
            ],
        ];

        $fallback = [
            ['ISO 9001', '质量管理体系', '过程与出厂检验按体系文件执行。'],
            ['ISO 14001', '环境管理体系', '排放与废弃物按公开要求管理。'],
            ['HALAL / KOSHER', '饮食合规', '原料、生产与仓储分开说明。'],
            ['GMP 对照', '规格沟通', '可按用途对照常见药典与食品标准。'],
        ];

        $picked = self::localeRows($rows, $fallback, $locale);
        $out = [];
        foreach ($picked as [$code, $title, $note]) {
            $out[] = ['code' => $code, 'title' => $title, 'note' => $note];
        }

        return $out;
    }

    /**
     * @return list<array{year: string, text: string}>
     */
    public static function timeline(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $rows = [
            'zh_TW' => [
                ['1979', '建廠起步，開始氨基酸相關生產。'],
                ['2000', '公司成立，經營主體與對外合作逐步規範。'],
                ['2009', '園區一期投入使用，產能與配套完善。'],
                ['2015', '精製車間建成，提升精製與分級能力。'],
                ['2019', '走過四十週年，繼續擴充質量與研發投入。'],
                ['2022', '推進智慧工廠，把關鍵工序納入可追溯管理。'],
            ],
            'en' => [
                ['1979', 'The plant started amino-acid related production.'],
                ['2000', 'The company was established and cooperation became more formal.'],
                ['2009', 'Phase one of the park went into use.'],
                ['2015', 'The refined-products workshop was completed.'],
                ['2019', 'The fortieth year, with continued quality and R&D investment.'],
                ['2022', 'Key plant steps moved into traceable control.'],
            ],
            'es' => [
                ['1979', 'Arranque de la planta y producción de aminoácidos.'],
                ['2000', 'Constitución de la empresa.'],
                ['2009', 'Puesta en marcha de la primera fase del parque.'],
                ['2015', 'Taller de productos refinados.'],
                ['2019', 'Cuarenta aniversario.'],
                ['2022', 'Pasos clave de planta bajo control trazable.'],
            ],
            'fr' => [
                ['1979', 'Démarrage de l’usine et production liée aux acides aminés.'],
                ['2000', 'Création de la société.'],
                ['2009', 'Mise en service de la première phase du parc.'],
                ['2015', 'Atelier de produits raffinés.'],
                ['2019', 'Quarantième année.'],
                ['2022', 'Étapes clés de l’usine sous suivi traçable.'],
            ],
            'de' => [
                ['1979', 'Werksstart und aminosäurebezogene Produktion.'],
                ['2000', 'Gründung der Gesellschaft.'],
                ['2009', 'Erste Parkphase in Betrieb.'],
                ['2015', 'Werkstatt für raffinierte Qualitäten.'],
                ['2019', 'Vierzig Jahre.'],
                ['2022', 'Kernschritte der Anlage nachverfolgbar.'],
            ],
            'ja' => [
                ['1979', '工場を立ち上げ、アミノ酸関連の生産を開始。'],
                ['2000', '会社を設立。'],
                ['2009', '園区一期が稼働。'],
                ['2015', '精製品工場が完成。'],
                ['2019', '創業四十周年。'],
                ['2022', '重要工程を追跡可能な管理へ。'],
            ],
        ];

        $fallback = [
            ['1979', '建厂起步，开始氨基酸相关生产。'],
            ['2000', '公司成立，经营主体与对外合作逐步规范。'],
            ['2009', '园区一期投入使用，产能与配套完善。'],
            ['2015', '精制品车间建成，提升精制与分级能力。'],
            ['2019', '走过四十周年，继续扩充质量与研发投入。'],
            ['2022', '推进智慧工厂，把关键工序纳入可追溯管理。'],
        ];

        $picked = self::localeRows($rows, $fallback, $locale);
        $out = [];
        foreach ($picked as [$year, $text]) {
            $out[] = ['year' => $year, 'text' => $text];
        }

        return $out;
    }

    /**
     * @return list<array{title: string, dept: string, type: string, note: string}>
     */
    public static function jobs(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $rows = [
            'zh_TW' => [
                ['生產操作員', '生產', '全職', '按崗位規程完成配料、巡檢與記錄。'],
                ['質量檢驗員', '質量', '全職', '負責來料、過程與出廠檢驗。'],
                ['工藝工程師', '研發', '全職', '跟進工藝穩定與批次偏差分析。'],
                ['客戶協調', '銷售支持', '全職', '接待諮詢、索樣與資料溝通。'],
            ],
            'en' => [
                ['Production operator', 'Production', 'Full time', 'Follow batch steps, checks and records.'],
                ['QC inspector', 'Quality', 'Full time', 'Incoming, in-process and outgoing tests.'],
                ['Process engineer', 'R&D', 'Full time', 'Keep processes stable and review batch drift.'],
                ['Customer coordinator', 'Sales support', 'Full time', 'Handle inquiries, samples and documents.'],
            ],
            'es' => [
                ['Operario de producción', 'Producción', 'Jornada completa', 'Sigue pasos, controles y registros.'],
                ['Inspector de calidad', 'Calidad', 'Jornada completa', 'Ensayos de entrada, proceso y salida.'],
                ['Ingeniero de proceso', 'I+D', 'Jornada completa', 'Mantiene el proceso estable.'],
                ['Coordinación de clientes', 'Soporte comercial', 'Jornada completa', 'Consultas, muestras y documentos.'],
            ],
            'fr' => [
                ['Opérateur de production', 'Production', 'Temps plein', 'Suit les étapes, contrôles et relevés.'],
                ['Contrôleur qualité', 'Qualité', 'Temps plein', 'Essais d’entrée, de process et de sortie.'],
                ['Ingénieur process', 'R&D', 'Temps plein', 'Stabilise le procédé et analyse les écarts.'],
                ['Coordination clients', 'Support commercial', 'Temps plein', 'Demandes, échantillons et dossiers.'],
            ],
            'de' => [
                ['Produktionsmitarbeiter', 'Produktion', 'Vollzeit', 'Folgt Schritten, Prüfungen und Aufzeichnungen.'],
                ['Qualitätsprüfer', 'Qualität', 'Vollzeit', 'Eingangs-, Prozess- und Ausgangsprüfung.'],
                ['Prozessingenieur', 'Entwicklung', 'Vollzeit', 'Hält Prozesse stabil und prüft Abweichungen.'],
                ['Kundenkoordination', 'Vertrieb', 'Vollzeit', 'Anfragen, Muster und Unterlagen.'],
            ],
            'ja' => [
                ['製造オペレーター', '生産', '正社員', '手順に沿って配合、巡回、記録を行います。'],
                ['品質検査員', '品質', '正社員', '受入、工程、出荷の検査を担当します。'],
                ['工程エンジニア', '研究開発', '正社員', '工程の安定とロット差の分析を担当します。'],
                ['顧客コーディネーター', '営業支援', '正社員', '問い合わせ、サンプル、資料対応を行います。'],
            ],
        ];

        $fallback = [
            ['生产操作员', '生产', '全职', '按岗位规程完成配料、巡检与记录。'],
            ['质量检验员', '质量', '全职', '负责来料、过程与出厂检验。'],
            ['工艺工程师', '研发', '全职', '跟进工艺稳定与批次偏差分析。'],
            ['客户协调', '销售支持', '全职', '接待咨询、索样与资料沟通。'],
        ];

        $picked = self::localeRows($rows, $fallback, $locale);
        $out = [];
        foreach ($picked as [$title, $dept, $type, $note]) {
            $out[] = ['title' => $title, 'dept' => $dept, 'type' => $type, 'note' => $note];
        }

        return $out;
    }

    public static function sustainBody(): string
    {
        return '<p>我们把可持续发展写成可检查的日常工作：减少排放、稳住质量、节约能源，而不是停留在口号。</p>'
            .'<h2>环保升级</h2><p>持续改造废水、废气与固废环节，公开项目进展，接受监管与客户问询。</p>'
            .'<h2>智能制造</h2><p>关键工序逐步接入数据采集与批次追溯，减少口头交接带来的偏差。</p>'
            .'<h2>清洁能源</h2><p>评估并推进清洁能源使用，把能耗指标纳入工厂运行记录。</p>';
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function channelI18n(): array
    {
        return [
            'home' => self::titles('首页', '首頁', 'Home', 'Inicio', 'Accueil', 'Startseite', 'ホーム'),
            'about' => self::titles('关于我们', '關於我們', 'About us', 'Sobre nosotros', 'À propos', 'Über uns', '私たちについて'),
            'products' => self::titles('产品中心', '產品中心', 'Products', 'Productos', 'Produits', 'Produkte', '製品情報'),
            'sustainability' => self::titles('可持续发展', '可持續發展', 'Sustainability', 'Sostenibilidad', 'Développement durable', 'Nachhaltigkeit', '持続可能性'),
            'news' => self::titles('新闻中心', '新聞中心', 'News', 'Noticias', 'Actualités', 'News', 'ニュース'),
            'careers' => self::titles('加入我们', '加入我們', 'Careers', 'Empleo', 'Carrières', 'Karriere', '採用情報'),
            'contact' => self::titles('联系我们', '聯繫我們', 'Contact', 'Contacto', 'Contact', 'Kontakt', 'お問い合わせ'),
            'cases' => self::titles('案例', '案例', 'Cases', 'Casos', 'Réalisations', 'Referenzen', '事例'),
        ];
    }

    /**
     * @param  list<string>  $titles
     * @return array<string, array{title: string}>
     */
    public static function titles(string $zh, string $tw, string $en, string $es, string $fr, string $de, string $ja): array
    {
        return [
            'zh_CN' => ['title' => $zh],
            'zh_TW' => ['title' => $tw],
            'en' => ['title' => $en],
            'es' => ['title' => $es],
            'fr' => ['title' => $fr],
            'de' => ['title' => $de],
            'ja' => ['title' => $ja],
        ];
    }
}
