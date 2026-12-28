<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum;

use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Product;
use App\Support\Forum\Content\ForumContentHooks;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumComposeExtras;
use App\Support\Forum\ForumImageJanitor;
use App\Support\Forum\ForumImages;
use App\Support\Forum\ForumPaidThreads;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumThreadInput;
use App\Support\Forum\ForumThreadPage;
use App\Support\Forum\Play\ForumPlayHooks;
use App\Support\Mobile\FrontView;
use App\Support\Shop\ShopDigital;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumComposeController extends ForumController
{
    private const BODY_MAX = 20000;

    public function create(Request $request): View
    {
        $profile = $this->profile();
        $boards = $this->postableBoards($profile);
        $slug = $request->query('board');
        $board = is_string($slug) ? ForumBoards::findBySlug($slug) : null;
        $chosen = $board !== null && isset($boards[$board->id]);
        if (! $chosen) {
            $board = $boards === [] ? null : ForumBoards::find((int) array_key_first($boards));
        }

        $extra = ForumContentHooks::composeData($request, $profile, null);
        $draftBoard = $extra['board'] ?? null;
        if (! $chosen && $draftBoard instanceof ForumBoard && isset($boards[$draftBoard->id])) {
            $board = $draftBoard;
        }
        unset($extra['board']);
        $productId = (int) ($extra['productId'] ?? $request->query('product', 0));

        return FrontView::page('front.forum.compose', [
            ...$this->formData($profile, $board, $productId),
            'profile' => $profile,
            'boards' => $boards,
            'thread' => null,
            'body' => '',
            'productId' => $productId,
            ...$extra,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $profile = $this->profile();
        $board = ForumBoards::find((int) $request->input('board_id')) ?? ForumAccess::deny('not_found');
        ForumAccess::authorize($profile, ForumAccess::POST, $board);

        $input = $this->threadInput($request, $profile);
        $thread = $this->guarded($request, $profile, $input->body, fn () => ForumPosting::createThread($profile, $board, $input));

        return $this->toThread($thread, $thread->isPublished() ? 'posted' : 'pending_review');
    }

    public function edit(Request $request, string $locale, int $id): View
    {
        $profile = $this->profile();
        $thread = $this->ownThread($profile, $id);

        return FrontView::page('front.forum.compose', [
            ...$this->formData($profile, ForumBoards::find((int) $thread->board_id), (int) $thread->product_id),
            ...ForumContentHooks::composeData($request, $profile, $thread),
            'profile' => $profile,
            'boards' => [],
            'thread' => $thread,
            'body' => (string) $thread->firstPost?->body,
            'productId' => (int) $thread->product_id,
            'priceLocked' => ForumPaidThreads::isAdminUnlisted($thread),
        ]);
    }

    public function update(Request $request, string $locale, int $id): RedirectResponse
    {
        $profile = $this->profile();
        $thread = $this->ownThread($profile, $id);
        if (! ForumPaidThreads::canSell($profile)) {
            $request->merge(['price' => $thread->price, 'preview' => $thread->preview]);
        }
        $input = $this->threadInput($request, $profile);
        $thread = $this->guarded($request, $profile, $input->body, fn () => ForumPosting::editThread($profile, $thread, $input));

        return $this->toThread($thread, $thread->isPublished() ? 'saved' : 'pending_review');
    }

    public function reply(Request $request, string $locale, int $id): RedirectResponse
    {
        $profile = $this->profile();
        $thread = $this->findThread($id);
        ForumPosting::authorizeReply($profile, $thread);
        $data = $request->validate([...$this->bodyRules(), 'quote_id' => ['nullable', 'integer']]);
        $extras = $this->extras($request, $data);
        $body = ForumImages::appendTo($profile, $data['body'], $this->files($request));
        $quoteId = isset($data['quote_id']) ? (int) $data['quote_id'] : null;
        $post = $this->guarded($request, $profile, $body, fn () => ForumPosting::reply($profile, $thread, $body, $quoteId, $extras));

        $page = (int) ceil(((int) $thread->reply_count + 2) / ForumThreadPage::PER_PAGE);
        $url = route('front.forum.thread', ['id' => $thread->id, 'page' => max(1, $page)]).'#p'.$post->id;

        return redirect($url)->with('forum_ok', __('front.forum.'.($post->isPublished() ? 'replied' : 'pending_review')));
    }

    public function editPost(string $locale, int $id): View
    {
        $profile = $this->profile();
        $post = $this->findPost($id);
        abort_unless($post->isOwnedBy((int) $profile->customer_id) && ! $post->is_first, 403);

        return FrontView::page('front.forum.edit-post', [
            'post' => $post,
            'canUpload' => ForumAccess::can($profile, ForumAccess::UPLOAD),
        ]);
    }

    public function updatePost(Request $request, string $locale, int $id): RedirectResponse
    {
        $profile = $this->profile();
        $post = $this->findPost($id);
        abort_unless($post->isOwnedBy((int) $profile->customer_id) && ! $post->is_first, 403);
        $data = $request->validate($this->bodyRules());
        $extras = $this->extras($request, $data);
        $body = ForumImages::appendTo($profile, $data['body'], $this->files($request));
        $post = $this->guarded($request, $profile, $body, fn () => ForumPosting::editReply($profile, $post, $body, $extras));

        return $this->toThread($post->thread, $post->isPublished() ? 'saved' : 'pending_review');
    }

    public function destroy(string $locale, int $id): RedirectResponse
    {
        $post = $this->findPost($id);
        ForumPosting::deleteOwn($this->profile(), $post);

        if ($post->is_first) {
            $board = ForumBoards::find((int) $post->thread->board_id);

            return redirect()->route('front.forum.board', ['slug' => $board->slug])->with('forum_ok', __('front.forum.deleted'));
        }

        return $this->toThread($post->thread, 'deleted');
    }

    private function ownThread(ForumProfile $profile, int $id): ForumThread
    {
        $thread = $this->findThread($id);
        abort_unless($thread->isOwnedBy((int) $profile->customer_id), 403);

        return $thread;
    }

    /** @return array<int, string> */
    private function postableBoards(ForumProfile $profile): array
    {
        $out = [];
        foreach (ForumAccess::visibleBoardIds($profile) as $id) {
            $out[$id] = ForumBoards::label(ForumBoards::find($id));
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function formData(ForumProfile $profile, ?ForumBoard $board, int $productId = 0): array
    {
        $catalog = fn () => ShopDigital::scopeCatalog(Product::query()->where('is_visible', true));
        $products = $catalog()->orderBy('name')->limit(200)->get(['id', 'slug', 'name']);
        if ($productId > 0 && ! $products->contains('id', $productId)) {
            $current = $catalog()->whereKey($productId)->first(['id', 'slug', 'name']);
            if ($current) {
                $products->prepend($current);
            }
        }

        return [
            'board' => $board,
            'types' => $board ? $board->types()->get() : collect(),
            'products' => $products,
            'canPost' => ForumAccess::can($profile, ForumAccess::POST),
            'canUpload' => ForumAccess::can($profile, ForumAccess::UPLOAD),
            'canSell' => ForumPaidThreads::canSell($profile),
            'maxPrice' => ForumPaidThreads::maxPrice(),
            'pollEnabled' => ForumSettings::bool('poll_enabled'),
        ];
    }

    private function threadInput(Request $request, ForumProfile $profile): ForumThreadInput
    {
        $data = $request->validate([
            ...$this->bodyRules(),
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'type_id' => ['nullable', 'integer'],
            'product_id' => ['nullable', 'integer'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:'.ForumPaidThreads::PRICE_CEILING],
            'preview' => ['nullable', 'string', 'max:2000'],
            'poll' => ['nullable', 'string', 'max:1000'],
            ...ForumPlayHooks::rules(),
        ]);

        $poll = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) ($data['poll'] ?? '')) ?: [])));
        $extras = $this->extras($request, $data);

        return new ForumThreadInput(
            title: $data['title'],
            body: ForumImages::appendTo($profile, $data['body'], $this->files($request)),
            typeId: isset($data['type_id']) ? (int) $data['type_id'] : null,
            price: (float) ($data['price'] ?? 0),
            preview: $data['preview'] ?? null,
            productId: isset($data['product_id']) ? (int) $data['product_id'] : null,
            pollOptions: $poll,
            extras: $extras,
        );
    }

    /**
     * @template T
     *
     * @param  callable(): T  $operation
     * @return T
     */
    private function guarded(Request $request, ForumProfile $profile, string $body, callable $operation): mixed
    {
        return ForumImageJanitor::guard((int) $profile->customer_id, $body, $this->files($request) !== [], $operation);
    }

    /** @param  array<string, mixed>  $data */
    private function extras(Request $request, array $data): ForumComposeExtras
    {
        return new ForumComposeExtras(...[
            ...ForumContentHooks::extras($request, $data),
            ...ForumPlayHooks::extras($request, $data),
        ]);
    }

    /** @return array<string, list<string>> */
    private function bodyRules(): array
    {
        return [
            'body' => ['required', 'string', 'max:'.self::BODY_MAX],
            'images' => ['nullable', 'array', 'max:'.ForumImages::MAX_FILES],
            'images.*' => ForumImages::rules(),
            ...ForumContentHooks::rules(),
        ];
    }

    /** @return list<\Illuminate\Http\UploadedFile> */
    private function files(Request $request): array
    {
        $files = $request->file('images', []);

        return is_array($files) ? array_values($files) : [];
    }

    private function toThread(ForumThread $thread, string $message): RedirectResponse
    {
        return redirect()->route('front.forum.thread', ['id' => $thread->id])->with('forum_ok', __('front.forum.'.$message));
    }
}
