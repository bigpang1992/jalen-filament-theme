<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AiCs\AiCsFaq;
use App\Support\AiCs\AiCsSettings;
use App\Support\AppModules;
use Illuminate\Database\Seeder;

class AiCsSeeder extends Seeder
{
    public function run(): void
    {
        if (! AppModules::hasCustomerService()) {
            return;
        }

        AiCsSettings::current();

        if (AiCsFaq::query()->exists()) {
            return;
        }

        $rows = AppModules::hasStorefront()
            ? [
                ['如何查询订单？', '登录会员后，可在智能客服里询问本人订单和售后进度。未登录无法查询订单。', 1],
                ['如何申请售后？', '登录后打开订单详情提交售后。争议或投诉请走帮助页或售后入口，客服对话不会直接退款。', 2],
                ['配送需要几天？', '演示商城的配送说明见帮助与配送页，具体时效以结算页可选方式为准。', 3],
            ]
            : [
                ['如何联系你们？', '可通过页面底部或留言页提交需求，工作时间会尽快回复。演示电话 400-000-1979。', 1],
                ['产品资料在哪里看？', '已发布的产品介绍会出现在产品中心，智能客服只会引用公开说明。', 2],
                ['能否在线改订单？', '官网咨询不会改订单。需要跟进时请留言，由工作人员处理。', 3],
            ];

        foreach ($rows as [$question, $answer, $sort]) {
            AiCsFaq::query()->create([
                'question' => $question,
                'answer' => $answer,
                'is_enabled' => true,
                'sort' => $sort,
            ]);
        }
    }
}
