@extends('front.mobile.layouts.app')

@php
    $title = __('front.forum.nav_guide');
    $mobileBack = route('front.forum.index');
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$title">
    <x-m::chips :label="$title">
        @foreach ($tabs as $option)
            <a class="{{ $tab === $option ? 'is-active' : '' }}" href="{{ route('front.forum.guide', ['tab' => $option->value]) }}" @if ($tab === $option) aria-current="page" @endif>{{ $option->label() }}</a>
        @endforeach
    </x-m::chips>
    @include('front.mobile.forum.partials.threads', ['threads' => $threads])
    {{ $threads->links('front.mobile.pagination') }}
</x-m::page>
@endsection
