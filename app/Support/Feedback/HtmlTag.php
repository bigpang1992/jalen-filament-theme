<?php

declare(strict_types=1);

namespace App\Support\Feedback;

/** 只改写单个开始标签的属性，不重排其余 HTML。 */
final class HtmlTag
{
    private const ATTR = '/\s([^\s=\/>"\']+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?/u';

    /** @param  array<string, string>  $attributes */
    private function __construct(
        public readonly string $name,
        private array $attributes,
        private readonly string $source,
        private bool $dirty = false,
    ) {}

    public static function parse(string $source): self
    {
        preg_match('/^<([a-zA-Z0-9-]+)/', $source, $m);
        $name = strtolower($m[1] ?? '');
        $body = substr($source, strlen($name) + 1, -1);
        preg_match_all(self::ATTR, $body, $matches, PREG_SET_ORDER);
        $attributes = [];
        foreach ($matches as $match) {
            $value = ($match[2] ?? '') !== '' ? $match[2] : (($match[3] ?? '') !== '' ? $match[3] : ($match[4] ?? ''));
            $attributes[strtolower($match[1])] = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return new self($name, $attributes, $source);
    }

    public function get(string $key): ?string
    {
        return $this->attributes[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->attributes);
    }

    public function set(string $key, string $value = ''): void
    {
        $this->attributes[$key] = $value;
        $this->dirty = true;
    }

    public function remove(string $key): void
    {
        if ($this->has($key)) {
            unset($this->attributes[$key]);
            $this->dirty = true;
        }
    }

    public function addClass(string $class): void
    {
        $this->set('class', trim(($this->get('class') ?? '').' '.$class));
    }

    public function render(): string
    {
        if (! $this->dirty) {
            return $this->source;
        }

        $out = '<'.$this->name;
        foreach ($this->attributes as $key => $value) {
            $out .= $value === '' && in_array($key, ['checked', 'selected', 'required', 'disabled', 'readonly', 'multiple', 'hidden', 'open', 'autofocus'], true)
                ? ' '.$key
                : ' '.$key.'="'.e($value).'"';
        }

        return $out.'>';
    }
}
