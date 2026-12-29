<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use App\Support\AppModules;
use App\Support\SiteKind;

final class AiCsHandoff
{
    public static function wantsHuman(string $question, string $answer = ''): bool
    {
        if (preg_match('/\[HANDOFF\]/i', $answer) === 1) {
            return true;
        }

        return preg_match('/转人工|人工客服|找客服|真人客服|真人接听|投诉|举报|human agent|complaint|speak to (a )?person/iu', $question) === 1
            || preg_match('/退款争议|拒退|纠纷|chargeback/iu', $question) === 1;
    }

    public static function reason(string $question, string $answer = ''): string
    {
        $text = $question.' '.$answer;
        if (preg_match('/投诉|纠纷|争议|complaint/iu', $text) === 1) {
            return 'dispute';
        }
        if (preg_match('/退款|refund/iu', $text) === 1) {
            return 'refund';
        }

        return 'human';
    }

    /**
     * @return array{label: string, url: string}
     */
    public static function entry(): array
    {
        if (SiteKind::is(SiteKind::OFFICIAL) || SiteKind::is(SiteKind::LANDING) || AppModules::enabled('cms')) {
            return [
                'label' => (string) __('front_ai_cs.handoff_contact'),
                'url' => route('front.cms.contact'),
            ];
        }
        if (AppModules::hasForum()) {
            return [
                'label' => (string) __('front_ai_cs.handoff_help'),
                'url' => route('front.shop.help'),
            ];
        }

        return [
            'label' => (string) __('front_ai_cs.handoff_help'),
            'url' => AppModules::hasStorefront() ? route('front.shop.help') : url('/'),
        ];
    }

    public static function afterSaleUrl(): ?string
    {
        if (! AppModules::hasStorefront()) {
            return null;
        }

        return route('front.shop.after_sales');
    }
}
