<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Support\ZhTw;

/** 论坛商城演示数据（全部虚构）。 */
final class ForumShopDemo
{
    private const LOCALES = ['en', 'es', 'fr', 'de', 'ja', 'ar'];

    /**
     * @param  array<string, string>  $zh
     * @param  array<string, list<string>>  $translations  字段 => 按 LOCALES 顺序的译文
     * @return array<string, array<string, string>>
     */
    public static function i18n(array $zh, array $translations): array
    {
        $out = ['zh_TW' => ZhTw::convert($zh)];
        foreach ($translations as $field => $values) {
            foreach ($values as $index => $value) {
                $out[self::LOCALES[$index]][$field] = $value;
            }
        }

        return $out;
    }

    /** @return list<array{name: string, names: list<string>, min_exp: int, threads: int, replies: int, discount?: bool}> */
    public static function groups(): array
    {
        return [
            ['name' => '新手上路', 'names' => ['Newcomer', 'Novato', 'Débutant', 'Neuling', 'ビギナー', 'مبتدئ'], 'min_exp' => 0, 'threads' => 5, 'replies' => 30],
            ['name' => '注册会员', 'names' => ['Member', 'Miembro', 'Membre', 'Mitglied', 'メンバー', 'عضو'], 'min_exp' => 50, 'threads' => 10, 'replies' => 60],
            ['name' => '活跃会员', 'names' => ['Regular', 'Habitual', 'Habitué', 'Stammgast', '常連', 'عضو نشط'], 'min_exp' => 200, 'threads' => 20, 'replies' => 100, 'discount' => true],
            ['name' => '资深会员', 'names' => ['Veteran', 'Veterano', 'Vétéran', 'Veteran', 'ベテラン', 'عضو مخضرم'], 'min_exp' => 800, 'threads' => 0, 'replies' => 0, 'discount' => true],
        ];
    }

    /**
     * @return list<array{slug: string, parent: ?string, name: string, names: list<string>, description: string, en: string, access?: string}>
     */
    public static function boards(): array
    {
        return [
            ['slug' => 'community', 'parent' => null, 'name' => '社区广场', 'names' => ['Community', 'Comunidad', 'Communauté', 'Community', 'コミュニティ', 'المجتمع'], 'description' => '公告、闲聊与新人报到', 'en' => 'News, chat and introductions'],
            ['slug' => 'notice', 'parent' => 'community', 'name' => '站务公告', 'names' => ['Announcements', 'Anuncios', 'Annonces', 'Ankündigungen', 'お知らせ', 'الإعلانات'], 'description' => '社区规则与活动通知', 'en' => 'Rules and event notices'],
            ['slug' => 'lounge', 'parent' => 'community', 'name' => '闲聊茶馆', 'names' => ['Lounge', 'Charla', 'Salon', 'Plauderecke', '雑談', 'دردشة'], 'description' => '随便聊聊今天的新鲜事', 'en' => 'Casual talk about anything'],
            ['slug' => 'market', 'parent' => null, 'name' => '好物交流', 'names' => ['Gear Talk', 'Productos', 'Bons plans', 'Produkttalk', 'アイテム交流', 'المنتجات'], 'description' => '晒单、测评与选购建议', 'en' => 'Reviews and buying advice'],
            ['slug' => 'reviews', 'parent' => 'market', 'name' => '晒单测评', 'names' => ['Reviews', 'Reseñas', 'Avis', 'Testberichte', 'レビュー', 'المراجعات'], 'description' => '分享真实使用体验', 'en' => 'Share how products really perform'],
            ['slug' => 'digital-gear', 'parent' => 'reviews', 'name' => '数码配件', 'names' => ['Digital Gear', 'Accesorios', 'Accessoires', 'Zubehör', 'デジタル小物', 'ملحقات رقمية'], 'description' => '线材、支架与桌面设备', 'en' => 'Cables, stands and desk gear'],
            ['slug' => 'home-life', 'parent' => 'market', 'name' => '居家生活', 'names' => ['Home Life', 'Hogar', 'Maison', 'Wohnen', '暮らし', 'الحياة المنزلية'], 'description' => '收纳、茶饮与日常好物', 'en' => 'Storage, tea and daily finds'],
            ['slug' => 'knowledge', 'parent' => null, 'name' => '知识工坊', 'names' => ['Workshop', 'Taller', 'Atelier', 'Werkstatt', 'ワークショップ', 'ورشة المعرفة'], 'description' => '教程、经验与付费专栏', 'en' => 'Guides, tips and paid columns'],
            ['slug' => 'guides', 'parent' => 'knowledge', 'name' => '经验教程', 'names' => ['Guides', 'Guías', 'Guides', 'Anleitungen', 'ガイド', 'الأدلة'], 'description' => '可复用的方法与清单', 'en' => 'Reusable methods and checklists'],
            ['slug' => 'club', 'parent' => 'knowledge', 'name' => '会员俱乐部', 'names' => ['Members Club', 'Club de socios', 'Club membres', 'Mitgliederclub', '会員クラブ', 'نادي الأعضاء'], 'description' => '仅登录会员可见', 'en' => 'Visible to signed-in members', 'access' => 'member'],
        ];
    }

