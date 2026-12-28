@extends('front.mobile.layouts.app')

@section('content')
<x-m::page class="jf-m-forum-page" :title="__('front.forum.boards')">
    @unless ($profile)
        <x-m::button variant="soft" block :href="route('front.forum.create')"><x-m::icon name="edit" size="18" />{{ __('front.forum.new_thread') }}</x-m::button>
    @endunless

    @include('front.mobile.forum.partials.sidebar', ['sidebarPart' => 'me'])

    @include('front.mobile.forum.partials.boards')

    <x-m::section :title="__('front.forum.latest')" :more="Route::has('front.forum.guide') ? route('front.forum.guide') : null" :more-label="__('front.forum.more')">
        @include('front.mobile.forum.partials.threads', ['threads' => $latest])
    </x-m::section>

    @include('front.mobile.forum.partials.sidebar', ['sidebarPart' => 'community'])
</x-m::page>
@endsection
