<div class="jalen-row-expand__panel">
    @if (! empty($body))
        {!! $body !!}
    @elseif (isset($record))
        <dl class="jalen-row-expand__dl">
            @foreach ($record->toArray() as $key => $value)
                @if (! is_array($value) && ! is_object($value))
                    <div class="jalen-row-expand__row">
                        <dt>{{ $key }}</dt>
                        <dd>{{ $value === null || $value === '' ? '—' : $value }}</dd>
                    </div>
                @endif
            @endforeach
        </dl>
    @endif
</div>
