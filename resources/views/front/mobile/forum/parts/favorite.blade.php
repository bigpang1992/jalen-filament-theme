<form class="jf-m-forum-fav" method="post" action="{{ route('front.forum.favorite', ['id' => $thread->id]) }}">
    @csrf
    <button class="jf-m-forum-act{{ $favorited ? ' is-on' : '' }}" type="submit" aria-pressed="{{ $favorited ? 'true' : 'false' }}">
        <x-m::icon name="star" size="18" /><span>{{ __($favorited ? 'front.forum.unfavorite' : 'front.forum.favorite') }} · {{ $thread->favorite_count }}</span>
    </button>
</form>
