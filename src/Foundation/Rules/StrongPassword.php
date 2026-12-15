<?php

namespace Jalen\FilamentTheme\Foundation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StrongPassword implements ValidationRule
{
    private const BLOCKED = [
        'admin123',
        '123456',
        '12345678',
        'password',
        'qwerty123',
        // 禁止误用其它业务仓初始口令
        'tv@8mq!2skp#9xlr',
    ];

    public function __construct(private readonly ?string $email = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $lower = strtolower($value);

        if (mb_strlen($value) < 8) {
            $fail('密码至少需要 8 位字符。');

            return;
        }

        if (in_array($lower, self::BLOCKED, true)) {
            $fail('密码过于常见，请更换更复杂的密码。');

            return;
        }

        if (preg_match('/^(.)\1*$/u', $value) === 1) {
            $fail('密码不能为单一重复字符。');

            return;
        }
    }
}
