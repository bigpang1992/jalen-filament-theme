@extends('front.layouts.app')

@section('content')
<div class="jf-container jf-forum-page jf-forum-page--narrow">
    @include('front.forum.partials.flash')
    <div class="jf-forum-pagehead"><h1>{{ $title }}</h1></div>
    <section class="jf-forum-panel jf-forum-compose">
        @if (! $board || (! $thread && ! $canPost))
            <p class="jf-forum-empty">{{ __('front.forum.error_no_permission') }}</p>
        @else
            @unless ($thread)
                <label class="jf-forum-field">
                    <span>{{ __('front.forum.board') }}</span>
                    <select data-forum-board aria-label="{{ __('front.forum.board') }}">
                        @foreach ($boards as $boardId => $boardName)
                            <option value="{{ route('front.forum.create', array_filter(['board' => \App\Support\Forum\ForumBoards::find($boardId)->slug, 'product' => $productId, 'draft' => ($draft ?? null)?->id])) }}" @selected((int) $board->id === $boardId)>{{ $boardName }}</option>
                        @endforeach
                    </select>
                </label>
            @endunless
            <form class="jf-forum-form" method="post" enctype="multipart/form-data" action="{{ $thread ? route('front.forum.update', ['id' => $thread->id]) : route('front.forum.store') }}">
                @csrf
                <input type="hidden" name="board_id" value="{{ $board->id }}">
                <label class="jf-forum-field">
                    <span>{{ __('front.forum.title') }}</span>
                    <input type="text" name="title" required minlength="2" maxlength="120" value="{{ old('title', $thread?->title ?? ($draft?->title ?? '')) }}">
                </label>
                <div class="jf-forum-row">
                    @if ($types->isNotEmpty())
                        <label class="jf-forum-field">
                            <span>{{ __('front.forum.thread_type') }}</span>
                            <select name="type_id">
                                <option value="">{{ __('front.forum.none') }}</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->id }}" @selected((int) old('type_id', $thread?->type_id ?? ($draft ?? null)?->extra('type_id')) === (int) $type->id)>{{ $type->t('name', $type->name) }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    <label class="jf-forum-field">
                        <span>{{ __('front.forum.linked_product') }}</span>
                        <select name="product_id">
                            <option value="">{{ __('front.forum.none') }}</option>
                            @foreach ($products as $item)
                                <option value="{{ $item->id }}" @selected((int) old('product_id', $productId ?: ($draft ?? null)?->extra('product_id')) === (int) $item->id)>{{ \App\Support\ShopCatalog::productName($item->slug, $item->name) ?: $item->name }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <label class="jf-forum-field">
                    <span>{{ __('front.forum.body') }}</span>
                    <textarea name="body" rows="14" maxlength="20000" required>{{ old('body', $body) }}</textarea>
                    <small class="jf-forum-meta">{{ __('front.forum.markdown_hint') }}</small>
                </label>
                @include('front.forum.partials.upload')
                @includeIf('front.forum.content.compose-fields')
                @includeIf('front.forum.play.compose-fields')
                @if ($canSell)
                    <fieldset class="jf-forum-fieldset">
                        <legend>{{ __('front.forum.paid') }}</legend>
                        <label class="jf-forum-field">
                            <span>{{ __('front.forum.price') }}</span>
                            <input type="number" name="price" min="0" step="0.01" max="{{ max($maxPrice, (float) ($thread?->price ?? 0)) }}" @readonly($priceLocked ?? false) value="{{ old('price', $thread?->price ?: ($draft ?? null)?->extra('price', '')) }}" placeholder="0">
                            <small class="jf-forum-meta">{{ __('front.forum.price_hint') }}</small>
                        </label>
                        <label class="jf-forum-field">
                            <span>{{ __('front.forum.preview') }}</span>
                            <textarea name="preview" rows="4" maxlength="2000">{{ old('preview', $thread?->preview ?? ($draft ?? null)?->extra('preview')) }}</textarea>
                        </label>
                    </fieldset>
                @endif
                @if ($pollEnabled && ! $thread)
                    <label class="jf-forum-field">
                        <span>{{ __('front.forum.poll') }}</span>
                        <textarea name="poll" rows="3" maxlength="1000" placeholder="{{ __('front.forum.poll_hint') }}">{{ old('poll', ($draft ?? null)?->extra('poll')) }}</textarea>
                    </label>
                @endif
                <div class="jf-forum-actions">
                    <button class="jf-forum-btn" type="submit">{{ $thread ? __('front.forum.save') : __('front.forum.publish') }}</button>
                    @includeIf('front.forum.content.compose-actions')
                </div>
            </form>
        @endif
    </section>
</div>
@endsection
