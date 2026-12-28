@if ((int) $thread->read_exp > 0)
    <span class="jf-forum-tag">{{ __('front.forum.read_exp_tag', ['n' => (int) $thread->read_exp]) }}</span>
@endif
@foreach ($content['tags'] ?? [] as $threadTag)
    <a class="jf-forum-tag jf-forum-hashtag" href="{{ route('front.forum.tag', ['id' => $threadTag->id]) }}">#{{ $threadTag->name }}</a>
@endforeach
