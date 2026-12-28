@extends('front.mobile.layouts.app')

@php
    use App\Support\Forum\ForumBoards;
    use App\Support\ShopCatalog;

    $composeDraft = $draft ?? null;
    $canCompose = ! (! $board || (! $thread && ! $canPost));
    $mobileBack = $thread ? route('front.forum.thread', ['id' => $thread->id]) : ($board ? route('front.forum.board', ['slug' => $board->slug]) : route('front.forum.index'));
    $mobileChrome = 'focus';
    $submitLabel = $thread ? __('front.forum.save') : __('front.forum.publish');

    $typeValue = (int) old('type_id', $thread?->type_id ?? $composeDraft?->extra('type_id'));
    $productValue = (int) old('product_id', $productId ?: $composeDraft?->extra('product_id'));
    $priceValue = old('price', $thread?->price ?: $composeDraft?->extra('price', ''));
    $previewValue = old('preview', $thread?->preview ?? $composeDraft?->extra('preview'));
    $pollValue = old('poll', $composeDraft?->extra('poll'));
    $optionsOpen = $typeValue > 0 || $productValue > 0 || filled($priceValue) || filled($previewValue) || filled($pollValue);
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$title">
    <section class="jf-m-card jf-forum-compose jf-m-forum-compose">
        @if (! $canCompose)
            <p class="jf-m-empty">{{ __('front.forum.error_no_permission') }}</p>
        @else
            @unless ($thread)
                <x-m::field :label="__('front.forum.board')">
                    <select data-forum-board aria-label="{{ __('front.forum.board') }}">
                        @foreach ($boards as $boardId => $boardName)
                            <option value="{{ route('front.forum.create', array_filter(['board' => ForumBoards::find($boardId)->slug, 'product' => $productId, 'draft' => $composeDraft?->id])) }}" @selected((int) $board->id === $boardId)>{{ $boardName }}</option>
                        @endforeach
                    </select>
                </x-m::field>
            @endunless
            <form class="jf-m-form" id="jf-m-forum-compose" method="post" enctype="multipart/form-data" action="{{ $thread ? route('front.forum.update', ['id' => $thread->id]) : route('front.forum.store') }}">
                @csrf
                {{-- 回车提交必须走发布，而不是表单内的存草稿按钮。 --}}
                <button class="jf-m-forum-default" type="submit" tabindex="-1" aria-hidden="true">{{ $submitLabel }}</button>
                <input type="hidden" name="board_id" value="{{ $board->id }}">
                <x-m::field :label="__('front.forum.title')">
                    <input type="text" name="title" required minlength="2" maxlength="120" value="{{ old('title', $thread?->title ?? ($draft?->title ?? '')) }}">
                </x-m::field>
                <x-m::field :label="__('front.forum.body')" :hint="__('front.forum.markdown_hint')">
                    <textarea class="jf-m-forum-editor" name="body" rows="12" maxlength="20000" required>{{ old('body', $body) }}</textarea>
                </x-m::field>
                @include('front.forum.partials.upload')
                @includeIf('front.forum.content.compose-fields')
                @includeIf('front.forum.play.compose-fields')

                <details class="jf-m-forum-options" @if ($optionsOpen) open @endif>
                    <summary>{{ __('front_mobile_forum.more_options') }}</summary>
                    <div class="jf-m-form jf-m-forum-options__body">
                        @if ($types->isNotEmpty())
                            <x-m::field :label="__('front.forum.thread_type')">
                                <select name="type_id">
                                    <option value="">{{ __('front.forum.none') }}</option>
                                    @foreach ($types as $type)
                                        <option value="{{ $type->id }}" @selected($typeValue === (int) $type->id)>{{ $type->t('name', $type->name) }}</option>
                                    @endforeach
                                </select>
                            </x-m::field>
                        @endif
                        <x-m::field :label="__('front.forum.linked_product')">
                            <select name="product_id">
                                <option value="">{{ __('front.forum.none') }}</option>
                                @foreach ($products as $item)
                                    <option value="{{ $item->id }}" @selected($productValue === (int) $item->id)>{{ ShopCatalog::productName($item->slug, $item->name) ?: $item->name }}</option>
                                @endforeach
                            </select>
                        </x-m::field>
                        @if ($canSell)
                            <fieldset class="jf-forum-fieldset">
                                <legend>{{ __('front.forum.paid') }}</legend>
                                <x-m::field :label="__('front.forum.price')" :hint="__('front.forum.price_hint')">
                                    <input type="number" inputmode="decimal" name="price" min="0" step="0.01" max="{{ max($maxPrice, (float) ($thread?->price ?? 0)) }}" @readonly($priceLocked ?? false) value="{{ $priceValue }}" placeholder="0">
                                </x-m::field>
                                <x-m::field :label="__('front.forum.preview')">
                                    <textarea name="preview" rows="4" maxlength="2000">{{ $previewValue }}</textarea>
                                </x-m::field>
                            </fieldset>
                        @endif
                        @if ($pollEnabled && ! $thread)
                            <x-m::field :label="__('front.forum.poll')">
                                <textarea name="poll" rows="3" maxlength="1000" placeholder="{{ __('front.forum.poll_hint') }}">{{ $pollValue }}</textarea>
                            </x-m::field>
                        @endif
                    </div>
                </details>

                <div class="jf-m-forum-compose__extra">
                    @includeIf('front.forum.content.compose-actions')
                </div>
            </form>
        @endif
    </section>
</x-m::page>
@endsection

@if ($canCompose)
    @section('mobile_actions')
        <x-m::button variant="primary" form="jf-m-forum-compose">{{ $submitLabel }}</x-m::button>
    @endsection
@endif
