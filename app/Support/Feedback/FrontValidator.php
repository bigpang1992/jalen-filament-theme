<?php

declare(strict_types=1);

namespace App\Support\Feedback;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/** 只在前台路由生效，保证提示里不出现原始字段名。 */
final class FrontValidator extends Validator
{
    private const REQUIRED = [
        'required', 'filled', 'present', 'present_if', 'present_unless', 'present_with', 'present_with_all',
        'required_if', 'required_if_accepted', 'required_if_declined', 'required_unless',
        'required_with', 'required_with_all', 'required_without', 'required_without_all',
    ];

    private const CHOICE_INVALID = ['integer', 'numeric', 'string', 'array', 'min', 'max', 'in', 'enum', 'exists'];

    public static function register(): void
    {
        ValidatorFactory::resolver(static function ($translator, array $data, array $rules, array $messages, array $attributes): Validator {
            $class = self::isFrontRequest(request()) ? self::class : Validator::class;

            return new $class($translator, $data, $rules, $messages, $attributes);
        });
    }

    public static function isFrontRequest(Request $request): bool
    {
        $name = (string) $request->route()?->getName();

        return str_starts_with($name, 'front.') && ! str_starts_with($name, 'front.visual.');
    }

    public function getDisplayableAttribute($attribute)
    {
        $attribute = (string) $attribute;
        if (FrontFields::has($attribute) || ! isset($this->customAttributes[$attribute])) {
            $context = FrontFields::contextFor(request()->route()?->getName(), $this->getData());

            return FrontFields::label($attribute, $context);
        }

        return $this->customAttributes[$attribute];
    }

    protected function getMessage($attribute, $rule)
    {
        $field = (string) $this->replacePlaceholderInString($attribute);
        $inline = $this->getInlineMessage($field, $rule);
        if ($inline !== null) {
            return $inline;
        }

        $name = Str::snake((string) $rule);
        $custom = $this->frontMessage($field, $name);

        return $custom ?? parent::getMessage($attribute, $rule);
    }

    private function frontMessage(string $field, string $rule): ?string
    {
        if (FrontFields::isInternal($field)) {
            return (string) __('front_feedback.rules.stale');
        }

        $root = FrontFields::root($field);
        if ($root === 'username' && $rule === 'regex') {
            return (string) __('front_feedback.custom.username_regex');
        }
        if ($root === 'confirm' && in_array($rule, ['accepted', 'accepted_if', 'required'], true)) {
            return (string) __('front_feedback.custom.confirm_accepted');
        }

        if (in_array($rule, self::REQUIRED, true)) {
            return match (true) {
                FrontFields::isChoice($root) => (string) __('front_feedback.rules.choose'),
                FrontFields::isToggle($root) => (string) __('validation.accepted'),
                FrontFields::isFile($root) => (string) __('front_feedback.rules.upload'),
                default => null,
            };
        }

        if (FrontFields::isChoice($root) && in_array($rule, self::CHOICE_INVALID, true)) {
            $isListSize = in_array($rule, ['min', 'max'], true) && $field === $root && $this->hasRule($field, ['Array']);

            return $isListSize ? null : (string) __('validation.in');
        }

        return null;
    }
}
