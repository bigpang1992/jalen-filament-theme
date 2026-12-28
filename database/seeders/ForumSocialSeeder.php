<?php

namespace Database\Seeders;

use App\Models\Forum\ForumConversation;
use App\Models\Forum\ForumConversationMember;
use App\Models\Forum\ForumFollow;
use App\Models\Forum\ForumMessage;
use App\Models\Forum\ForumProfile;
use App\Support\Forum\ForumCounters;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ForumSocialSeeder extends Seeder
{
    private const FOLLOWS = [
        ['muhe', 'linxi'],
        ['linxi', 'muhe'],
        ['qinghe', 'linxi'],
        ['azhe', 'muhe'],
        ['demo_buyer', 'linxi'],
        ['demo_buyer', 'qinghe'],
        ['qinghe', 'demo_buyer'],
    ];

    public function run(): void
    {
        $ids = ForumProfile::query()
            ->whereIn('username', ['linxi', 'muhe', 'qinghe', 'azhe', 'demo_buyer'])
            ->pluck('customer_id', 'username')
            ->map(fn ($id): int => (int) $id)
            ->all();
        if ($ids === []) {
            return;
        }

        DB::transaction(function () use ($ids): void {
            foreach (self::FOLLOWS as [$from, $to]) {
                if (isset($ids[$from], $ids[$to])) {
                    $this->follow($ids[$from], $ids[$to]);
                }
            }
            $guest = $ids['demo_buyer'] ?? $ids['muhe'] ?? null;
            if (isset($ids['linxi']) && $guest !== null) {
                $this->conversation($ids['linxi'], $guest);
            }
            ForumProfile::query()
                ->whereIn('customer_id', array_values(array_intersect_key($ids, array_flip(['linxi', 'muhe', 'qinghe']))))
                ->whereNull('last_active_at')
                ->toBase()
                ->update(['last_active_at' => now()]);
        });
    }

    private function follow(int $from, int $to): void
    {
        $row = ForumFollow::query()->firstOrCreate(['follower_id' => $from, 'followee_id' => $to]);
        if (! $row->wasRecentlyCreated) {
            return;
        }
        ForumCounters::bump(ForumProfile::query()->where('customer_id', $from), 'following_count', 1);
        ForumCounters::bump(ForumProfile::query()->where('customer_id', $to), 'follower_count', 1);
    }

    private function conversation(int $host, int $guest): void
    {
        if (ForumConversation::query()->between($host, $guest)->exists()) {
            return;
        }
        $conversation = ForumConversation::query()->create(['user_low_id' => min($host, $guest), 'user_high_id' => max($host, $guest)]);
        $lines = [
            [$host, '欢迎来到社区，有问题可以随时找我。', true],
            [$guest, '谢谢！我刚买了台灯，想看看大家的使用心得。', true],
            [$host, '可以去评测版块看看，那里有不少真实体验。', false],
        ];
        $last = null;
        foreach ($lines as $i => [$sender, $body, $read]) {
            $at = now()->subMinutes(30 - $i * 5);
            $last = ForumMessage::query()->create([
                'conversation_id' => $conversation->id,
                'sender_id' => $sender,
                'body' => $body,
                'read_at' => $read ? $at : null,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }
        $conversation->forceFill(['last_message_id' => $last->id, 'last_message_at' => $last->created_at])->save();
        foreach ([[$host, $guest, 0], [$guest, $host, 1]] as [$me, $peer, $unread]) {
            ForumConversationMember::query()->create([
                'conversation_id' => $conversation->id,
                'customer_id' => $me,
                'peer_id' => $peer,
                'unread_count' => $unread,
                'last_message_at' => $last->created_at,
            ]);
        }
    }
}
