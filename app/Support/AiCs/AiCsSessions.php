<?php

declare(strict_types=1);

namespace App\Support\AiCs;

use App\Models\AiCs\AiCsMessage;
use App\Models\AiCs\AiCsSession;
use App\Support\FrontLocale;
use App\Support\ShopMember;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class AiCsSessions
{
    public const SESSION_KEY = 'ai_cs_visitor';

    public static function visitorHash(Request $request): string
    {
        $token = (string) $request->session()->get(self::SESSION_KEY, '');
        if ($token === '' || strlen($token) < 32) {
            $token = bin2hex(random_bytes(24));
            $request->session()->put(self::SESSION_KEY, $token);
        }

        return hash('sha256', $token);
    }

    public static function forgetVisitor(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    public static function open(Request $request): AiCsSession
    {
        $hash = self::visitorHash($request);
        $customerId = ShopMember::id();
        $locale = FrontLocale::normalize(app()->getLocale());

        $session = AiCsSession::query()
            ->where('visitor_hash', $hash)
            ->when($customerId, fn ($q) => $q->where(function ($inner) use ($customerId): void {
                $inner->whereNull('customer_id')->orWhere('customer_id', $customerId);
            }), fn ($q) => $q->whereNull('customer_id'))
            ->orderByDesc('id')
            ->first();

        if ($session instanceof AiCsSession) {
            self::bindCustomer($session, $customerId);
            $session->locale = $locale;
            $session->save();

            return $session;
        }

        return AiCsSession::query()->create([
            'public_id' => (string) Str::uuid(),
            'visitor_hash' => $hash,
            'customer_id' => $customerId,
            'locale' => $locale,
            'ip_hash' => hash('sha256', (string) $request->ip()),
            'last_message_at' => now(),
        ]);
    }

    public static function owned(Request $request, ?string $publicId = null): ?AiCsSession
    {
        $hash = self::visitorHash($request);
        $customerId = ShopMember::id();
        $query = AiCsSession::query()->where('visitor_hash', $hash);
        if (is_string($publicId) && $publicId !== '') {
            $query->where('public_id', $publicId);
        }
        $session = $query->orderByDesc('id')->first();
        if (! $session instanceof AiCsSession) {
            return null;
        }
        if ($session->customer_id !== null && (int) $session->customer_id !== (int) $customerId) {
            return null;
        }
        if ($customerId === null && $session->customer_id !== null) {
            return null;
        }

        self::bindCustomer($session, $customerId);

        return $session;
    }

    /**
     * @return list<array{role: string, body: string, at: string}>
     */
    public static function history(AiCsSession $session): array
    {
        $limit = max(10, (int) config('ai-cs.max_history', 40));
        $rows = $session->messages()->orderByDesc('id')->limit($limit)->get(['role', 'body', 'created_at']);
        $out = [];
        foreach ($rows->reverse() as $row) {
            $out[] = [
                'role' => (string) $row->role,
                'body' => (string) $row->body,
                'at' => optional($row->created_at)?->toIso8601String() ?? '',
            ];
        }

        return $out;
    }

    public static function add(AiCsSession $session, string $role, string $body, ?array $meta = null, ?int $adminId = null): AiCsMessage
    {
        $message = $session->messages()->create([
            'role' => $role,
            'body' => $body,
            'meta' => $meta,
            'admin_user_id' => $adminId,
        ]);
        $session->update(['last_message_at' => now()]);

        return $message;
    }

    private static function bindCustomer(AiCsSession $session, ?int $customerId): void
    {
        if ($customerId === null || $session->customer_id !== null) {
            return;
        }

        $session->customer_id = $customerId;
        $session->save();
    }
}
