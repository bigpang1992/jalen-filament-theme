<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use App\Models\AiCs\AiCsMessage;
use App\Models\AiCs\AiCsSession;
use App\Support\FrontLocale;
use App\Support\Shared\BusinessEventLogger;
use Illuminate\Support\Facades\Log;
use Jalen\FilamentTheme\Ai\AiChatClient;
use Jalen\FilamentTheme\Ai\Models\AiSetting;

final class AiCsAsk
{
    /**
     * @return array{answer: string, handoff: bool, links: list<array{label: string, url: string}>, unavailable: bool}
     */
    public static function reply(AiCsSession $session, string $question): array
    {
        $question = trim($question);
        $locale = FrontLocale::normalize(app()->getLocale());
        $hits = AiCsRetriever::search($question);
        $facts = AiCsPrivateFacts::forQuestion($question);
        $links = [AiCsHandoff::entry()];
        $after = AiCsHandoff::afterSaleUrl();
        if ($after !== null) {
            $links[] = ['label' => (string) __('front_ai_cs.handoff_after_sale'), 'url' => $after];
        }

        if (! AiSetting::current()->isReady()) {
            $answer = (string) __('front_ai_cs.ai_unavailable');
            self::store($session, $question, $answer, true, $hits);

            return ['answer' => $answer, 'handoff' => true, 'links' => $links, 'unavailable' => true];
        }

        try {
            $raw = AiChatClient::fromCurrent()->chat(self::messages($session, $question, $hits, $facts, $locale), 0.3);
        } catch (\Throwable $e) {
            Log::warning('ai-cs chat failed', ['message' => $e->getMessage()]);
            BusinessEventLogger::record('aics', 'ask.failed', ['error_class' => $e::class], 'warning');
            $answer = (string) __('front_ai_cs.ai_failed');
            self::store($session, $question, $answer, true, $hits);

            return ['answer' => $answer, 'handoff' => true, 'links' => $links, 'unavailable' => true];
        }

        $handoff = AiCsHandoff::wantsHuman($question, $raw);
        $answer = self::plain($raw);
        if ($handoff) {
            $session->needs_human = true;
            $session->human_reason = AiCsHandoff::reason($question, $raw);
            $answer .= "\n".__('front_ai_cs.handoff_hint');
        }
        self::store($session, $question, $answer, $handoff, $hits);
        BusinessEventLogger::record('aics', $handoff ? 'ask.handoff' : 'ask.completed', [
            'session_id' => (int) $session->id,
            'hits' => count($hits),
            'has_private_facts' => $facts !== '',
        ]);

        return ['answer' => $answer, 'handoff' => $handoff, 'links' => $links, 'unavailable' => false];
    }

    /**
     * @param  list<array{heading: string, body: string, source: string, score: float}>  $hits
     * @return list<array{role: string, content: string}>
     */
    private static function messages(AiCsSession $session, string $question, array $hits, string $facts, string $locale): array
    {
        $context = [];
        foreach ($hits as $hit) {
            $context[] = '【'.$hit['heading'].'】'.$hit['body'];
        }
        $history = [];
        foreach (AiCsSessions::history($session) as $row) {
            if (! in_array($row['role'], [AiCsMessage::ROLE_USER, AiCsMessage::ROLE_ASSISTANT, AiCsMessage::ROLE_STAFF], true)) {
                continue;
            }
            $history[] = ($row['role'] === AiCsMessage::ROLE_USER ? '访客：' : '客服：').$row['body'];
        }

        $system = implode("\n", [
            '你是本站客服，只能根据提供的资料回答，禁止编造订单、库存或内部备注。',
            '用纯文本回答，不要输出 HTML 或 Markdown 链接语法。',
            '回答语言必须使用：'.$locale,
            '不能修改订单、退款、发货，也不能查询他人资料。',
            '资料不足、投诉、退款争议或用户要求人工时，在回答末尾单独写 [HANDOFF]。',
            '付费内容正文不会出现在资料中，不要猜测正文。',
        ]);

        $user = "资料：\n".($context === [] ? '（暂无匹配资料）' : implode("\n\n", $context));
        if ($facts !== '') {
            $user .= "\n\n".$facts;
        }
        if ($history !== []) {
            $user .= "\n\n最近对话：\n".implode("\n", array_slice($history, -8));
        }
        $user .= "\n\n访客问题：".$question;

        return [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ];
    }

    /**
     * @param  list<array{heading: string, body: string, source: string, score: float}>  $hits
     */
    private static function store(AiCsSession $session, string $question, string $answer, bool $handoff, array $hits): void
    {
        AiCsSessions::add($session, AiCsMessage::ROLE_USER, $question);
        AiCsSessions::add($session, AiCsMessage::ROLE_ASSISTANT, $answer, [
            'handoff' => $handoff,
            'sources' => array_map(static fn (array $hit): string => $hit['source'].':'.$hit['heading'], $hits),
        ]);
    }

    private static function plain(string $text): string
    {
        $text = str_replace('[HANDOFF]', '', $text);
        $text = AiCsPlainText::fromHtml($text);

        return AiCsPlainText::clip($text, 2000);
    }
}
