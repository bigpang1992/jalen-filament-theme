@extends('front.forum.my.layout')

@section('account')
<ul class="jf-forum-list">
    @forelse ($deliveries as $delivery)
        <li>
            @include('front.forum.partials.delivery', ['delivery' => $delivery])
            @if ($delivery->order)
                <a class="jf-forum-meta" href="{{ route('front.shop.order', ['number' => $delivery->order->number]) }}">{{ $delivery->order->number }}</a>
            @endif
        </li>
    @empty
        <li class="jf-forum-empty">{{ __('front.forum.empty') }}</li>
    @endforelse
</ul>
<div class="jf-forum-pager">{{ $deliveries->links() }}</div>
@endsection
