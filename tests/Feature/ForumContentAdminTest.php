<?php

namespace Tests\Feature;

use App\Filament\Pages\ForumSettingsPage;
use App\Filament\Resources\Forum\Attachments\Pages\ManageAttachments;
use App\Filament\Resources\Forum\Revisions\Pages\ManageRevisions;
use App\Filament\Resources\Forum\Revisions\RevisionsResource;
use App\Filament\Resources\Forum\Tags\Pages\ManageTags;
use App\Models\Forum\ForumAttachment;
use App\Models\Forum\ForumPostRevision;
use App\Models\Forum\ForumTag;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumSettings;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\ForumAdminTestCase;

class ForumContentAdminTest extends ForumAdminTestCase
{
    public function test_admin_pages_render(): void
    {
        foreach (['forum/tags', 'forum/attachments', 'forum/revisions', 'forum-settings'] as $path) {
            $this->get($this->adminUrl($path))->assertOk()->assertDontSee('forum_content.', false);
        }
    }

    public function test_tag_management(): void
    {
        $tag = ForumTag::query()->where('name', '数码')->firstOrFail();
        $other = ForumTag::query()->where('name', '茶饮')->firstOrFail();

        Livewire::test(ManageTags::class)
            ->callAction(TestAction::make('edit')->table($tag), ['name' => $other->name, 'is_active' => true])
            ->assertHasActionErrors(['name']);

        Livewire::test(ManageTags::class)
            ->callAction(TestAction::make('edit')->table($tag), ['name' => '数码配件', 'is_active' => true])
            ->assertHasNoActionErrors();
        $this->assertSame('数码配件', $tag->fresh()->name);

        Livewire::test(ManageTags::class)->callAction(TestAction::make('toggle')->table($tag));
        $this->assertFalse($tag->fresh()->is_active);

        Livewire::test(ManageTags::class)->callAction(TestAction::make('delete')->table($tag));
        $this->assertNull($tag->fresh());
    }

    public function test_attachment_delete_and_readonly_revisions(): void
    {
        $file = ForumAttachment::query()->firstOrFail();
        Livewire::test(ManageAttachments::class)
            ->callAction(TestAction::make('attachment_settings')->table($file), ['credit_cost' => 8, 'min_exp' => 500])
            ->assertHasNoActionErrors();
        $this->assertSame([8, 500], [$file->fresh()->credit_cost, $file->fresh()->min_exp]);

        Livewire::test(ManageAttachments::class)->callAction(TestAction::make('delete')->table($file));
        $this->assertNull($file->fresh());
        Storage::disk('local')->assertMissing($file->path);
        $this->assertFalse(ForumThread::query()->findOrFail($file->thread_id)->has_attachment);

        $thread = ForumThread::query()->firstOrFail();
        $revision = ForumPostRevision::query()->create(['post_id' => $thread->firstPost->id, 'customer_id' => $thread->customer_id, 'title' => '旧', 'body' => '旧正文']);
        $this->assertFalse(RevisionsResource::canEdit($revision));
        $this->assertFalse(RevisionsResource::canDelete($revision));
        Livewire::test(ManageRevisions::class)->mountAction(TestAction::make('view')->table($revision))->assertOk();
    }

    public function test_content_settings_save(): void
    {
        Livewire::test(ForumSettingsPage::class)
            ->set('data.tag_limit', 3)
            ->set('data.hide_enabled', false)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame(3, ForumSettings::int('tag_limit'));
        $this->assertFalse(ForumSettings::bool('hide_enabled'));
    }
}
