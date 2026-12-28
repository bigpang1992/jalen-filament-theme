<?php

declare(strict_types=1);

namespace App\Support\Feedback;

/** 把字段错误和已填内容写回提交失败的表单。 */
final class FormDecorator
{
    /** @var array<string, string> field => control id */
    public array $anchors = [];

    /** @var array<int, string> offset => markup */
    private array $inserts = [];

    /** @var array<int, string> node => inner html */
    private array $inners = [];

    private FormScanner $scanner;

    /**
     * @param  array<string, string>  $errors
     * @param  array<string, mixed>  $old
     */
    public function decorate(string $html, array $errors, array $old, ?string $submitted): string
    {
        $this->scanner = new FormScanner($html);
        $form = $this->findForm($errors, $old, $submitted);
        if ($form === null) {
            return $html;
        }

        $controls = $this->scanner->controls($form);
        if ($old !== [] && $submitted !== null) {
            foreach ($controls as $index) {
                $this->restore($index, $old);
            }
        }

        foreach ($errors as $field => $message) {
            $targets = $this->visibleControls($controls, $field);
            if ($targets === [] && $this->hasHidden($controls, $field)) {
                $targets = $this->visibleElsewhere($form, $field);
            }
            if ($targets !== []) {
                $this->mark($field, $message, $targets);
            }
        }

        return $this->rebuild($html);
    }

    /**
     * @param  array<string, string>  $errors
     * @param  array<string, mixed>  $old
     */
    private function findForm(array $errors, array $old, ?string $submitted): ?int
    {
        $best = null;
        $bestScore = -1;
        foreach ($this->scanner->forms() as $form) {
            if (strtolower((string) $this->tag($form)->get('method')) !== 'post') {
                continue;
            }
            $score = $this->score($form, $errors, $old, $submitted);
            if ($score > $bestScore) {
                [$best, $bestScore] = [$form, $score];
            }
        }

        return $bestScore > 0 ? $best : null;
    }

    /**
     * @param  array<string, string>  $errors
     * @param  array<string, mixed>  $old
     */
    private function score(int $form, array $errors, array $old, ?string $submitted): int
    {
        if ($submitted !== null && ! in_array($submitted, $this->scanner->targets($form), true)) {
            return 0;
        }

        $score = $submitted !== null ? 100 : 0;
        foreach ($this->scanner->controls($form) as $index) {
            $field = $this->field($index);
            if (isset($errors[$field])) {
                $score += 2;
            }
            if ($this->type($index) !== 'hidden' || ! array_key_exists($field, $old) || ! is_scalar($old[$field])) {
                continue;
            }
            $score += (string) $this->tag($index)->get('value') === (string) $old[$field] ? 1 : 0;
        }

        return $score;
    }

    /** @param  array<string, mixed>  $old */
    private function restore(int $index, array $old): void
    {
        $tag = $this->tag($index);
        $field = $this->field($index);
        $type = $this->type($index);
        if (in_array($type, ['hidden', 'password', 'file', 'submit', 'button'], true) || FrontFields::isSensitive($field) || FrontFields::isInternal($field)) {
            return;
        }

        $present = array_key_exists($field, $old);
        $value = $old[$field] ?? null;
        if ($type === 'checkbox' || $type === 'radio') {
            if (! $present && $type === 'radio') {
                return;
            }
            $values = array_map('strval', array_filter((array) $value, 'is_scalar'));
            in_array($tag->get('value') ?? 'on', $values, true) ? $tag->set('checked') : $tag->remove('checked');

            return;
        }
        if (! $present || ($value !== null && ! is_scalar($value))) {
            return;
        }

        $text = (string) $value;
        match ($tag->name) {
            'textarea' => $this->inners[$index] = e($text),
            'select' => $this->inners[$index] = $this->selectOption($this->scanner->inner($index), $text),
            default => $tag->set('value', $text),
        };
    }

    private function selectOption(string $inner, string $value): string
    {
        return (string) preg_replace_callback('/<option\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/i', static function (array $m) use ($value): string {
            $option = HtmlTag::parse($m[0]);
            ($option->get('value') ?? '') === $value ? $option->set('selected') : $option->remove('selected');

            return $option->render();
        }, $inner);
    }

    /**
     * @param  list<int>  $controls
     * @return list<int>
     */
    private function visibleControls(array $controls, string $field): array
    {
        if (FrontFields::isInternal($field)) {
            return [];
        }

        return array_values(array_filter($controls, function (int $index) use ($field): bool {
            $tag = $this->tag($index);

            return $this->field($index) === $field
                && $this->type($index) !== 'hidden'
                && ! $tag->has('hidden')
                && ! $tag->has('disabled')
                && $tag->get('tabindex') !== '-1';
        }));
    }

