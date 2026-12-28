@extends('front.forum.my.layout')

@section('account')
<div class="jf-mall-statgrid">
    <article><p>{{ __('front.forum.credits') }}</p><strong>{{ $profile->credit }}</strong></article>
    <article><p>{{ __('front.forum.exp') }}</p><strong>{{ $profile->exp }}</strong></article>
</div>
<p class="jf-forum-meta">
    {{ $creditRule }}
    @if ($redeemRule !== null)
        {{ $redeemRule }}
    @endif
</p>
<ul class="jf-forum-list">
    @forelse ($logs as $log)
        <li>
            <span>{{ \App\Support\FrontPage\AccountForum::creditReason((string) $log->reason) }} <span class="jf-forum-meta">{{ $log->created_at?->format('Y-m-d H:i') }}</span></span>
            <span><b class="{{ $log->delta < 0 ? 'is-minus' : 'is-plus' }}">{{ $log->delta > 0 ? '+' : '' }}{{ $log->delta }}</b> <span class="jf-forum-meta">{{ $log->balance }}</span></span>
        </li>
    @empty
        <li class="jf-forum-empty">{{ __('front.forum.empty') }}</li>
    @endforelse
</ul>
<div class="jf-forum-pager">{{ $logs->links() }}</div>
@endsection
