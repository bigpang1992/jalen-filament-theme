<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Support\AiCs\AiCsAsk;
use App\Support\AiCs\AiCsGate;
use App\Support\AiCs\AiCsHandoff;
use App\Support\AiCs\AiCsRateLimit;
use App\Support\AiCs\AiCsSessions;
use App\Support\AiCs\AiCsSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiCsController extends Controller
{
    public function session(Request $request): JsonResponse
    {
        $this->ensureOpen();
        if (AiCsRateLimit::tooManySessions($request)) {
            return response()->json(['message' => __('front_ai_cs.rate_limited')], 429);
        }
        AiCsRateLimit::hitSession($request);
        $session = AiCsSessions::open($request);

        return response()->json($this->payload($session->public_id, AiCsSessions::history($session)));
    }

    public function history(Request $request): JsonResponse
    {
        $this->ensureOpen();
        $rawSid = $request->query('sid');
        $sid = is_string($rawSid) && $rawSid !== '' ? $rawSid : null;
        $session = AiCsSessions::owned($request, $sid);
        if ($session === null) {
            $session = AiCsSessions::open($request);
        }

        return response()->json($this->payload($session->public_id, AiCsSessions::history($session)));
    }

    public function ask(Request $request): JsonResponse
    {
        $this->ensureOpen();
        $max = max(20, (int) config('ai-cs.max_question_chars', 500));
        $data = $request->validate([
            'question' => ['required', 'string', 'max:'.$max],
            'sid' => ['nullable', 'uuid'],
        ]);

        if (AiCsRateLimit::tooManyAsks($request)) {
            return response()->json(['message' => __('front_ai_cs.rate_limited')], 429);
        }
        AiCsRateLimit::hitAsk($request);

        $session = AiCsSessions::owned($request, isset($data['sid']) ? (string) $data['sid'] : null);
        if ($session === null) {
            return response()->json(['message' => __('front_ai_cs.session_denied')], 403);
        }

        $result = AiCsAsk::reply($session, (string) $data['question']);

        return response()->json([
            ...$this->payload($session->public_id, AiCsSessions::history($session)),
            'answer' => $result['answer'],
            'handoff' => $result['handoff'],
            'unavailable' => $result['unavailable'],
            'links' => $result['links'],
        ]);
    }

    private function ensureOpen(): void
    {
        if (! AiCsGate::apiOpen()) {
            abort(404);
        }
    }

    /**
     * @param  list<array{role: string, body: string, at: string}>  $history
     * @return array<string, mixed>
     */
    private function payload(string $publicId, array $history): array
    {
        return [
            'sid' => $publicId,
            'welcome' => AiCsSettings::welcome(),
            'history' => $history,
            'handoff' => AiCsHandoff::entry(),
        ];
    }
}
