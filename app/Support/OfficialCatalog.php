<?php

namespace App\Support;

/**
 * 官网默认演示目录：制造型化工企业结构。品牌、地址与联系方式均为虚构演示信息。
 */
final class OfficialCatalog
{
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
            ['title' => '联系我们', 'slug' => 'contact', 'type' => 'contact', 'target' => null, 'sort' => 6, 'is_visible' => true],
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
            .'<p>产品线覆盖甘氨酸及其螯合物、医药中间体、化妆品原料和饲料添加剂。质量工作围绕原料、过程与出厂检验展开，批次资料可按约定提供。</p>'
            .'<h2>标准与认证</h2>'
            .'<p>公司参与多项行业与食品安全国家标准的制修订讨论。产品规格可对照 GMP，以及 FCC、USP、BP、EP 等常见标准进行沟通。体系与合规方面，公开说明涵盖 ISO、BRC、HALAL、KOSHER、REACH 等客户常查项目，具体证书以当期有效文本为准。</p>'
            .'<h2>发展历程</h2>'
            .'<ul>'
            .'<li>1979 年：建厂起步，开始氨基酸相关生产。</li>'
            .'<li>2000 年：公司成立，经营主体与对外合作逐步规范。</li>'
            .'<li>2009 年：园区一期投入使用，产能与配套完善。</li>'
            .'<li>2015 年：精制品车间建成，提升精制与分级能力。</li>'
            .'<li>2019 年：走过四十周年，继续扩充质量与研发投入。</li>'
            .'<li>2022 年：推进智慧工厂，把关键工序纳入可追溯管理。</li>'
            .'</ul>';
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
