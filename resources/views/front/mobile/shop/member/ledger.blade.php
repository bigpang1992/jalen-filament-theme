<li class="jf-m-account-ledger">
    <div class="jf-m-account-ledger__main">
        <span class="jf-m-account-ledger__reason">{{ $entryReason }}</span>
        @if (! empty($entryTime))
            <time class="jf-m-muted" dir="ltr">{{ $entryTime }}</time>
        @endif
    </div>
    <div class="jf-m-account-ledger__sum">
        <b class="{{ (float) $entryDelta < 0 ? 'is-minus' : 'is-plus' }}" dir="ltr">{{ (float) $entryDelta > 0 ? '+' : '' }}{{ $entryDelta }}</b>
        <span class="jf-m-muted">{{ $entryBalance }}</span>
    </div>
</li>