    /** @param  list<int>  $controls */
    private function hasHidden(array $controls, string $field): bool
    {
        foreach ($controls as $index) {
            if ($this->field($index) === $field && $this->type($index) === 'hidden') {
                return true;
            }
        }

        return false;
    }

    /** @return list<int> 结算页的优惠券、积分由旁边的 GET 表单填写。 */
    private function visibleElsewhere(int $form, string $field): array
    {
        foreach ($this->scanner->forms() as $other) {
            if ($other === $form || strtolower((string) $this->tag($other)->get('method')) !== 'get') {
                continue;
            }
            $found = $this->visibleControls($this->scanner->controls($other), $field);
            if ($found !== []) {
                return $found;
            }
        }

        return [];
    }

    /** @param  list<int>  $targets */
    private function mark(string $field, string $message, array $targets): void
    {
        $slug = preg_replace('/[^a-z0-9_-]/i', '-', $field);
        $errorId = 'jf-error-'.$slug;
        $first = $this->tag($targets[0]);
        if ($first->get('id') === null) {
            $first->set('id', 'jf-field-'.$slug);
        }
        $this->anchors[$field] = (string) $first->get('id');

        foreach ($targets as $index) {
            $tag = $this->tag($index);
            $tag->set('aria-invalid', 'true');
            $tag->set('aria-describedby', trim(($tag->get('aria-describedby') ?? '').' '.$errorId));
            $tag->addClass('jf-invalid');
            foreach ($this->scanner->nodes[$index]['details'] as $details) {
                $this->tag($details)->set('open');
            }
        }

        $markup = '<span class="jf-field-error" id="'.e($errorId).'" aria-hidden="true">'.e($message).'</span>';
        $offset = $this->errorOffset($targets);
        $this->inserts[$offset] = ($this->inserts[$offset] ?? '').$markup;
    }

    /** @param  list<int>  $targets */
    private function errorOffset(array $targets): int
    {
        $last = $targets[count($targets) - 1];
        $node = $this->scanner->nodes[$last];
        $type = $this->type($last);
        if ($type !== 'checkbox' && $type !== 'radio') {
            return $node['closeEnd'] ?? $node['end'];
        }

        if ($node['form'] === null) {
            $owner = $this->scanner->owner($last);

            return $owner !== null ? ($this->scanner->nodes[$owner]['close'] ?? $node['end']) : $node['end'];
        }
        if (count($targets) > 1 && $node['fieldset'] !== null) {
            $fieldset = $this->scanner->nodes[$node['fieldset']];
            if ($fieldset['close'] !== null && $this->onlyGroup($node['fieldset'], $targets)) {
                return $fieldset['close'];
            }
        }
        if (count($targets) > 1 && $node['group'] !== null && $this->scanner->nodes[$node['group']]['closeEnd'] !== null) {
            $group = $this->scanner->nodes[$node['group']];
            $first = $this->scanner->nodes[$targets[0]];
            if ($first['start'] > $group['start']) {
                return $group['tag']->name === 'ul' ? $group['closeEnd'] : $group['close'];
            }
        }
        if ($node['label'] !== null && $this->scanner->nodes[$node['label']]['closeEnd'] !== null) {
            return $this->scanner->nodes[$node['label']]['closeEnd'];
        }

        return $node['end'];
    }

    /** @param  list<int>  $targets */
    private function onlyGroup(int $fieldset, array $targets): bool
    {
        foreach ($this->scanner->nodes as $index => $node) {
            if ($node['fieldset'] === $fieldset && in_array($node['tag']->name, ['input', 'select', 'textarea'], true) && ! in_array($index, $targets, true)) {
                return false;
            }
        }

        return true;
    }

    private function rebuild(string $html): string
    {
        $edits = [];
        foreach ($this->scanner->nodes as $index => $node) {
            $rendered = $node['tag']->render();
            if ($rendered !== substr($html, $node['start'], $node['end'] - $node['start'])) {
                $edits[] = [$node['start'], $node['end'], $rendered];
            }
            if (isset($this->inners[$index]) && $node['close'] !== null) {
                $edits[] = [$node['end'], $node['close'], $this->inners[$index]];
            }
        }
        foreach ($this->inserts as $offset => $markup) {
            $edits[] = [$offset, $offset, $markup];
        }
        usort($edits, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        $out = '';
        $cursor = 0;
        foreach ($edits as [$start, $end, $replacement]) {
            $out .= substr($html, $cursor, $start - $cursor).$replacement;
            $cursor = $end;
        }

        return $out.substr($html, $cursor);
    }

    private function tag(int $index): HtmlTag
    {
        return $this->scanner->nodes[$index]['tag'];
    }

    private function field(int $index): string
    {
        return explode('[', (string) $this->tag($index)->get('name'), 2)[0];
    }

    private function type(int $index): string
    {
        $tag = $this->tag($index);

        return $tag->name === 'input' ? strtolower($tag->get('type') ?? 'text') : $tag->name;
    }
}
