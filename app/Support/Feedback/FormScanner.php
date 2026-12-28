<?php

declare(strict_types=1);

namespace App\Support\Feedback;

/** 扫描页面里的表单与控件位置。 */
final class FormScanner
{
    private const TAG = '/<(script|style|template)\b.*?<\/\1>|<!--.*?-->|<(\/?)(form|input|select|textarea|label|fieldset|details|button|ul|div)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/is';

    /** @var list<array{tag: HtmlTag, start: int, end: int, close: ?int, closeEnd: ?int, form: ?int, label: ?int, fieldset: ?int, details: list<int>, group: ?int}> */
    public array $nodes = [];

    /** @var list<int> */
    private array $forms = [];

    /** @var array<string, int> */
    private array $formIds = [];

    /** @var array<int, list<int>> */
    private array $controls = [];

    public function __construct(private readonly string $html)
    {
        $this->scan();
        $this->index();
    }

    private function index(): void
    {
        foreach ($this->nodes as $index => $node) {
            if ($node['tag']->name !== 'form') {
                continue;
            }
            $this->forms[] = $index;
            if (($id = $node['tag']->get('id')) !== null) {
                $this->formIds[$id] = $index;
            }
        }
        foreach ($this->nodes as $index => $node) {
            if (! in_array($node['tag']->name, ['input', 'select', 'textarea'], true) || $node['tag']->get('name') === null) {
                continue;
            }
            $owner = $this->owner($index);
            if ($owner !== null) {
                $this->controls[$owner][] = $index;
            }
        }
    }

    private function scan(): void
    {
        preg_match_all(self::TAG, $this->html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $stack = [];
        foreach ($matches as $match) {
            if (! isset($match[3])) {
                continue;
            }
            [$source, $offset] = $match[0];
            $name = strtolower($match[3][0]);
            if ($match[2][0] === '/') {
                $this->close($stack, $name, $offset, $offset + strlen($source));

                continue;
            }

            $index = count($this->nodes);
            $this->nodes[] = [
                'tag' => HtmlTag::parse($source),
                'start' => $offset,
                'end' => $offset + strlen($source),
                'close' => null,
                'closeEnd' => null,
                'form' => $this->nearest($stack, 'form'),
                'label' => $this->nearest($stack, 'label'),
                'fieldset' => $this->nearest($stack, 'fieldset'),
                'details' => array_values(array_filter($stack, fn (int $i): bool => $this->nodes[$i]['tag']->name === 'details')),
                'group' => $this->nearest($stack, 'ul') ?? $this->nearest($stack, 'div'),
            ];
            if ($name === 'input') {
                continue;
            }
            if ($name === 'textarea' || $name === 'select') {
                $close = stripos($this->html, '</'.$name.'>', $offset);
                if ($close !== false) {
                    $this->nodes[$index]['close'] = $close;
                    $this->nodes[$index]['closeEnd'] = $close + strlen($name) + 3;
                }

                continue;
            }
            $stack[] = $index;
        }
    }

    /** @param  list<int>  $stack */
    private function close(array &$stack, string $name, int $start, int $end): void
    {
        for ($i = count($stack) - 1; $i >= 0; $i--) {
            $index = $stack[$i];
            if ($this->nodes[$index]['tag']->name !== $name) {
                continue;
            }
            $this->nodes[$index]['close'] = $start;
            $this->nodes[$index]['closeEnd'] = $end;
            array_splice($stack, $i);

            return;
        }
    }

    /** @param  list<int>  $stack */
    private function nearest(array $stack, string $name): ?int
    {
        for ($i = count($stack) - 1; $i >= 0; $i--) {
            if ($this->nodes[$stack[$i]]['tag']->name === $name) {
                return $stack[$i];
            }
        }

        return null;
    }

    /** @return list<int> */
    public function forms(): array
    {
        return $this->forms;
    }

    public function owner(int $index): ?int
    {
        $node = $this->nodes[$index];
        $linked = $node['tag']->get('form');

        return $linked === null ? $node['form'] : ($this->formIds[$linked] ?? null);
    }

    /** @return list<int> */
    public function controls(int $form): array
    {
        return $this->controls[$form] ?? [];
    }

    /** @return list<string> */
    public function targets(int $form): array
    {
        $targets = [FrontFeedback::path((string) $this->nodes[$form]['tag']->get('action'))];
        foreach ($this->nodes as $index => $node) {
            $alt = $node['tag']->get('formaction');
            if ($alt !== null && $this->owner($index) === $form) {
                $targets[] = FrontFeedback::path($alt);
            }
        }

        return $targets;
    }

    public function inner(int $index): string
    {
        $node = $this->nodes[$index];

        return $node['close'] === null ? '' : substr($this->html, $node['end'], $node['close'] - $node['end']);
    }
}
