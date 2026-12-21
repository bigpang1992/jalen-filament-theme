<?php

namespace App\Support;

/**
 * 落地页演示区块与配图。后台仍可改文案和路径。
 */
final class LandingDemo
{
    /**
     * @return array<string, mixed>
     */
    public static function page(string $slug): array
    {
        return match ($slug) {
            'event' => self::eventPage(),
            'visit' => self::visitPage(),
            default => self::trialPage(),
        };
    }

    public static function skinForSlug(string $slug): string
    {
        return match ($slug) {
            'event' => 'landing-event',
            'visit' => 'landing-booking',
            default => 'landing-trial',
        };
    }

    /**
     * @param  array<string, mixed>  $blocks
     * @return array<string, mixed>
     */
    public static function enrich(array $blocks, ?string $skin): array
    {
        $pack = self::packForSkin($skin);
        $hero = is_array($blocks['hero'] ?? null) ? $blocks['hero'] : [];
        $packHero = is_array($pack['hero'] ?? null) ? $pack['hero'] : [];

        foreach (['image', 'video'] as $media) {
            if (! filled($hero[$media] ?? null) && filled($packHero[$media] ?? null)) {
                $hero[$media] = $packHero[$media];
            }
        }
        $blocks['hero'] = $hero;

        foreach (['stats', 'process_title', 'process', 'cases_title', 'cases', 'faq_title', 'faq', 'gallery_title', 'gallery'] as $key) {
            if (self::blank($blocks[$key] ?? null) && ! self::blank($pack[$key] ?? null)) {
                $blocks[$key] = $pack[$key];
            }
        }

        $features = is_array($blocks['features'] ?? null) ? $blocks['features'] : [];
        $packFeatures = is_array($pack['features'] ?? null) ? $pack['features'] : [];
        foreach ($features as $i => $feature) {
            if (! is_array($feature)) {
                continue;
            }
            if (! filled($feature['image'] ?? null) && filled($packFeatures[$i]['image'] ?? null)) {
                $features[$i]['image'] = $packFeatures[$i]['image'];
            }
        }
        $blocks['features'] = $features;

        return $blocks;
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $translated
     * @return array<string, mixed>
     */
    public static function mergeMedia(array $base, array $translated): array
    {
        $baseHero = is_array($base['hero'] ?? null) ? $base['hero'] : [];
        $hero = is_array($translated['hero'] ?? null) ? $translated['hero'] : [];
        foreach (['image', 'video'] as $media) {
            if (! filled($hero[$media] ?? null) && filled($baseHero[$media] ?? null)) {
                $hero[$media] = $baseHero[$media];
            }
        }
        if ($hero !== []) {
            $translated['hero'] = $hero;
        }

        $locale = FrontLocale::normalize(app()->getLocale());
        $fillFromBase = in_array($locale, ['zh_CN', 'zh_TW'], true);

        foreach (['features', 'cases', 'gallery'] as $listKey) {
            $baseList = is_array($base[$listKey] ?? null) ? $base[$listKey] : [];
            $list = is_array($translated[$listKey] ?? null) ? $translated[$listKey] : [];
            foreach ($list as $i => $item) {
                if (! is_array($item)) {
                    continue;
                }
                if (! filled($item['image'] ?? null) && filled($baseList[$i]['image'] ?? null)) {
                    $list[$i]['image'] = $baseList[$i]['image'];
                }
            }
            if ($list !== []) {
                $translated[$listKey] = $list;
            } elseif ($fillFromBase && $baseList !== [] && ! isset($translated[$listKey])) {
                $translated[$listKey] = $baseList;
            }
        }

        foreach (['stats', 'process', 'faq', 'process_title', 'cases_title', 'faq_title', 'gallery_title'] as $key) {
            if ($fillFromBase && self::blank($translated[$key] ?? null) && ! self::blank($base[$key] ?? null)) {
                $translated[$key] = $base[$key];
            }
        }

        return $translated;
    }

    /**
     * @return array<string, mixed>
     */
    public static function packForSkin(?string $skin): array
    {
        $slug = match ($skin) {
            'landing-event' => 'event',
            'landing-booking' => 'visit',
            'landing-course' => 'course',
            'landing-demo' => 'demo',
            'landing-webinar' => 'webinar',
            'landing-download' => 'download',
            'landing-launch' => 'launch',
            default => 'trial',
        };

        return self::blocksFor($slug);
    }

    /**
     * @return array<string, mixed>
     */
    public static function blocksFor(string $slug): array
    {
        return match ($slug) {
            'event' => self::eventBlocks(),
            'visit' => self::visitBlocks(),
            'course' => self::courseBlocks(),
            'demo' => self::demoBlocks(),
            'webinar' => self::webinarBlocks(),
            'download' => self::downloadBlocks(),
            'launch' => self::launchBlocks(),
            default => self::trialBlocks(),
        };
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function i18n(string $slug): array
    {
        $pages = [
            'trial' => [
                'titles' => ['产品试用落地页', '產品試用到達頁', 'Product trial landing', 'Landing de prueba', 'Landing d’essai produit', 'Produkt-Test-Landing', '製品トライアル到達ページ'],
                'zh_TW' => self::trialLocale('zh_TW'),
                'en' => self::trialLocale('en'),
                'es' => self::trialLocale('es'),
                'fr' => self::trialLocale('fr'),
                'de' => self::trialLocale('de'),
                'ja' => self::trialLocale('ja'),
            ],
            'event' => [
                'titles' => ['活动报名落地页', '活動報名到達頁', 'Event signup landing', 'Landing de inscripción', 'Landing d’inscription', 'Event-Anmeldung', 'イベント申込ページ'],
                'zh_TW' => self::eventLocale('zh_TW'),
                'en' => self::eventLocale('en'),
                'es' => self::eventLocale('es'),
                'fr' => self::eventLocale('fr'),
                'de' => self::eventLocale('de'),
                'ja' => self::eventLocale('ja'),
            ],
            'visit' => [
                'titles' => ['到店预约落地页', '到店預約到達頁', 'Visit booking landing', 'Landing de reserva', 'Landing de réservation', 'Besuchsreservierung', '来店予約ページ'],
                'zh_TW' => self::visitLocale('zh_TW'),
                'en' => self::visitLocale('en'),
                'es' => self::visitLocale('es'),
                'fr' => self::visitLocale('fr'),
                'de' => self::visitLocale('de'),
                'ja' => self::visitLocale('ja'),
            ],
        ];

        $row = $pages[$slug] ?? $pages['trial'];
        $codes = ['zh_CN', 'zh_TW', 'en', 'es', 'fr', 'de', 'ja'];
        $out = [];
        $zhBlocks = self::blocksFor($slug === 'visit' || $slug === 'event' ? $slug : 'trial');

        foreach ($codes as $i => $code) {
            $payload = $code === 'zh_CN' ? ['blocks' => $zhBlocks] : ($row[$code] ?? $row['en'] ?? ['blocks' => $zhBlocks]);
            $payload['title'] = $row['titles'][$i];
            $payload['seo_title'] = $row['titles'][$i];
            $hero = is_array($payload['blocks']['hero'] ?? null) ? $payload['blocks']['hero'] : [];
            $payload['seo_description'] = (string) ($hero['lead'] ?? '');
            $out[$code] = $payload;
        }

        return $out;
    }

    private static function blank(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    /** @return array<string, mixed> */
    private static function trialPage(): array
    {
        return [
            'title' => '产品试用落地页',
            'slug' => 'trial',
            'skin' => 'landing-trial',
            'seo_title' => '产品试用落地页',
            'seo_description' => '填写表单后线索进入后台，销售可标记已处理。',
            'blocks' => self::trialBlocks(),
        ];
    }

    /** @return array<string, mixed> */
    private static function eventPage(): array
    {
        return [
            'title' => '活动报名落地页',
            'slug' => 'event',
            'skin' => 'landing-event',
            'seo_title' => '活动报名落地页',
            'seo_description' => '名额有限，提交报名后我们短信确认。',
            'blocks' => self::eventBlocks(),
        ];
    }

    /** @return array<string, mixed> */
    private static function visitPage(): array
    {
        return [
            'title' => '到店预约落地页',
            'slug' => 'visit',
            'skin' => 'landing-booking',
            'seo_title' => '到店预约落地页',
            'seo_description' => '告诉我们人数与时段，店员会回电确认。',
            'blocks' => self::visitBlocks(),
        ];
    }

    /** @return array<string, mixed> */
    private static function trialBlocks(): array
    {
        return [
            'hero' => [
                'kicker' => '产品试用',
                'headline' => '留下需求，我们安排一次演示',
                'lead' => '澄观把开通、流程演示和退出规则写在同一页。提交表单后线索进入后台，销售按你的场景准备环境，而不是先念功能清单。',
                'cta_primary' => '申请试用',
                'cta_secondary' => '了解方案',
                'image' => 'images/landing/hero-trial.jpg',
                'video' => 'videos/landing/hero-trial.mp4',
            ],
            'stats' => [
                ['value' => '14 天', 'label' => '试用窗口'],
                ['value' => '1 个工作日', 'label' => '开通联系'],
                ['value' => '可随时停', 'label' => '不捆绑年框'],
                ['value' => '虚构演示', 'label' => '澄观团队陪跑'],
            ],
            'features_title' => '为什么现在试用',
            'features' => [
                ['title' => '开通快', 'text' => '提交后一个工作日内联系，按你留下的场景准备演示环境。', 'image' => 'images/landing/feature-onboard.jpg'],
                ['title' => '场景清', 'text' => '对着你的业务流程走一遍，把卡点摊开，而不是逐条念菜单。', 'image' => 'images/landing/feature-workflow.jpg'],
                ['title' => '可退出', 'text' => '试用结束前随时停止，演示账号与资料可按约定清理。', 'image' => 'images/landing/feature-flex.jpg'],
            ],
            'process_title' => '试用怎么走',
            'process' => [
                ['title' => '提交需求', 'text' => '留下姓名、电话和当前卡点。'],
                ['title' => '确认场景', 'text' => '销售用十分钟对齐角色与目标。'],
                ['title' => '开通演示', 'text' => '按流程准备账号与样例数据。'],
                ['title' => '复盘决定', 'text' => '试用结束前一起看是否继续。'],
            ],
            'gallery_title' => '现场与协作',
            'gallery' => [
                ['image' => 'images/landing/scene-team.jpg', 'caption' => '实施同事在会议室对齐流程'],
                ['image' => 'images/landing/scene-support.jpg', 'caption' => '支持席位处理开通问题'],
                ['image' => 'images/landing/scene-floor.jpg', 'caption' => '交付现场核对上线清单'],
            ],
            'cases_title' => '客户怎么说',
            'cases' => [
                ['title' => '制造运营', 'text' => '以前演示对不上车间节奏。这次按工单流转走了一遍，采购当场能判断要不要继续。', 'name' => '林夏', 'role' => '澄川制造 · 运营负责人', 'image' => 'images/landing/portrait-lin.jpg'],
                ['title' => '区域销售', 'text' => '开通当天就能按我们的客户分层演示，没有先堆功能截图。', 'name' => '陈予', 'role' => '北渚贸易 · 销售经理', 'image' => 'images/landing/portrait-chen.jpg'],
                ['title' => '信息化', 'text' => '试用结束可以停，权限和样例数据按约定收回，方便内部汇报。', 'name' => '周衡', 'role' => '青浦服务 · 信息化主管', 'image' => 'images/landing/portrait-zhou.jpg'],
            ],
            'faq_title' => '常见问题',
            'faq' => [
                ['q' => '试用要准备什么？', 'a' => '准备一个真实流程和一位对接人即可。账号与样例数据由我们按场景开通。'],
                ['q' => '会不会自动续费？', 'a' => '演示站不接真实扣款。试用结束前可停止，不捆绑年框。'],
                ['q' => '多久能看到环境？', 'a' => '工作日提交后，通常一个工作日内联系并约定开通时间。'],
                ['q' => '资料存在哪里？', 'a' => '表单线索进入后台「落地页 → 线索」，销售可标记已处理。'],
            ],
            'form' => ['enabled' => true, 'title' => '留下联系方式'],
            'cta' => ['band' => '留下需求，我们安排一次演示', 'button' => '申请试用'],
        ];
    }

    /** @return array<string, mixed> */
    private static function eventBlocks(): array
    {
        return [
            'hero' => [
                'kicker' => '线下分享',
                'headline' => '预留下一场的席位',
                'lead' => '前沿分享会把时间、议程和报名放在同一页。名额有限，提交后短信确认，不做企业介绍站。',
                'cta_primary' => '立即报名',
                'cta_secondary' => '查看议程',
                'image' => 'images/landing/hero-event.jpg',
            ],
            'stats' => [
                ['value' => '半天', 'label' => '会期'],
                ['value' => '80 席', 'label' => '名额'],
                ['value' => '短信确认', 'label' => '报名'],
                ['value' => '示例会场', 'label' => '城东演示中心'],
            ],
            'features_title' => '你将听到',
            'features' => [
                ['title' => '实践复盘', 'text' => '从选题到上线的真实节奏，含一次失败复盘。', 'image' => 'images/landing/event-talk.jpg'],
                ['title' => '现场问答', 'text' => '把卡点摊开讲，会后把未答完的问题书面补充。', 'image' => 'images/landing/event-qa.jpg'],
                ['title' => '资料包', 'text' => '会后发送讲义、清单和议程回顾。', 'image' => 'images/landing/event-pack.jpg'],
            ],
            'process_title' => '当天怎么走',
            'process' => [
                ['title' => '签到', 'text' => '凭短信在一楼领取席卡。'],
                ['title' => '主题分享', 'text' => '两段实践复盘，中间休息。'],
                ['title' => '圆桌问答', 'text' => '把现场问题摊开讨论。'],
                ['title' => '资料发送', 'text' => '会后把讲义发到报名邮箱。'],
            ],
            'gallery_title' => '会场气氛',
            'gallery' => [
                ['image' => 'images/landing/hero-event.jpg', 'caption' => '主会场灯光与席位'],
                ['image' => 'images/landing/event-talk.jpg', 'caption' => '讲者与听众交流'],
                ['image' => 'images/landing/scene-team.jpg', 'caption' => '会后小组讨论'],
            ],
            'cases_title' => '往期反馈',
            'cases' => [
                ['title' => '节奏清楚', 'text' => '不是概念堆砌，能对照自己团队的上线节奏。', 'name' => '沈南', 'role' => '上期听众 · 产品经理', 'image' => 'images/landing/portrait-chen.jpg'],
                ['title' => '问答够用', 'text' => '现场把权限和备份的坑讲完，回去就能改检查清单。', 'name' => '韩秋', 'role' => '上期听众 · 实施顾问', 'image' => 'images/landing/portrait-lin.jpg'],
                ['title' => '资料可复用', 'text' => '讲义第二天到邮箱，内部可以直接转发。', 'name' => '顾舟', 'role' => '上期听众 · 运营', 'image' => 'images/landing/portrait-zhou.jpg'],
            ],
            'faq_title' => '报名须知',
            'faq' => [
                ['q' => '如何确认席位？', 'a' => '提交姓名与手机后，工作人员短信确认。未收到请查看拦截信箱。'],
                ['q' => '可以改期吗？', 'a' => '开场前一天可联系改到下一场，席位不保留给未确认报名。'],
                ['q' => '地点在哪？', 'a' => '演示地址：示例市城东演示中心 2 层报告厅。到场请预留安检时间。'],
            ],
            'form' => ['enabled' => true, 'title' => '留下联系方式'],
            'cta' => ['band' => '预留下一场的席位', 'button' => '立即报名'],
        ];
    }

    /** @return array<string, mixed> */
    private static function visitBlocks(): array
    {
        return [
            'hero' => [
                'kicker' => '到店预约',
                'headline' => '先留位，到店少排队',
                'lead' => '邻里小馆请你先留下人数与时段。店员回电确认后再出门。演示地址：示例市街心巷 6 号。',
                'cta_primary' => '提交预约',
                'cta_secondary' => '看地址',
                'image' => 'images/landing/hero-booking.jpg',
            ],
            'stats' => [
                ['value' => '回电确认', 'label' => '不自动占座'],
                ['value' => '午市可约', 'label' => '工作日当天'],
                ['value' => '周末包间', 'label' => '建议提前'],
                ['value' => '示例巷口', 'label' => '虚构门店'],
            ],
            'features_title' => '预约须知',
            'features' => [
                ['title' => '午市', 'text' => '工作日 11:30–13:30，适合简餐与短会。', 'image' => 'images/landing/booking-lunch.jpg'],
                ['title' => '晚市', 'text' => '建议提前一天提交，热门时段回电较慢。', 'image' => 'images/landing/booking-dinner.jpg'],
                ['title' => '包间', 'text' => '周末请尽早留位，到店以回电确认为准。', 'image' => 'images/landing/booking-room.jpg'],
            ],
            'process_title' => '预约步骤',
            'process' => [
                ['title' => '选时段', 'text' => '写下日期、人数和午市或晚市。'],
                ['title' => '留电话', 'text' => '店员按号码回电，不会先发营销短信。'],
                ['title' => '确认留位', 'text' => '确认后再出门，避免空跑。'],
                ['title' => '到店入座', 'text' => '报姓名即可，迟到超过二十分钟需再确认。'],
            ],
            'gallery_title' => '店内一角',
            'gallery' => [
                ['image' => 'images/landing/hero-booking.jpg', 'caption' => '靠窗两人桌'],
                ['image' => 'images/landing/booking-dinner.jpg', 'caption' => '晚市灯光'],
                ['image' => 'images/landing/booking-room.jpg', 'caption' => '包间圆桌'],
            ],
            'cases_title' => '食客留言',
            'cases' => [
                ['title' => '少排队', 'text' => '先约再出门，午市不用在门口等号。', 'name' => '阿宁', 'role' => '附近上班 · 演示留言', 'image' => 'images/landing/portrait-lin.jpg'],
                ['title' => '回电清楚', 'text' => '确认人数和是否要儿童椅，到店不用再解释一遍。', 'name' => '老宋', 'role' => '家庭聚餐 · 演示留言', 'image' => 'images/landing/portrait-chen.jpg'],
                ['title' => '包间好约', 'text' => '周末提前两天提交，店员给了两个可选时段。', 'name' => '小裴', 'role' => '朋友聚会 · 演示留言', 'image' => 'images/landing/portrait-zhou.jpg'],
            ],
            'faq_title' => '到店问答',
            'faq' => [
                ['q' => '一定回电吗？', 'a' => '会。未确认前不视为留位成功。'],
                ['q' => '可以改人数吗？', 'a' => '到店前两小时告知即可，包间可能需要改时段。'],
                ['q' => '地址是真的吗？', 'a' => '示例市街心巷 6 号为虚构演示地址，电话 400-000-2186。'],
            ],
            'form' => ['enabled' => true, 'title' => '留下联系方式'],
            'cta' => ['band' => '先留位，到店少排队', 'button' => '提交预约'],
        ];
    }

    /** @return array<string, mixed> */
    private static function courseBlocks(): array
    {
        $base = self::trialBlocks();
        $base['hero']['image'] = 'images/landing/hero-course.jpg';
        unset($base['hero']['video']);
        $base['gallery'] = [
            ['image' => 'images/landing/hero-course.jpg', 'caption' => '小班工作坊'],
            ['image' => 'images/landing/scene-team.jpg', 'caption' => '阶段点评'],
            ['image' => 'images/landing/feature-workflow.jpg', 'caption' => '练习成果墙'],
        ];

        return $base;
    }

    /** @return array<string, mixed> */
    private static function demoBlocks(): array
    {
        $base = self::trialBlocks();
        $base['hero']['image'] = 'images/landing/hero-demo.jpg';
        unset($base['hero']['video']);

        return $base;
    }

    /** @return array<string, mixed> */
    private static function webinarBlocks(): array
    {
        $base = self::trialBlocks();
        $base['hero']['image'] = 'images/landing/hero-webinar.jpg';
        unset($base['hero']['video']);

        return $base;
    }

    /** @return array<string, mixed> */
    private static function downloadBlocks(): array
    {
        $base = self::trialBlocks();
        $base['hero']['image'] = 'images/landing/hero-download.jpg';
        unset($base['hero']['video']);

        return $base;
    }

    /** @return array<string, mixed> */
    private static function launchBlocks(): array
    {
        $base = self::trialBlocks();
        $base['hero']['image'] = 'images/landing/hero-launch.jpg';
        unset($base['hero']['video']);

        return $base;
    }

    /** @return array<string, mixed> */
    private static function trialLocale(string $locale): array
    {
        $map = [
            'zh_TW' => [
                'hero' => ['kicker' => '產品試用', 'headline' => '留下需求，我們安排一次演示', 'lead' => '填寫表單後線索進入後台，銷售可標記已處理。', 'cta_primary' => '申請試用', 'cta_secondary' => '了解方案'],
                'features_title' => '為什麼現在試用',
                'features' => [['title' => '開通快', 'text' => '提交後一個工作日內聯繫。'], ['title' => '場景清', 'text' => '按你的業務流程演示，而不是念功能清單。'], ['title' => '可退出', 'text' => '試用結束前隨時停止，不捆綁年框。']],
                'form' => '留下聯繫方式', 'button' => '申請試用',
                'stats' => [['value' => '14 天', 'label' => '試用窗口'], ['value' => '1 個工作日', 'label' => '開通聯繫'], ['value' => '可隨時停', 'label' => '不捆綁年框'], ['value' => '虛構演示', 'label' => '澄觀團隊陪跑']],
                'process_title' => '試用怎麼走',
                'process' => [['title' => '提交需求', 'text' => '留下姓名、電話和目前卡點。'], ['title' => '確認場景', 'text' => '銷售用十分鐘對齊角色與目標。'], ['title' => '開通演示', 'text' => '按流程準備帳號與樣例資料。'], ['title' => '復盤決定', 'text' => '試用結束前一起看是否繼續。']],
                'cases_title' => '客戶怎麼說',
                'faq_title' => '常見問題',
                'gallery_title' => '現場與協作',
                'cases' => [
                    ['title' => '製造運營', 'text' => '以前演示對不上車間節奏。這次按工單流轉走了一遍，採購當場能判斷要不要繼續。', 'name' => '林夏', 'role' => '澄川製造 · 運營負責人'],
                    ['title' => '區域銷售', 'text' => '開通當天就能按我們的客戶分層演示，沒有先堆功能截圖。', 'name' => '陳予', 'role' => '北渚貿易 · 銷售經理'],
                    ['title' => '資訊化', 'text' => '試用結束可以停，權限和樣例資料按約定收回，方便內部匯報。', 'name' => '周衡', 'role' => '青浦服務 · 資訊化主管'],
                ],
                'faq' => [
                    ['q' => '試用要準備什麼？', 'a' => '準備一個真實流程和一位對接人即可。帳號與樣例資料由我們按場景開通。'],
                    ['q' => '會不會自動續費？', 'a' => '演示站不接真實扣款。試用結束前可停止，不捆綁年框。'],
                    ['q' => '多久能看到環境？', 'a' => '工作日提交後，通常一個工作日內聯繫並約定開通時間。'],
                    ['q' => '資料存在哪裡？', 'a' => '表單線索進入後台「落地頁 → 線索」，銷售可標記已處理。'],
                ],
                'gallery' => [
                    ['caption' => '實施同事在會議室對齊流程'],
                    ['caption' => '支持席位處理開通問題'],
                    ['caption' => '交付現場核對上線清單'],
                ],
            ],
            'en' => [
                'hero' => ['kicker' => 'Product trial', 'headline' => 'Leave a request and we will schedule a demo', 'lead' => 'The form stores a lead in the admin; sales can mark it done.', 'cta_primary' => 'Request trial', 'cta_secondary' => 'See the offer'],
                'features_title' => 'Why try now',
                'features' => [['title' => 'Fast setup', 'text' => 'We reply within one business day.'], ['title' => 'Clear scenario', 'text' => 'We demo your workflow, not a feature list.'], ['title' => 'Easy exit', 'text' => 'Stop before the trial ends; no annual lock-in.']],
                'form' => 'Leave your details', 'button' => 'Request trial',
                'stats' => [['value' => '14 days', 'label' => 'Trial window'], ['value' => '1 business day', 'label' => 'First reply'], ['value' => 'Stop anytime', 'label' => 'No annual lock'], ['value' => 'Fictional demo', 'label' => 'Chengguan team']],
                'process_title' => 'How the trial runs',
                'process' => [['title' => 'Send a request', 'text' => 'Leave a name, phone and the current snag.'], ['title' => 'Align the scenario', 'text' => 'Sales spend ten minutes on role and goal.'], ['title' => 'Open a demo', 'text' => 'Accounts and sample data follow your flow.'], ['title' => 'Decide together', 'text' => 'Review whether to continue before the trial ends.']],
                'cases_title' => 'What clients say',
                'faq_title' => 'FAQ',
                'gallery_title' => 'On site',
                'cases' => [
                    ['title' => 'Plant ops', 'text' => 'Earlier demos missed the shop-floor pace. This walkthrough followed work orders, so purchasing could decide on the spot.', 'name' => 'Lin Xia', 'role' => 'Chengchuan Manufacturing · Ops lead'],
                    ['title' => 'Regional sales', 'text' => 'The same day we could demo by customer tier, without a pile of feature screenshots.', 'name' => 'Chen Yu', 'role' => 'Beizhu Trading · Sales manager'],
                    ['title' => 'IT', 'text' => 'The trial can stop, and access plus sample data come back as agreed, which helps internal reporting.', 'name' => 'Zhou Heng', 'role' => 'Qingpu Services · IT lead'],
                ],
                'faq' => [
                    ['q' => 'What should we prepare?', 'a' => 'One real workflow and one contact. We open accounts and sample data for that scenario.'],
                    ['q' => 'Will it auto-renew?', 'a' => 'The demo site does not take live charges. You can stop before the trial ends; no annual lock-in.'],
                    ['q' => 'How soon is the environment ready?', 'a' => 'After a weekday request we usually reply within one business day and set a start time.'],
                    ['q' => 'Where is the data stored?', 'a' => 'Form leads go to Admin → Landing → Leads. Sales can mark them done.'],
                ],
                'gallery' => [
                    ['caption' => 'Delivery teammates align the workflow in a meeting room'],
                    ['caption' => 'Support handles setup questions'],
                    ['caption' => 'Go-live checklist on site'],
                ],
            ],
            'es' => [
                'hero' => ['kicker' => 'Prueba de producto', 'headline' => 'Deja tu necesidad y agendamos una demo', 'lead' => 'El formulario guarda el contacto en el admin; ventas puede marcarlo.', 'cta_primary' => 'Pedir prueba', 'cta_secondary' => 'Ver la oferta'],
                'features_title' => 'Por qué probar ahora',
                'features' => [['title' => 'Alta rápida', 'text' => 'Respondemos en un día hábil.'], ['title' => 'Escenario claro', 'text' => 'Demostramos tu flujo, no una lista de funciones.'], ['title' => 'Salida fácil', 'text' => 'Puedes parar antes de acabar; sin contrato anual.']],
                'form' => 'Deja tus datos', 'button' => 'Pedir prueba',
                'stats' => [['value' => '14 días', 'label' => 'Ventana'], ['value' => '1 día hábil', 'label' => 'Primera respuesta'], ['value' => 'Parar cuando quieras', 'label' => 'Sin anual'], ['value' => 'Demo ficticia', 'label' => 'Equipo Chengguan']],
                'process_title' => 'Cómo va la prueba',
                'process' => [['title' => 'Enviar', 'text' => 'Deja nombre, teléfono y el atasco actual.'], ['title' => 'Alinear', 'text' => 'Ventas dedica diez minutos al rol y la meta.'], ['title' => 'Abrir demo', 'text' => 'Cuentas y datos de ejemplo según tu flujo.'], ['title' => 'Decidir', 'text' => 'Antes de acabar, vemos si seguir.']],
                'cases_title' => 'Qué dicen',
                'faq_title' => 'Preguntas',
                'gallery_title' => 'En sala',
                'cases' => [
                    ['title' => 'Operaciones', 'text' => 'Las demos anteriores no seguían el ritmo de planta. Este recorrido usó órdenes de trabajo y compras pudo decidir al momento.', 'name' => 'Lin Xia', 'role' => 'Chengchuan Manufacturing · Operaciones'],
                    ['title' => 'Ventas', 'text' => 'El mismo día pudimos demostrar por tipo de cliente, sin un montón de capturas.', 'name' => 'Chen Yu', 'role' => 'Beizhu Trading · Ventas'],
                    ['title' => 'TI', 'text' => 'La prueba puede parar y se retiran accesos y datos de ejemplo, útil para el informe interno.', 'name' => 'Zhou Heng', 'role' => 'Qingpu Services · TI'],
                ],
                'faq' => [
                    ['q' => '¿Qué hay que preparar?', 'a' => 'Un flujo real y una persona de contacto. Abrimos cuentas y datos de ejemplo para ese escenario.'],
                    ['q' => '¿Se renueva solo?', 'a' => 'La demo no cobra de verdad. Puede parar antes del final, sin contrato anual.'],
                    ['q' => '¿Cuándo está listo el entorno?', 'a' => 'Tras un envío en día hábil solemos responder en un día y fijar la hora.'],
                    ['q' => '¿Dónde se guardan los datos?', 'a' => 'Los contactos van a Admin → Landing → Leads. Ventas puede marcarlos.'],
                ],
                'gallery' => [
                    ['caption' => 'El equipo alinea el flujo en una sala'],
                    ['caption' => 'Soporte atiende el alta'],
                    ['caption' => 'Lista de puesta en marcha'],
                ],
            ],
            'fr' => [
                'hero' => ['kicker' => 'Essai produit', 'headline' => 'Laissez votre besoin, nous planifions une démo', 'lead' => 'Le formulaire enregistre le contact dans l’admin ; les ventes peuvent le marquer.', 'cta_primary' => 'Demander un essai', 'cta_secondary' => 'Voir l’offre'],
                'features_title' => 'Pourquoi essayer maintenant',
                'features' => [['title' => 'Mise en route rapide', 'text' => 'Réponse sous un jour ouvré.'], ['title' => 'Scénario clair', 'text' => 'Nous montrons votre flux, pas une liste de fonctions.'], ['title' => 'Sortie simple', 'text' => 'Arrêt possible avant la fin ; pas d’engagement annuel.']],
                'form' => 'Laissez vos coordonnées', 'button' => 'Demander un essai',
                'stats' => [['value' => '14 jours', 'label' => 'Fenêtre'], ['value' => '1 jour ouvré', 'label' => 'Première réponse'], ['value' => 'Arrêt libre', 'label' => 'Sans annuel'], ['value' => 'Démo fictive', 'label' => 'Équipe Chengguan']],
                'process_title' => 'Déroulement',
                'process' => [['title' => 'Envoyer', 'text' => 'Nom, téléphone et point bloquant.'], ['title' => 'Aligner', 'text' => 'Dix minutes sur le rôle et l’objectif.'], ['title' => 'Ouvrir la démo', 'text' => 'Comptes et exemples selon votre flux.'], ['title' => 'Décider', 'text' => 'Avant la fin, voir s’il faut continuer.']],
                'cases_title' => 'Témoignages',
                'faq_title' => 'Questions',
                'gallery_title' => 'Sur place',
                'cases' => [
                    ['title' => 'Ops usine', 'text' => 'Les démos précédentes ne suivaient pas le rythme d’atelier. Ce parcours a suivi les ordres, et les achats ont pu décider sur place.', 'name' => 'Lin Xia', 'role' => 'Chengchuan Manufacturing · Ops'],
                    ['title' => 'Ventes', 'text' => 'Le jour même, démo par palier client, sans empiler des captures.', 'name' => 'Chen Yu', 'role' => 'Beizhu Trading · Ventes'],
                    ['title' => 'SI', 'text' => 'L’essai peut s’arrêter ; accès et données d’exemple sont repris, utile pour le reporting.', 'name' => 'Zhou Heng', 'role' => 'Qingpu Services · SI'],
                ],
                'faq' => [
                    ['q' => 'Que préparer ?', 'a' => 'Un flux réel et un interlocuteur. Nous ouvrons comptes et données d’exemple pour ce scénario.'],
                    ['q' => 'Renouvellement auto ?', 'a' => 'La démo ne prélève rien. Arrêt possible avant la fin, sans engagement annuel.'],
                    ['q' => 'Quand l’environnement est-il prêt ?', 'a' => 'Après un envoi en semaine, réponse sous un jour ouvré et horaire fixé.'],
                    ['q' => 'Où sont les données ?', 'a' => 'Les leads vont dans Admin → Landing → Leads. Les ventes peuvent les marquer.'],
                ],
                'gallery' => [
                    ['caption' => 'L’équipe aligne le flux en salle'],
                    ['caption' => 'Le support traite l’ouverture'],
                    ['caption' => 'Checklist de mise en ligne'],
                ],
            ],
            'de' => [
                'hero' => ['kicker' => 'Produkttest', 'headline' => 'Anliegen hinterlassen, wir planen eine Demo', 'lead' => 'Das Formular speichert den Lead im Admin; der Vertrieb kann ihn erledigen.', 'cta_primary' => 'Test anfragen', 'cta_secondary' => 'Angebot ansehen'],
                'features_title' => 'Warum jetzt testen',
                'features' => [['title' => 'Schneller Start', 'text' => 'Antwort innerhalb eines Werktags.'], ['title' => 'Klares Szenario', 'text' => 'Wir zeigen Ihren Ablauf, keine Funktionsliste.'], ['title' => 'Einfacher Ausstieg', 'text' => 'Vor Testende stoppen; keine Jahresbindung.']],
                'form' => 'Kontaktdaten hinterlassen', 'button' => 'Test anfragen',
                'stats' => [['value' => '14 Tage', 'label' => 'Testfenster'], ['value' => '1 Werktag', 'label' => 'Erste Antwort'], ['value' => 'Jederzeit stoppen', 'label' => 'Ohne Jahr'], ['value' => 'Fiktive Demo', 'label' => 'Team Chengguan']],
                'process_title' => 'Ablauf',
                'process' => [['title' => 'Anfrage', 'text' => 'Name, Telefon und aktuelle Stelle.'], ['title' => 'Abstimmen', 'text' => 'Zehn Minuten zu Rolle und Ziel.'], ['title' => 'Demo öffnen', 'text' => 'Konten und Beispieldaten nach Ihrem Ablauf.'], ['title' => 'Entscheiden', 'text' => 'Vor Testende gemeinsam prüfen.']],
                'cases_title' => 'Stimmen',
                'faq_title' => 'Fragen',
                'gallery_title' => 'Vor Ort',
                'cases' => [
                    ['title' => 'Werkleitung', 'text' => 'Frühere Demos trafen das Tempo der Halle nicht. Dieser Rundgang folgte den Aufträgen, Einkauf konnte vor Ort entscheiden.', 'name' => 'Lin Xia', 'role' => 'Chengchuan Manufacturing · Ops'],
                    ['title' => 'Vertrieb', 'text' => 'Am selben Tag Demo nach Kundenstufe, ohne Screenshot-Stapel.', 'name' => 'Chen Yu', 'role' => 'Beizhu Trading · Vertrieb'],
                    ['title' => 'IT', 'text' => 'Der Test kann enden; Rechte und Beispieldaten gehen zurück, gut für den internen Bericht.', 'name' => 'Zhou Heng', 'role' => 'Qingpu Services · IT'],
                ],
                'faq' => [
                    ['q' => 'Was vorbereiten?', 'a' => 'Einen echten Ablauf und eine Kontaktperson. Wir öffnen Konten und Beispieldaten dafür.'],
                    ['q' => 'Automatische Verlängerung?', 'a' => 'Die Demo bucht nichts ab. Vor Testende stoppen, ohne Jahresbindung.'],
                    ['q' => 'Wann ist die Umgebung bereit?', 'a' => 'Nach einer Anfrage am Werktag meist Antwort binnen eines Werktags.'],
                    ['q' => 'Wo liegen die Daten?', 'a' => 'Leads gehen an Admin → Landing → Leads. Der Vertrieb kann sie markieren.'],
                ],
                'gallery' => [
                    ['caption' => 'Team stimmt den Ablauf im Raum ab'],
                    ['caption' => 'Support klärt die Einrichtung'],
                    ['caption' => 'Go-live-Liste vor Ort'],
                ],
            ],
            'ja' => [
                'hero' => ['kicker' => '製品トライアル', 'headline' => '要件を残してください。デモを手配します', 'lead' => 'フォーム送信後、リードは管理画面へ入り、営業が処理済みにできます。', 'cta_primary' => 'トライアル申請', 'cta_secondary' => 'プランを見る'],
                'features_title' => '今試す理由',
                'features' => [['title' => 'すぐ開始', 'text' => '提出後、1 営業日以内に連絡します。'], ['title' => '場面が明確', 'text' => '機能一覧ではなく、あなたの業務の流れで実演します。'], ['title' => '途中終了可', 'text' => '試用終了前にいつでも止められ、年契約は不要です。']],
                'form' => '連絡先を残す', 'button' => 'トライアル申請',
                'stats' => [['value' => '14日', 'label' => '試用期間'], ['value' => '1営業日', 'label' => '初回連絡'], ['value' => 'いつでも停止', 'label' => '年契約なし'], ['value' => '架空デモ', 'label' => '澄観チーム']],
                'process_title' => '試用の流れ',
                'process' => [['title' => '要件を送る', 'text' => '氏名、電話、今の詰まりを残します。'], ['title' => '場面を合わせる', 'text' => '営業が役割と目標を10分で確認します。'], ['title' => 'デモを開く', 'text' => '流れに沿ってアカウントと見本を用意します。'], ['title' => '継続を判断', 'text' => '終了前に続けるかを一緒に見ます。']],
                'cases_title' => 'お客様の声',
                'faq_title' => 'よくある質問',
                'gallery_title' => '現場',
                'cases' => [
                    ['title' => '製造オペ', 'text' => '以前のデモは現場のテンポに合いませんでした。今回は作業指示の流れで見て、購買がその場で判断できました。', 'name' => '林夏', 'role' => '澄川製造 · 運営責任者'],
                    ['title' => '地域営業', 'text' => '開通当日から顧客層ごとに実演でき、機能の画面を並べるだけで終わりませんでした。', 'name' => '陳予', 'role' => '北渚貿易 · 営業マネージャー'],
                    ['title' => '情報システム', 'text' => '試用は止められ、権限と見本データも約束どおり戻せます。社内報告がしやすいです。', 'name' => '周衡', 'role' => '青浦サービス · 情報主管'],
                ],
                'faq' => [
                    ['q' => '何を準備しますか？', 'a' => '実際の流れ一つと窓口一人で足ります。場面に合わせてアカウントと見本を開きます。'],
                    ['q' => '自動更新されますか？', 'a' => 'デモサイトは本番課金しません。終了前に止められ、年契約はありません。'],
                    ['q' => 'いつ環境が見られますか？', 'a' => '平日の送信後、おおむね1営業日以内に連絡し開始時刻を決めます。'],
                    ['q' => 'データはどこにありますか？', 'a' => 'フォームのリードは管理画面のランディングリードへ入り、営業が処理済みにできます。'],
                ],
                'gallery' => [
                    ['caption' => '会議室で流れを合わせる様子'],
                    ['caption' => 'サポートが開通の質問に対応'],
                    ['caption' => '現場で公開チェックリストを確認'],
                ],
            ],
        ];

        return self::localePayload(self::trialBlocks(), $map[$locale] ?? $map['en']);
    }

    /** @return array<string, mixed> */
    private static function eventLocale(string $locale): array
    {
        $map = [
            'zh_TW' => [
                'hero' => ['kicker' => '線下分享', 'headline' => '預留下一場的席位', 'lead' => '名額有限，提交報名後我們簡訊確認。', 'cta_primary' => '立即報名', 'cta_secondary' => '查看議程'],
                'features_title' => '你將聽到',
                'features' => [['title' => '實踐復盤', 'text' => '從選題到上線的真實節奏。'], ['title' => '現場問答', 'text' => '把卡點攤開講。'], ['title' => '資料包', 'text' => '會後發送講義與清單。']],
                'form' => '留下聯繫方式', 'button' => '立即報名',
                'stats' => [['value' => '半天', 'label' => '會期'], ['value' => '80 席', 'label' => '名額'], ['value' => '簡訊確認', 'label' => '報名'], ['value' => '示例會場', 'label' => '城東演示中心']],
                'process_title' => '當天怎麼走',
                'process' => [['title' => '簽到', 'text' => '憑簡訊領取席卡。'], ['title' => '主題分享', 'text' => '兩段實踐復盤。'], ['title' => '圓桌問答', 'text' => '把現場問題攤開。'], ['title' => '資料發送', 'text' => '會後把講義寄出。']],
                'cases_title' => '往期回饋', 'faq_title' => '報名須知', 'gallery_title' => '會場氣氛',
            ],
            'en' => [
                'hero' => ['kicker' => 'In-person talk', 'headline' => 'Hold a seat for the next session', 'lead' => 'Seats are limited; we confirm by SMS after you register.', 'cta_primary' => 'Register now', 'cta_secondary' => 'See agenda'],
                'features_title' => 'What you will hear',
                'features' => [['title' => 'Practice recap', 'text' => 'The real pace from topic to launch.'], ['title' => 'Live Q&A', 'text' => 'We unpack the sticking points.'], ['title' => 'Handout pack', 'text' => 'Slides and a checklist after the session.']],
                'form' => 'Leave your details', 'button' => 'Register now',
                'stats' => [['value' => 'Half day', 'label' => 'Length'], ['value' => '80 seats', 'label' => 'Capacity'], ['value' => 'SMS confirm', 'label' => 'Signup'], ['value' => 'Sample hall', 'label' => 'East demo center']],
                'process_title' => 'On the day',
                'process' => [['title' => 'Check in', 'text' => 'Show the SMS and collect a seat card.'], ['title' => 'Talks', 'text' => 'Two practice recaps with a break.'], ['title' => 'Q&A', 'text' => 'Open the sticking points.'], ['title' => 'Handouts', 'text' => 'Slides go to the signup email.']],
                'cases_title' => 'Past notes', 'faq_title' => 'Signup notes', 'gallery_title' => 'In the room',
                'cases' => [
                    ['title' => 'Clear pace', 'text' => 'Not a pile of concepts; we could match it to our own launch rhythm.', 'name' => 'Shen Nan', 'role' => 'Previous guest · Product manager'],
                    ['title' => 'Useful Q&A', 'text' => 'Permissions and backup pitfalls were covered, so the checklist could change the same day.', 'name' => 'Han Qiu', 'role' => 'Previous guest · Implementation'],
                    ['title' => 'Reusable notes', 'text' => 'Slides arrived the next day and could be forwarded internally.', 'name' => 'Gu Zhou', 'role' => 'Previous guest · Operations'],
                ],
                'faq' => [
                    ['q' => 'How is a seat confirmed?', 'a' => 'After name and phone, staff confirm by SMS. Check spam if nothing arrives.'],
                    ['q' => 'Can I change the date?', 'a' => 'The day before, you can move to the next session. Unconfirmed signups do not keep a seat.'],
                    ['q' => 'Where is it?', 'a' => 'Demo address: 2F hall, East Demo Center, Sample City. Allow time for entry checks.'],
                ],
                'gallery' => [
                    ['caption' => 'Main hall lights and seats'],
                    ['caption' => 'Speaker talking with the room'],
                    ['caption' => 'Small-group talk after the session'],
                ],
            ],
            'es' => [
                'hero' => ['kicker' => 'Charla presencial', 'headline' => 'Reserva plaza para la próxima sesión', 'lead' => 'Plazas limitadas; confirmamos por SMS tras inscribirte.', 'cta_primary' => 'Inscribirme', 'cta_secondary' => 'Ver agenda'],
                'features_title' => 'Qué vas a escuchar',
                'features' => [['title' => 'Repaso práctico', 'text' => 'El ritmo real del tema al lanzamiento.'], ['title' => 'Preguntas en vivo', 'text' => 'Abrimos los puntos que atascan.'], ['title' => 'Material', 'text' => 'Notas y lista después de la sesión.']],
                'form' => 'Deja tus datos', 'button' => 'Inscribirme',
                'stats' => [['value' => 'Media jornada', 'label' => 'Duración'], ['value' => '80 plazas', 'label' => 'Aforo'], ['value' => 'SMS', 'label' => 'Confirmación'], ['value' => 'Sala de ejemplo', 'label' => 'Centro este']],
                'process_title' => 'El día',
                'process' => [['title' => 'Registro', 'text' => 'Muestra el SMS y recoge la tarjeta.'], ['title' => 'Charlas', 'text' => 'Dos repasos prácticos.'], ['title' => 'Preguntas', 'text' => 'Abrimos los atascos.'], ['title' => 'Material', 'text' => 'Las notas llegan al correo.']],
                'cases_title' => 'Notas previas', 'faq_title' => 'Inscripción', 'gallery_title' => 'En sala',
                'cases' => [
                    ['title' => 'Ritmo claro', 'text' => 'No es un montón de conceptos; se puede comparar con el ritmo de nuestro equipo.', 'name' => 'Shen Nan', 'role' => 'Asistente · Producto'],
                    ['title' => 'Preguntas útiles', 'text' => 'Se cubrieron permisos y copias, y la lista se pudo cambiar el mismo día.', 'name' => 'Han Qiu', 'role' => 'Asistente · Implantación'],
                    ['title' => 'Notas reutilizables', 'text' => 'Las notas llegaron al día siguiente y se pudieron reenviar.', 'name' => 'Gu Zhou', 'role' => 'Asistente · Operaciones'],
                ],
                'faq' => [
                    ['q' => '¿Cómo se confirma la plaza?', 'a' => 'Tras nombre y teléfono, el equipo confirma por SMS. Revisa spam si no llega.'],
                    ['q' => '¿Puedo cambiar la fecha?', 'a' => 'El día anterior puedes pasar a la siguiente sesión. Sin confirmación no se guarda plaza.'],
                    ['q' => '¿Dónde es?', 'a' => 'Dirección demo: sala 2F, East Demo Center, Sample City. Deja tiempo para el acceso.'],
                ],
                'gallery' => [
                    ['caption' => 'Luces y asientos de la sala'],
                    ['caption' => 'El ponente habla con la sala'],
                    ['caption' => 'Charla en grupo después'],
                ],
            ],
            'fr' => [
                'hero' => ['kicker' => 'Rencontre en présentiel', 'headline' => 'Réservez une place pour la prochaine session', 'lead' => 'Places limitées ; confirmation par SMS après inscription.', 'cta_primary' => 'S’inscrire', 'cta_secondary' => 'Voir l’agenda'],
                'features_title' => 'Ce que vous entendrez',
                'features' => [['title' => 'Retour d’expérience', 'text' => 'Le rythme réel, du sujet à la mise en ligne.'], ['title' => 'Questions en salle', 'text' => 'On ouvre les points bloquants.'], ['title' => 'Dossier', 'text' => 'Supports et liste après la session.']],
                'form' => 'Laissez vos coordonnées', 'button' => 'S’inscrire',
                'stats' => [['value' => 'Demi-journée', 'label' => 'Durée'], ['value' => '80 places', 'label' => 'Jauge'], ['value' => 'SMS', 'label' => 'Confirmation'], ['value' => 'Salle d’exemple', 'label' => 'Centre est']],
                'process_title' => 'Le jour J',
                'process' => [['title' => 'Accueil', 'text' => 'Montrez le SMS et prenez la carte.'], ['title' => 'Interventions', 'text' => 'Deux retours d’expérience.'], ['title' => 'Questions', 'text' => 'On ouvre les points durs.'], ['title' => 'Supports', 'text' => 'Envoi à l’e-mail d’inscription.']],
                'cases_title' => 'Retours', 'faq_title' => 'Inscription', 'gallery_title' => 'Dans la salle',
                'cases' => [
                    ['title' => 'Rythme clair', 'text' => 'Pas un empilement de concepts ; on peut le comparer au rythme de notre équipe.', 'name' => 'Shen Nan', 'role' => 'Participant · Produit'],
                    ['title' => 'Questions utiles', 'text' => 'Droits et sauvegardes ont été couverts, la liste a pu changer le jour même.', 'name' => 'Han Qiu', 'role' => 'Participant · Déploiement'],
                    ['title' => 'Supports réutilisables', 'text' => 'Les notes sont arrivées le lendemain et ont pu être transférées.', 'name' => 'Gu Zhou', 'role' => 'Participant · Ops'],
                ],
                'faq' => [
                    ['q' => 'Comment la place est-elle confirmée ?', 'a' => 'Après nom et téléphone, confirmation par SMS. Vérifiez les indésirables.'],
                    ['q' => 'Puis-je changer de date ?', 'a' => 'La veille, passage possible à la session suivante. Sans confirmation, pas de place gardée.'],
                    ['q' => 'Où est-ce ?', 'a' => 'Adresse démo : salle 2F, East Demo Center, Sample City. Prévoir le contrôle d’accès.'],
                ],
                'gallery' => [
                    ['caption' => 'Lumières et sièges de la salle'],
                    ['caption' => 'L’orateur échange avec la salle'],
                    ['caption' => 'Discussion en petit groupe ensuite'],
                ],
            ],
            'de' => [
                'hero' => ['kicker' => 'Präsenztermin', 'headline' => 'Platz für die nächste Runde sichern', 'lead' => 'Begrenzte Plätze; nach der Anmeldung bestätigen wir per SMS.', 'cta_primary' => 'Jetzt anmelden', 'cta_secondary' => 'Agenda ansehen'],
                'features_title' => 'Das hören Sie',
                'features' => [['title' => 'Praxisrückblick', 'text' => 'Das echte Tempo vom Thema bis zum Launch.'], ['title' => 'Fragen vor Ort', 'text' => 'Wir legen die Stolpersteine offen.'], ['title' => 'Unterlagen', 'text' => 'Folien und Checkliste nach dem Termin.']],
                'form' => 'Kontaktdaten hinterlassen', 'button' => 'Jetzt anmelden',
                'stats' => [['value' => 'Halbtag', 'label' => 'Dauer'], ['value' => '80 Plätze', 'label' => 'Kapazität'], ['value' => 'SMS', 'label' => 'Bestätigung'], ['value' => 'Beispielsaal', 'label' => 'Demo-Zentrum Ost']],
                'process_title' => 'Am Tag',
                'process' => [['title' => 'Check-in', 'text' => 'SMS zeigen und Karte holen.'], ['title' => 'Vorträge', 'text' => 'Zwei Praxisrückblicke.'], ['title' => 'Fragen', 'text' => 'Stolpersteine öffnen.'], ['title' => 'Unterlagen', 'text' => 'Folien an die Anmelde-Mail.']],
                'cases_title' => 'Stimmen', 'faq_title' => 'Anmeldung', 'gallery_title' => 'Im Saal',
                'cases' => [
                    ['title' => 'Klares Tempo', 'text' => 'Keine Begriffsstapel; wir konnten es mit unserem Launch-Rhythmus vergleichen.', 'name' => 'Shen Nan', 'role' => 'Gast · Produkt'],
                    ['title' => 'Nützliche Fragen', 'text' => 'Rechte und Backup-Fallen wurden erklärt, die Checkliste konnte am selben Tag geändert werden.', 'name' => 'Han Qiu', 'role' => 'Gast · Einführung'],
                    ['title' => 'Wiederverwendbar', 'text' => 'Die Folien kamen am nächsten Tag und ließen sich intern weiterleiten.', 'name' => 'Gu Zhou', 'role' => 'Gast · Ops'],
                ],
                'faq' => [
                    ['q' => 'Wie wird der Platz bestätigt?', 'a' => 'Nach Name und Telefon bestätigt das Team per SMS. Spam prüfen, falls nichts kommt.'],
                    ['q' => 'Kann ich das Datum ändern?', 'a' => 'Am Vortag Wechsel zur nächsten Runde möglich. Ohne Bestätigung kein Platz.'],
                    ['q' => 'Wo ist der Ort?', 'a' => 'Demo-Adresse: Saal 2F, East Demo Center, Sample City. Zeit für die Kontrolle einplanen.'],
                ],
                'gallery' => [
                    ['caption' => 'Licht und Sitze im Saal'],
                    ['caption' => 'Sprecher im Gespräch'],
                    ['caption' => 'Kleingruppe danach'],
                ],
            ],
            'ja' => [
                'hero' => ['kicker' => '対面シェア', 'headline' => '次回の席を押さえる', 'lead' => '定員があります。申込後に SMS で確認します。', 'cta_primary' => '今すぐ申し込む', 'cta_secondary' => '日程を見る'],
                'features_title' => '聞けること',
                'features' => [['title' => '実践の振り返り', 'text' => '題材選定から公開までの実際のペース。'], ['title' => '会場 Q&A', 'text' => 'つまずきをその場で開きます。'], ['title' => '資料パック', 'text' => '終了後に講義資料とチェックリストを送ります。']],
                'form' => '連絡先を残す', 'button' => '今すぐ申し込む',
                'stats' => [['value' => '半日', 'label' => '会期'], ['value' => '80席', 'label' => '定員'], ['value' => 'SMS確認', 'label' => '申込'], ['value' => '見本会場', 'label' => '城東デモセンター']],
                'process_title' => '当日の流れ',
                'process' => [['title' => '受付', 'text' => 'SMSを見せて席札を受け取ります。'], ['title' => '講演', 'text' => '実践の振り返りが二本。'], ['title' => '質疑', 'text' => 'つまずきをその場で開きます。'], ['title' => '資料送付', 'text' => '申込メールへ講義資料を送ります。']],
                'cases_title' => '前回の声', 'faq_title' => '申込の注意', 'gallery_title' => '会場',
                'cases' => [
                    ['title' => 'テンポが明確', 'text' => '概念の積み上げではなく、自分たちの公開ペースと照らせました。', 'name' => '沈南', 'role' => '前回参加者 · プロダクト'],
                    ['title' => '質疑が実用的', 'text' => '権限とバックアップの落とし穴が分かり、その日にチェックリストを直せました。', 'name' => '韓秋', 'role' => '前回参加者 · 導入'],
                    ['title' => '資料を再利用', 'text' => '翌日に講義資料が届き、社内へ転送できました。', 'name' => '顧舟', 'role' => '前回参加者 · 運営'],
                ],
                'faq' => [
                    ['q' => '席はどう確定しますか？', 'a' => '氏名と電話のあと、SMSで確認します。届かない場合は迷惑メールを見てください。'],
                    ['q' => '日程は変えられますか？', 'a' => '前日までなら次回へ移せます。未確認の申込は席を確保しません。'],
                    ['q' => '場所はどこですか？', 'a' => 'デモ住所：サンプル市・城東デモセンター2階ホール。入場確認の時間を見てください。'],
                ],
                'gallery' => [
                    ['caption' => '本会場の照明と座席'],
                    ['caption' => '講演者と会場のやりとり'],
                    ['caption' => '終了後の少人数での話し合い'],
                ],
            ],
        ];

        return self::localePayload(self::eventBlocks(), $map[$locale] ?? $map['en']);
    }

    /** @return array<string, mixed> */
    private static function visitLocale(string $locale): array
    {
        $map = [
            'zh_TW' => [
                'hero' => ['kicker' => '到店預約', 'headline' => '先留位，到店少排隊', 'lead' => '告訴我們人數與時段，店員會回電確認。', 'cta_primary' => '提交預約', 'cta_secondary' => '看地址'],
                'features_title' => '預約須知',
                'features' => [['title' => '午市', 'text' => '工作日 11:30–13:30。'], ['title' => '晚市', 'text' => '建議提前一天。'], ['title' => '包間', 'text' => '週末請盡早提交。']],
                'form' => '留下聯繫方式', 'button' => '提交預約',
                'stats' => [['value' => '回電確認', 'label' => '不自動占座'], ['value' => '午市可約', 'label' => '工作日當天'], ['value' => '週末包間', 'label' => '建議提前'], ['value' => '示例巷口', 'label' => '虛構門店']],
                'process_title' => '預約步驟',
                'process' => [['title' => '選時段', 'text' => '寫下日期、人數與午晚市。'], ['title' => '留電話', 'text' => '店員按號碼回電。'], ['title' => '確認留位', 'text' => '確認後再出門。'], ['title' => '到店入座', 'text' => '報姓名即可。']],
                'cases_title' => '食客留言', 'faq_title' => '到店問答', 'gallery_title' => '店內一角',
            ],
            'en' => [
                'hero' => ['kicker' => 'Visit booking', 'headline' => 'Hold a table, skip the wait', 'lead' => 'Tell us party size and time; staff will call to confirm.', 'cta_primary' => 'Send booking', 'cta_secondary' => 'See address'],
                'features_title' => 'Booking notes',
                'features' => [['title' => 'Lunch', 'text' => 'Weekdays 11:30–13:30.'], ['title' => 'Dinner', 'text' => 'Book a day ahead if you can.'], ['title' => 'Private room', 'text' => 'Weekends fill early.']],
                'form' => 'Leave your details', 'button' => 'Send booking',
                'stats' => [['value' => 'Call back', 'label' => 'Seat not auto-held'], ['value' => 'Lunch today', 'label' => 'Weekdays'], ['value' => 'Weekend rooms', 'label' => 'Book early'], ['value' => 'Sample lane', 'label' => 'Fictional shop']],
                'process_title' => 'How booking works',
                'process' => [['title' => 'Pick a slot', 'text' => 'Date, party size, lunch or dinner.'], ['title' => 'Leave a phone', 'text' => 'Staff call that number.'], ['title' => 'Confirm', 'text' => 'Leave only after the call.'], ['title' => 'Sit down', 'text' => 'Give the name on arrival.']],
                'cases_title' => 'Guest notes', 'faq_title' => 'Visit FAQ', 'gallery_title' => 'Inside',
                'cases' => [
                    ['title' => 'Less waiting', 'text' => 'Book first, then leave; lunch no longer means a queue at the door.', 'name' => 'A Ning', 'role' => 'Nearby office · Demo note'],
                    ['title' => 'Clear call-back', 'text' => 'They confirmed party size and a child seat, so arrival needed no second explanation.', 'name' => 'Song', 'role' => 'Family meal · Demo note'],
                    ['title' => 'Room available', 'text' => 'A weekend request two days ahead got two time options.', 'name' => 'Pei', 'role' => 'Friends gathering · Demo note'],
                ],
                'faq' => [
                    ['q' => 'Will you always call back?', 'a' => 'Yes. Until the call, the table is not held.'],
                    ['q' => 'Can the party size change?', 'a' => 'Tell us two hours ahead. A private room may need a new slot.'],
                    ['q' => 'Is the address real?', 'a' => 'No. 6 Lane, Sample City is fictional. Phone 400-000-2186.'],
                ],
                'gallery' => [
                    ['caption' => 'Window table for two'],
                    ['caption' => 'Dinner lighting'],
                    ['caption' => 'Round table in the private room'],
                ],
            ],
            'es' => [
                'hero' => ['kicker' => 'Reserva de visita', 'headline' => 'Reserva mesa y evita la cola', 'lead' => 'Indica personas y horario; el local llamará para confirmar.', 'cta_primary' => 'Enviar reserva', 'cta_secondary' => 'Ver dirección'],
                'features_title' => 'Notas de reserva',
                'features' => [['title' => 'Comida', 'text' => 'Laborables 11:30–13:30.'], ['title' => 'Cena', 'text' => 'Mejor con un día de antelación.'], ['title' => 'Sala privada', 'text' => 'Los fines de semana, cuanto antes.']],
                'form' => 'Deja tus datos', 'button' => 'Enviar reserva',
                'stats' => [['value' => 'Llamada', 'label' => 'Sin reserva automática'], ['value' => 'Comida hoy', 'label' => 'Laborables'], ['value' => 'Salas finde', 'label' => 'Pide pronto'], ['value' => 'Calle de ejemplo', 'label' => 'Local ficticio']],
                'process_title' => 'Pasos',
                'process' => [['title' => 'Elegir hora', 'text' => 'Fecha, personas y turno.'], ['title' => 'Dejar teléfono', 'text' => 'El local llama a ese número.'], ['title' => 'Confirmar', 'text' => 'Sal solo tras la llamada.'], ['title' => 'Sentarse', 'text' => 'Di el nombre al llegar.']],
                'cases_title' => 'Notas', 'faq_title' => 'Preguntas', 'gallery_title' => 'Dentro',
                'cases' => [
                    ['title' => 'Menos cola', 'text' => 'Reservar y luego salir; a mediodía ya no hay que esperar en la puerta.', 'name' => 'A Ning', 'role' => 'Oficina cercana · Nota demo'],
                    ['title' => 'Llamada clara', 'text' => 'Confirmaron personas y silla infantil, sin repetir al llegar.', 'name' => 'Song', 'role' => 'Comida familiar · Nota demo'],
                    ['title' => 'Sala disponible', 'text' => 'Una petición de fin de semana con dos días dio dos horarios.', 'name' => 'Pei', 'role' => 'Quedada · Nota demo'],
                ],
                'faq' => [
                    ['q' => '¿Siempre llaman?', 'a' => 'Sí. Hasta la llamada, la mesa no queda reservada.'],
                    ['q' => '¿Puede cambiar el número?', 'a' => 'Avise dos horas antes. Una sala privada puede pedir otro turno.'],
                    ['q' => '¿La dirección es real?', 'a' => 'No. 6 Lane, Sample City es ficticia. Teléfono 400-000-2186.'],
                ],
                'gallery' => [
                    ['caption' => 'Mesa junto a la ventana'],
                    ['caption' => 'Luz de la cena'],
                    ['caption' => 'Mesa redonda de la sala'],
                ],
            ],
            'fr' => [
                'hero' => ['kicker' => 'Réservation', 'headline' => 'Gardez une table, moins d’attente', 'lead' => 'Indiquez le nombre et le créneau ; l’équipe rappelle pour confirmer.', 'cta_primary' => 'Envoyer la réservation', 'cta_secondary' => 'Voir l’adresse'],
                'features_title' => 'À savoir',
                'features' => [['title' => 'Déjeuner', 'text' => 'En semaine 11:30–13:30.'], ['title' => 'Dîner', 'text' => 'Idéalement la veille.'], ['title' => 'Salon privé', 'text' => 'Le week-end, réservez tôt.']],
                'form' => 'Laissez vos coordonnées', 'button' => 'Envoyer la réservation',
                'stats' => [['value' => 'Rappel', 'label' => 'Pas de tenue auto'], ['value' => 'Déjeuner du jour', 'label' => 'Semaine'], ['value' => 'Salons week-end', 'label' => 'Réserver tôt'], ['value' => 'Ruelle d’exemple', 'label' => 'Adresse fictive']],
                'process_title' => 'Étapes',
                'process' => [['title' => 'Choisir', 'text' => 'Date, nombre et service.'], ['title' => 'Téléphone', 'text' => 'L’équipe rappelle ce numéro.'], ['title' => 'Confirmer', 'text' => 'Partez après l’appel.'], ['title' => 'S’asseoir', 'text' => 'Donnez le nom à l’arrivée.']],
                'cases_title' => 'Avis', 'faq_title' => 'Questions', 'gallery_title' => 'À l’intérieur',
                'cases' => [
                    ['title' => 'Moins d’attente', 'text' => 'Réserver puis partir ; le midi n’impose plus la file à la porte.', 'name' => 'A Ning', 'role' => 'Bureau voisin · Note démo'],
                    ['title' => 'Rappel clair', 'text' => 'Nombre et chaise enfant confirmés, sans tout répéter à l’arrivée.', 'name' => 'Song', 'role' => 'Repas familial · Note démo'],
                    ['title' => 'Salon dispo', 'text' => 'Une demande de week-end deux jours avant a donné deux créneaux.', 'name' => 'Pei', 'role' => 'Entre amis · Note démo'],
                ],
                'faq' => [
                    ['q' => 'Le rappel est-il systématique ?', 'a' => 'Oui. Avant l’appel, la table n’est pas tenue.'],
                    ['q' => 'Le nombre peut-il changer ?', 'a' => 'Prévenir deux heures avant. Un salon peut demander un autre créneau.'],
                    ['q' => 'L’adresse est-elle réelle ?', 'a' => 'Non. 6 Lane, Sample City est fictive. Tél. 400-000-2186.'],
                ],
                'gallery' => [
                    ['caption' => 'Table près de la fenêtre'],
                    ['caption' => 'Lumière du dîner'],
                    ['caption' => 'Table ronde du salon'],
                ],
            ],
            'de' => [
                'hero' => ['kicker' => 'Besuchsreservierung', 'headline' => 'Tisch sichern, weniger warten', 'lead' => 'Personenzahl und Zeit nennen; das Team ruft zur Bestätigung an.', 'cta_primary' => 'Reservierung senden', 'cta_secondary' => 'Adresse ansehen'],
                'features_title' => 'Hinweise',
                'features' => [['title' => 'Mittag', 'text' => 'Werktags 11:30–13:30.'], ['title' => 'Abend', 'text' => 'Bitte einen Tag vorher.'], ['title' => 'Separee', 'text' => 'Am Wochenende früh anfragen.']],
                'form' => 'Kontaktdaten hinterlassen', 'button' => 'Reservierung senden',
                'stats' => [['value' => 'Rückruf', 'label' => 'Kein Auto-Halten'], ['value' => 'Mittag heute', 'label' => 'Werktags'], ['value' => 'Wochenendraum', 'label' => 'Früh anfragen'], ['value' => 'Beispielgasse', 'label' => 'Fiktives Lokal']],
                'process_title' => 'Schritte',
                'process' => [['title' => 'Zeit wählen', 'text' => 'Datum, Personenzahl und Schicht.'], ['title' => 'Telefon', 'text' => 'Das Team ruft diese Nummer an.'], ['title' => 'Bestätigen', 'text' => 'Erst nach dem Anruf losgehen.'], ['title' => 'Platz nehmen', 'text' => 'Namen bei Ankunft nennen.']],
                'cases_title' => 'Stimmen', 'faq_title' => 'Fragen', 'gallery_title' => 'Innen',
                'cases' => [
                    ['title' => 'Weniger Warten', 'text' => 'Zuerst buchen, dann losgehen; mittags keine Schlange mehr an der Tür.', 'name' => 'A Ning', 'role' => 'Büro nebenan · Demo-Notiz'],
                    ['title' => 'Klarer Rückruf', 'text' => 'Personenzahl und Kinderstuhl bestätigt, keine zweite Erklärung bei Ankunft.', 'name' => 'Song', 'role' => 'Familienessen · Demo-Notiz'],
                    ['title' => 'Raum frei', 'text' => 'Eine Wochenendanfrage zwei Tage vorher bekam zwei Zeitfenster.', 'name' => 'Pei', 'role' => 'Treffen · Demo-Notiz'],
                ],
                'faq' => [
                    ['q' => 'Wird immer zurückgerufen?', 'a' => 'Ja. Bis zum Anruf ist der Tisch nicht gehalten.'],
                    ['q' => 'Kann sich die Personenzahl ändern?', 'a' => 'Zwei Stunden vorher Bescheid geben. Ein Separee braucht ggf. ein neues Fenster.'],
                    ['q' => 'Ist die Adresse echt?', 'a' => 'Nein. 6 Lane, Sample City ist fiktiv. Telefon 400-000-2186.'],
                ],
                'gallery' => [
                    ['caption' => 'Fenstertisch für zwei'],
                    ['caption' => 'Licht am Abend'],
                    ['caption' => 'Runder Tisch im Separee'],
                ],
            ],
            'ja' => [
                'hero' => ['kicker' => '来店予約', 'headline' => '先に席を取り、待ち時間を減らす', 'lead' => '人数と時間帯を教えてください。スタッフが電話で確認します。', 'cta_primary' => '予約を送る', 'cta_secondary' => '住所を見る'],
                'features_title' => '予約の注意',
                'features' => [['title' => 'ランチ', 'text' => '平日 11:30–13:30。'], ['title' => 'ディナー', 'text' => 'できれば前日までに。'], ['title' => '個室', 'text' => '週末は早めに。']],
                'form' => '連絡先を残す', 'button' => '予約を送る',
                'stats' => [['value' => '折り返し', 'label' => '自動確保なし'], ['value' => '当日ランチ', 'label' => '平日'], ['value' => '週末個室', 'label' => '早めに'], ['value' => '見本の路地', 'label' => '架空の店']],
                'process_title' => '予約の流れ',
                'process' => [['title' => '時間を選ぶ', 'text' => '日付、人数、昼夜を書きます。'], ['title' => '電話を残す', 'text' => 'スタッフがその番号へかけます。'], ['title' => '確保を確認', 'text' => '確認してから出かけます。'], ['title' => '来店', 'text' => '到着時に名前を伝えます。']],
                'cases_title' => 'お客様の声', 'faq_title' => '来店の質問', 'gallery_title' => '店内',
                'cases' => [
                    ['title' => '待ち時間が短い', 'text' => '先に予約してから出るので、ランチで入口に並ばずに済みます。', 'name' => '阿寧', 'role' => '近くの職場 · デモの声'],
                    ['title' => '折り返しが明確', 'text' => '人数と子ども椅子を確認してくれたので、到着後に説明し直さずに済みました。', 'name' => '宋', 'role' => '家族の食事 · デモの声'],
                    ['title' => '個室が取りやすい', 'text' => '週末を二日前に送ると、選べる時間が二つもらえました。', 'name' => '裴', 'role' => '友人の集まり · デモの声'],
                ],
                'faq' => [
                    ['q' => '必ず折り返しますか？', 'a' => 'はい。確認の電話があるまで席は確保しません。'],
                    ['q' => '人数は変えられますか？', 'a' => '来店の2時間前までに伝えてください。個室は時間変更が必要な場合があります。'],
                    ['q' => '住所は本物ですか？', 'a' => 'いいえ。サンプル市の路地6号は架空です。電話 400-000-2186。'],
                ],
                'gallery' => [
                    ['caption' => '窓際の二人席'],
                    ['caption' => 'ディナーの照明'],
                    ['caption' => '個室の円卓'],
                ],
            ],
        ];

        return self::localePayload(self::visitBlocks(), $map[$locale] ?? $map['en']);
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $over
     * @return array<string, mixed>
     */
    private static function localePayload(array $base, array $over): array
    {
        $hero = is_array($base['hero'] ?? null) ? $base['hero'] : [];
        $overHero = is_array($over['hero'] ?? null) ? $over['hero'] : [];
        $hero = array_merge($hero, $overHero);

        $features = is_array($base['features'] ?? null) ? $base['features'] : [];
        $overFeatures = is_array($over['features'] ?? null) ? $over['features'] : [];
        foreach ($overFeatures as $i => $feature) {
            if (! is_array($feature)) {
                continue;
            }
            $features[$i] = array_merge(is_array($features[$i] ?? null) ? $features[$i] : [], $feature);
        }

        $blocks = $base;
        $blocks['hero'] = $hero;
        $blocks['features'] = $features;
        $blocks['features_title'] = (string) ($over['features_title'] ?? $base['features_title'] ?? '');
        $blocks['stats'] = $over['stats'] ?? $base['stats'] ?? [];
        $blocks['process_title'] = (string) ($over['process_title'] ?? $base['process_title'] ?? '');
        $blocks['process'] = $over['process'] ?? $base['process'] ?? [];
        $blocks['cases_title'] = (string) ($over['cases_title'] ?? $base['cases_title'] ?? '');
        $blocks['faq_title'] = (string) ($over['faq_title'] ?? $base['faq_title'] ?? '');
        $blocks['gallery_title'] = (string) ($over['gallery_title'] ?? $base['gallery_title'] ?? '');
        $blocks['cases'] = self::overlayList(is_array($base['cases'] ?? null) ? $base['cases'] : [], $over['cases'] ?? null);
        $blocks['faq'] = is_array($over['faq'] ?? null) ? $over['faq'] : (is_array($base['faq'] ?? null) ? $base['faq'] : []);
        $blocks['gallery'] = self::overlayList(is_array($base['gallery'] ?? null) ? $base['gallery'] : [], $over['gallery'] ?? null);
        $blocks['form'] = ['enabled' => true, 'title' => (string) ($over['form'] ?? ($base['form']['title'] ?? ''))];
        $blocks['cta'] = ['band' => (string) ($hero['headline'] ?? ''), 'button' => (string) ($over['button'] ?? '')];

        return ['blocks' => $blocks];
    }

    /**
     * @param  list<array<string, mixed>>  $base
     * @return list<array<string, mixed>>
     */
    private static function overlayList(array $base, mixed $over): array
    {
        if (! is_array($over)) {
            return $base;
        }
        foreach ($over as $i => $row) {
            if (! is_array($row)) {
                continue;
            }
            $base[$i] = array_merge(is_array($base[$i] ?? null) ? $base[$i] : [], $row);
        }

        return $base;
    }
}
