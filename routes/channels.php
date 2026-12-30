<?php

declare(strict_types=1);

use App\Models\Shop\Customer;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('shop.customer.{id}', static function (mixed $user, int|string $id): bool {
    return $user instanceof Customer && (int) $user->id === (int) $id;
}, ['guards' => ['shop']]);

Broadcast::channel('forum.customer.{id}', static function (mixed $user, int|string $id): bool {
    return $user instanceof Customer && (int) $user->id === (int) $id;
}, ['guards' => ['shop']]);
