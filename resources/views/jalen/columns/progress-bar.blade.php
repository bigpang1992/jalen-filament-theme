@php
    $raw = $getState();
    $resolver = $percentResolver ?? null;
    if ($resolver instanceof \Closure) {
        $percent = (int) $resolver($raw, $getRecord());
    } else {
        $percent = (int) $raw;
    }
    $percent = max(0, min(100, $percent));
@endphp
<div class="jalen-col-progress__track" title="{{ $percent }}%">
    <div class="jalen-col-progress__bar" style="width: {{ $percent }}%"></div>
    <span class="jalen-col-progress__label">{{ $percent }}%</span>
</div>
