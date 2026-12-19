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
                    'brand' => '金桥优选',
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
            ],
        ];
    }
}