    /** @return array<string, list<array{0: string, 1: list<string>}>> */
    public static function types(): array
    {
        return [
            'reviews' => [
                ['开箱', ['Unboxing', 'Unboxing', 'Déballage', 'Unboxing', '開封', 'فتح العلبة']],
                ['测评', ['Review', 'Reseña', 'Test', 'Test', '評価', 'تقييم']],
            ],
            'guides' => [
                ['教程', ['Tutorial', 'Tutorial', 'Tutoriel', 'Tutorial', 'チュートリアル', 'درس']],
                ['专栏', ['Column', 'Columna', 'Chronique', 'Kolumne', 'コラム', 'عمود']],
            ],
            'lounge' => [
                ['投票', ['Poll', 'Encuesta', 'Sondage', 'Umfrage', '投票', 'استطلاع']],
                ['日常', ['Daily', 'Diario', 'Quotidien', 'Alltag', '日常', 'يومي']],
            ],
        ];
    }

    /** @return array<string, array{email: string, exp: int, signature: string}> */
    public static function members(): array
    {
        return [
            'linxi' => ['email' => 'linxi@example.com', 'exp' => 900, 'signature' => '社区版主，欢迎来聊。'],
            'muhe' => ['email' => 'muhe@example.com', 'exp' => 420, 'signature' => '桌面整理爱好者'],
            'qinghe' => ['email' => 'qinghe@example.com', 'exp' => 260, 'signature' => '喝茶与写字'],
            'azhe' => ['email' => 'azhe@example.com', 'exp' => 120, 'signature' => '数码配件收集者'],
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function threads(): array
    {
        return [
            ['board' => 'notice', 'author' => 'linxi', 'title' => '欢迎来到 Jalen社区：新人必读', 'sticky' => true, 'body' => "## 社区约定\n\n- 友善交流，分享真实体验\n- 发帖、回复和签到都能获得积分\n- 积分可在商城结算时抵扣\n\n> 这是一个演示社区，所有品牌与联系方式均为虚构。", 'replies' => [['muhe', '收到，期待更多活动。'], ['azhe', '新人报到！']]],
            ['board' => 'reviews', 'author' => 'muhe', 'type' => '测评', 'product' => 'desk-lamp', 'digest' => true, 'title' => '护眼台灯用了一个月，聊聊真实感受', 'body' => "最近一直在用这盏台灯。\n\n## 优点\n\n1. 三档亮度切换顺手\n2. 光线均匀，长时间阅读不刺眼\n\n## 小遗憾\n\n底座略重，搬家时要注意。", 'replies' => [['qinghe', '我也在用，阅读档最舒服。'], ['azhe', '请问灯臂稳吗？'], ['muhe', '很稳，调好角度不会下垂。']]],
            ['board' => 'digital-gear', 'author' => 'azhe', 'product' => 'phone-stand', 'title' => '铝合金手机支架：视频会议的好帮手', 'body' => '支架角度可以微调，底部有防滑垫。放在桌面上开会很方便。', 'replies' => [['muhe', '桌面搭配很协调。']]],
            ['board' => 'home-life', 'author' => 'qinghe', 'product' => 'oolong-tin', 'title' => '秋天泡一壶乌龙茶的小技巧', 'body' => "水温稍高一些，第一泡快速出汤。\n\n- 茶量约 5 克\n- 每泡递增 10 秒", 'replies' => [['linxi', '周末试试。'], ['buyer', '收藏了。']]],
            ['board' => 'lounge', 'author' => 'linxi', 'type' => '投票', 'title' => '你最希望社区下一期活动是什么？', 'body' => '大家投一票，票数最高的活动下个月安排。', 'poll' => ['晒单征集', '写作挑战', '线下茶会'], 'replies' => [['azhe', '我投晒单征集。']]],
            ['board' => 'guides', 'author' => 'muhe', 'type' => '教程', 'title' => '十分钟整理桌面的清单', 'body' => "1. 清空桌面\n2. 按使用频率分区\n3. 线材集中收纳\n4. 只留当天要用的物品", 'replies' => [['qinghe', '照着做了一遍，清爽很多。']]],
            ['board' => 'guides', 'author' => 'qinghe', 'type' => '专栏', 'price' => 9.9, 'preview' => '这是一份从选茶、存茶到冲泡的完整入门笔记。前半部分免费阅读，完整清单购买后解锁。', 'title' => '家庭茶席入门：选茶、存茶与冲泡全流程', 'body' => "## 选茶\n\n先从一种茶类开始，每次只比较两款。\n\n## 存茶\n\n避光、防潮、远离异味。\n\n## 冲泡\n\n记录水温、投茶量与时间，逐步找到自己的口味。", 'replies' => [['linxi', '内容很扎实，推荐。']], 'images' => ['preview' => 'categories/tea.jpg', 'body' => 'products/oolong-tin.jpg', 'reply' => 'products/oolong-tin-2.jpg']],
            ['board' => 'reviews', 'author' => 'buyer', 'type' => '开箱', 'product' => 'canvas-tote', 'title' => '帆布托特包开箱', 'body' => '包身挺括，通勤装下电脑和水杯刚刚好。', 'replies' => [['muhe', '颜色很好看。']]],
            ['board' => 'lounge', 'author' => 'azhe', 'type' => '日常', 'title' => '周末去郊外散步，拍了几张照片', 'body' => '天气很好，沿着河边走了一个下午。', 'replies' => []],
            ['board' => 'club', 'author' => 'linxi', 'title' => '会员专属：本月选品预告', 'body' => '本月将上新几款数字内容和桌面好物。', 'replies' => []],
        ];
    }
}
