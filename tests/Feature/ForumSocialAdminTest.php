<?php

namespace Tests\Feature;

use App\Enums\Forum\ForumMessageReportStatus;
use App\Filament\Pages\ForumSettingsPage;
use App\Filament\Resources\Forum\MessageReports\Pages\ManageMessageReports;
use App\Models\Forum\ForumMessage;
use App\Models\Forum\ForumMessageReport;
use App\Models\Forum\ForumProfile;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\Social\ForumMessageReports;
use App\Support\Forum\Social\ForumMessaging;
use App\Support\Forum\Social\ForumSocialHooks;
use Filament\Actions\Testing\TestAction;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Livewire\Livewire;
use Tests\ForumAdminTestCase;

class ForumSocialAdminTest extends ForumAdminTestCase
{
    public function test_report_page_only_shows_reported_message(): void
    {
        $report = $this->report();
        $this->get($this->adminUrl('forum/message-reports'))->assertOk()
            ->assertSee('违规私信')
            ->assertDontSee('普通私信')
            ->assertDontSee('forum_social.', false);
        Livewire::test(ManageMessageReports::class)->mountAction(TestAction::make('view')->table($report))->assertHasNoErrors();
    }

    public function test_resolve_removes_message_and_sanctions_sender(): void
    {
        $report = $this->report();
        Livewire::test(ManageMessageReports::class)
            ->callAction(TestAction::make('resolve')->table($report), [
                'remove_message' => true,
                'sanction' => ForumProfile::MUTED,
                'days' => 3,
                'note' => '已核实',
            ])
            ->assertHasNoActionErrors();

        $report->refresh();
        $this->assertSame(ForumMessageReportStatus::Resolved, $report->status);
        $this->assertSame('已核实', $report->note);
        $message = ForumMessage::query()->findOrFail($report->message_id);
        $this->assertTrue($message->isRemoved());
        $this->assertSame(1, ForumSocialHooks::unreadMessages($report->customer_id));
        $sender = ForumProfile::query()->where('customer_id', $message->sender_id)->firstOrFail();
        $this->assertTrue($sender->isMuted());
        $this->assertNotNull($sender->status_until);

        $this->assertFalse(ForumMessageReports::dismiss($report, '重复处理'));
        $this->assertSame('已核实', $report->fresh()->note);
    }

    public function test_dismiss_and_ban(): void
    {
        $report = $this->report();
        Livewire::test(ManageMessageReports::class)
            ->callAction(TestAction::make('dismiss')->table($report), ['note' => '证据不足'])
            ->assertHasNoActionErrors();
        $this->assertSame(ForumMessageReportStatus::Rejected, $report->fresh()->status);
        $this->assertFalse($report->message->fresh()->isRemoved());

        $second = ForumMessage::query()->where('body', '普通私信')->firstOrFail();
        ForumMessageReports::report(ForumProfile::query()->where('customer_id', $report->customer_id)->firstOrFail(), $second->id, '再次骚扰');
        $next = ForumMessageReport::query()->where('message_id', $second->id)->firstOrFail();
        $this->assertTrue(ForumMessageReports::resolve($next, false, ForumProfile::BANNED, 0, null));
        $sender = ForumProfile::query()->where('customer_id', $second->sender_id)->firstOrFail();
        $this->assertTrue($sender->isBanned());
        $this->assertNull($sender->status_until);
    }

    public function test_admin_without_permission_cannot_handle(): void
    {
        $report = $this->report();
        $user = AdminUser::query()->create(['username' => 'nobody', 'password' => 'password', 'name' => 'Nobody']);
        $this->actingAs($user, 'admin');
        $this->get($this->adminUrl('forum/message-reports'))->assertForbidden();
        $this->assertTrue($report->fresh()->isPending());
    }

    public function test_social_settings_can_be_saved(): void
    {
        $this->get($this->adminUrl('forum-settings'))->assertOk()->assertDontSee('forum_social.', false);
        Livewire::test(ForumSettingsPage::class)
            ->set('data.pm_enabled', false)
            ->set('data.pm_min_exp', 20)
            ->set('data.pm_daily_limit', 30)
            ->set('data.pm_stranger_limit', 2)
            ->set('data.mention_limit', 3)
            ->set('data.online_minutes', 10)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse(ForumSettings::bool('pm_enabled'));
        $this->get($this->adminUrl('forum/message-reports'))->assertForbidden();
        $this->assertSame(20, ForumSettings::int('pm_min_exp'));
        $this->assertSame(30, ForumSettings::int('pm_daily_limit'));
        $this->assertSame(2, ForumSettings::int('pm_stranger_limit'));
        $this->assertSame(3, ForumSettings::int('mention_limit'));
        $this->assertSame(10, ForumSettings::int('online_minutes'));
    }

    private function report(): ForumMessageReport
    {
        $sender = ForumProfiles::for($this->member('sender'));
        $receiver = ForumProfiles::for($this->member('receiver'));
        ForumMessaging::send($sender, (int) $receiver->customer_id, '普通私信');
        $message = ForumMessaging::send($sender, (int) $receiver->customer_id, '违规私信');
        ForumMessageReports::report($receiver, (int) $message->id, '骚扰');

        return ForumMessageReport::query()->where('message_id', $message->id)->firstOrFail();
    }
}
