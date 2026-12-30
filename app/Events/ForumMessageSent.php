<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Forum\ForumMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * 论坛私信发送事件：启用 Reverb/Pusher 广播驱动时自动推送给收件人私有频道。
 */
final class ForumMessageSent implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public readonly int $recipientId,
        public readonly int $conversationId,
        public readonly int $messageId,
        public readonly int $senderId,
        public readonly string $preview,
        public readonly string $sentAt,
    ) {}

    public static function fromMessage(ForumMessage $message, int $recipientId): self
    {
        return new self(
            recipientId: $recipientId,
            conversationId: (int) $message->conversation_id,
            messageId: (int) $message->id,
            senderId: (int) $message->sender_id,
            preview: mb_substr((string) $message->body, 0, 80),
            sentAt: (string) ($message->created_at?->toIso8601String() ?? now()->toIso8601String()),
        );
    }

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('forum.customer.'.$this->recipientId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'forum.message.sent';
    }

    /** @return array<string, int|string> */
    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'message_id' => $this->messageId,
            'sender_id' => $this->senderId,
            'preview' => $this->preview,
            'sent_at' => $this->sentAt,
        ];
    }
}
