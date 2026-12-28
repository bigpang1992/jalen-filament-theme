<div class="jf-m-account-balance">
    <span>{{ $balanceLabel }}</span>
    <strong>{{ $balanceValue }}</strong>
    @if (! empty($balanceNote))
        <p>{{ $balanceNote }}</p>
    @endif
</div>
