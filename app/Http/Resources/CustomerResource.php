<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 统一会员 API 资源契约：显式白名单输出，防止泄露密码哈希、余额、欠款与 Stripe ID。
 */
final class CustomerResource extends JsonResource
{
    /**
     * @return array{id: int|string|null, name: string|null, email: string|null, type: string}
     */
    public function toArray(Request $request): array
    {
        $user = $this->resource;

        return [
            'id' => method_exists($user, 'getAuthIdentifier') ? $user->getAuthIdentifier() : ($user->id ?? null),
            'name' => $user->name ?? null,
            'email' => $user->email ?? null,
            'type' => class_basename($user),
        ];
    }
}
