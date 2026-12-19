@extends('front.layouts.app')

@php
    $title = __('front.shop.points');
    $description = __('front.shop.points_rule');
@endphp

@section('content')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.shop.points') }}</h1>
    <p>{{ __('front.shop.points') }}：{{ (int) $member->points }}</p>
    <p>{{ __('front.shop.points_rule') }}</p>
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
    {{ $logs->links() }}
</section>
@endsection
