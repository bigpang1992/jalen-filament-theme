@extends('front.forum.my.layout')

@php
    use App\Models\Forum\ForumThread;
    use App\Support\Forum\ForumProfiles;
@endphp

@section('account')
<div class="jf-mall-statgrid">
    <article><p>{{ __('forum_commerce.earnings_total') }}</p><strong>@money($summary['total'])</strong></article>
    <article><p>{{ __('forum_commerce.earnings_revoked') }}</p><strong>@money($summary['revoked'])</strong></article>
    <article><p>{{ __('forum_commerce.earnings_count') }}</p><strong>{{ $summary['count'] }}</strong></article>
</div>
@if ($debt > 0)
    <p class="jf-forum-meta">{{ __('forum_commerce.earnings_debt') }} @money($debt)</p>
@endif
<p class="jf-forum-meta">{{ __('forum_commerce.earnings_hint', ['percent' => \App\Support\Forum\ForumSettings::int('paid_thread_author_percent')]) }}</p>
<ul class="jf-forum-list jf-forum-commerce-earnings">
    @forelse ($records as $record)
        <li @class(['is-revoked' => $record->revoked_at])>
            <div>
                @if ($record->thread && $record->thread->status !== ForumThread::DELETED)
                    <a href="{{ route('front.forum.thread', ['id' => $record->thread->id]) }}">{{ $record->thread->title }}</a>
                @else
                    <span>{{ $record->thread?->title }}</span>
                @endif
                <p class="jf-forum-meta">
                    {{ ForumProfiles::displayName($record->customer) }} · {{ $record->created_at?->format('Y-m-d H:i') }}
                    · {{ __('forum_commerce.paid_amount') }} @money($record->amount)
                </p>
            </div>
            <div class="jf-forum-commerce-earnings__sum">
                <b class="{{ $record->revoked_at ? 'is-minus' : 'is-plus' }}">+@money($record->author_share)</b>
                @if ($record->revoked_at)
                    <span class="jf-forum-tag jf-forum-tag--warn">{{ __('forum_commerce.revoked') }}</span>
                @endif
            </div>
        </li>
    @empty
        <li class="jf-forum-empty">{{ __('forum_commerce.earnings_empty') }}</li>
    @endforelse
</ul>
<div class="jf-forum-pager">{{ $records->links() }}</div>
@endsection
