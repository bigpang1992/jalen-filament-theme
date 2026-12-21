@extends('front.layouts.app')

@php
    $title = __('front.shop.points');
    $description = __('front.shop.points_rule');
@endphp

@section('content')
<div class="jf-container jf-mall-account">
    @include('front.shop.partials-account-nav')
    <section class="jf-mall-page">
        <div class="jf-mall-pagehead">
            <h1>{{ __('front.shop.points') }}</h1>
        </div>
        <div class="jf-mall-statgrid">
            <article>
                <p>{{ __('front.shop.points') }}</p>
                <strong>{{ (int) $member->points }}</strong>
            </article>
        </div>
        <p class="jf-mall-muted">{{ __('front.shop.points_rule') }}</p>
        <table class="jf-mall-table">
            <thead>
                <tr>
                    <th>{{ __('front.shop.points') }}</th>
                    <th>{{ __('front.shop.status') }}</th>
                    <th>{{ __('front.shop.payable') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->delta }}</td>
                        <td>{{ $log->reason }}</td>
                        <td>{{ $log->balance }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">{{ __('front.shop.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="jf-site-pager">{{ $logs->links() }}</div>
    </section>
</div>
@endsection
