<?php

namespace Tests\Feature;

use App\Domain\Communications\ImapInboxSyncService;
use App\Domain\Notifications\RoleNotificationFeedService;
use App\Events\NotificationFeedUpdated;
use App\Models\Client;
use App\Models\CommunicationMessage;
use App\Models\Conversation;
use App\Models\CreditInvestigation;
use App\Models\Department;
use App\Models\DepartmentMembership;
use App\Models\IndividualBorrower;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunicationsAndNotificationStabilizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            DepartmentSeeder::class,
            RolePermissionSeeder::class,
            Phase4PermissionSeeder::class,
            Phase5PermissionSeeder::class,
            OfficialRolesSeeder::class,
        ]);
    }

    private function makeUserWithRole(string $roleName, string $email): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $user->assignRole($roleName);
        $dept = Department::query()->first();
        if ($dept) {
            DepartmentMembership::query()->create([
                'user_id' => $user->id,
                'department_id' => $dept->id,
                'is_primary' => true,
                'is_active' => true,
            ]);
        }

        return $user;
    }

    public function test_developer_does_not_receive_confidential_business_notifications(): void
    {
        $dev = $this->makeUserWithRole('Developer', 'dev.test@finex.local');
        $ceo = $this->makeUserWithRole('Chief Executive Officer', 'ceo.test@finex.local');
        $cro = $this->makeUserWithRole('Client Relations Officer', 'cro.test@finex.local');

        $lead = Lead::query()->create([
            'company_or_name' => 'Secret Borrower Corp',
            'status' => 'new',
            'assigned_cro_id' => $cro->id,
        ]);

        $client = Client::query()->create([
            'display_name' => 'Confidential Client',
            'client_type' => 'individual',
            'status' => 'active',
            'assigned_cro_id' => $cro->id,
        ]);

        $app = LoanApplication::query()->create([
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Business Loan',
            'requested_amount' => 500000,
            'requested_term_months' => 12,
            'loan_purpose' => 'Working capital',
            'opportunity_stage' => 'for_approval',
            'assigned_cro_id' => $cro->id,
        ]);

        $service = app(RoleNotificationFeedService::class);
        $devFeed = $service->getFeed($dev);
        $ceoFeed = $service->getFeed($ceo);

        $devIds = collect($devFeed['items'])->pluck('id')->all();
        $ceoIds = collect($ceoFeed['items'])->pluck('id')->all();

        $this->assertNotContains('lead-'.$lead->id, $devIds);
        $this->assertNotContains('opp-'.$app->id, $devIds);
        $this->assertContains('lead-'.$lead->id, $ceoIds);
        $this->assertContains('opp-'.$app->id, $ceoIds);
    }

    public function test_cro_and_investigator_notifications_follow_strict_record_scoping(): void
    {
        $croA = $this->makeUserWithRole('Client Relations Officer', 'croa@finex.local');
        $croB = $this->makeUserWithRole('Client Relations Officer', 'crob@finex.local');
        $investigator = $this->makeUserWithRole('Credit Investigator', 'ci@finex.local');

        $leadA = Lead::query()->create(['company_or_name' => 'Alpha Lead', 'status' => 'new', 'assigned_cro_id' => $croA->id]);
        $leadB = Lead::query()->create(['company_or_name' => 'Beta Lead', 'status' => 'new', 'assigned_cro_id' => $croB->id]);

        $clientB = Client::query()->create([
            'display_name' => 'Beta Client',
            'client_type' => 'individual',
            'status' => 'active',
            'assigned_cro_id' => $croB->id,
        ]);

        $appB = LoanApplication::query()->create([
            'primary_client_id' => $clientB->id,
            'loan_product_name' => 'Business Loan',
            'requested_amount' => 250000,
            'requested_term_months' => 12,
            'loan_purpose' => 'Inventory',
            'opportunity_stage' => 'scheduled',
            'assigned_cro_id' => $croB->id,
        ]);

        $inv = CreditInvestigation::query()->create([
            'loan_application_id' => $appB->id,
            'subject_client_id' => $clientB->id,
            'investigation_type' => 'field',
            'visit_type' => 'site_visit',
            'assigned_investigator_id' => $investigator->id,
            'status' => 'pending',
            'appointment_status' => 'scheduled',
            'scheduled_date' => now()->addDay()->toDateString(),
        ]);

        $service = app(RoleNotificationFeedService::class);
        $croAIds = collect($service->getFeed($croA)['items'])->pluck('id')->all();
        $invIds = collect($service->getFeed($investigator)['items'])->pluck('id')->all();

        $this->assertContains('lead-'.$leadA->id, $croAIds);
        $this->assertNotContains('lead-'.$leadB->id, $croAIds);
        $this->assertNotContains('opp-'.$appB->id, $croAIds);

        $this->assertContains('inv-'.$inv->id, $invIds);
        $this->assertContains('opp-'.$appB->id, $invIds);
        $this->assertNotContains('lead-'.$leadA->id, $invIds);
    }

    public function test_durable_notification_read_state_survives_cache_flush_and_isolates_users(): void
    {
        $ceo = $this->makeUserWithRole('Chief Executive Officer', 'ceo.read@finex.local');
        $coo = $this->makeUserWithRole('Chief Operating Officer', 'coo.read@finex.local');

        $lead = Lead::query()->create(['company_or_name' => 'Durable Read Lead', 'status' => 'new']);

        $service = app(RoleNotificationFeedService::class);
        $this->assertGreaterThan(0, $service->getUnreadCount($ceo));
        $this->assertGreaterThan(0, $service->getUnreadCount($coo));

        // Mark individual item read for CEO only
        $this->actingAs($ceo)->postJson('/notifications/items/read', ['item_key' => 'lead-'.$lead->id])->assertOk();
        Cache::flush();

        $ceoFeed = $service->getFeed($ceo);
        $cooFeed = $service->getFeed($coo);
        $ceoLeadItem = collect($ceoFeed['items'])->firstWhere('id', 'lead-'.$lead->id);
        $cooLeadItem = collect($cooFeed['items'])->firstWhere('id', 'lead-'.$lead->id);

        $this->assertFalse($ceoLeadItem['is_unread']);
        $this->assertTrue($cooLeadItem['is_unread']);

        // Mark all read for CEO; simulate Redis/cache flush -> still 0 unread
        $this->actingAs($ceo)->postJson('/notifications/read-all')->assertOk();
        Cache::flush();
        $this->assertSame(0, $service->getUnreadCount($ceo));
        $this->assertGreaterThan(0, $service->getUnreadCount($coo));

        // New event arriving strictly after Mark All Read becomes unread
        $this->travel(2)->seconds();
        $newLead = Lead::query()->create(['company_or_name' => 'Post Read Lead', 'status' => 'new']);
        $service->invalidateUserCache($ceo->id);

        $afterFeed = $service->getFeed($ceo);
        $newItem = collect($afterFeed['items'])->firstWhere('id', 'lead-'.$newLead->id);
        $this->assertTrue($newItem['is_unread']);
    }

    public function test_contact_inbox_email_threading_cc_bcc_attachments_and_imap_dedup(): void
    {
        Storage::fake('local');
        Event::fake([NotificationFeedUpdated::class]);

        $cro = $this->makeUserWithRole('Client Relations Officer', 'cro.mail@finex.local');
        $client = Client::query()->create([
            'display_name' => 'Inbox Contact Corp',
            'client_type' => 'individual',
            'status' => 'active',
            'assigned_cro_id' => $cro->id,
        ]);
        IndividualBorrower::query()->create([
            'client_id' => $client->id,
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
        ]);
        Lead::query()->create([
            'company_or_name' => 'Inbox Contact Corp',
            'email' => 'juan@example.test',
            'phone' => '09171234567',
            'status' => 'converted',
            'converted_client_id' => $client->id,
            'assigned_cro_id' => $cro->id,
        ]);

        // 1. Send email with CC, BCC, attachment (email integration disabled -> clean failed status recorded, no secret leak)
        $this->actingAs($cro)->post('/conversations/send', [
            'client_id' => $client->id,
            'channel' => 'email',
            'subject' => 'Loan Requirements',
            'cc' => 'cc1@example.test, cc2@example.test',
            'bcc' => 'bcc@example.test',
            'attachments' => [UploadedFile::fake()->create('checklist.pdf', 120, 'application/pdf')],
            'body' => 'Please submit your documents.',
        ])->assertRedirect();

        $msg = CommunicationMessage::query()->latest('id')->firstOrFail();
        $this->assertSame('email', $msg->channel);
        $this->assertNotNull($msg->email_message_id);
        $this->assertSame(['cc1@example.test', 'cc2@example.test'], $msg->metadata['cc'] ?? []);
        $this->assertSame(['bcc@example.test'], $msg->metadata['bcc'] ?? []);
        $this->assertCount(1, $msg->metadata['attachments'] ?? []);

        // 2. Reply threading
        $this->actingAs($cro)->post('/conversations/send', [
            'client_id' => $client->id,
            'channel' => 'email',
            'subject' => 'Re: Loan Requirements',
            'reply_to_message_id' => $msg->id,
            'action_mode' => 'reply',
            'body' => 'Following up on the previous email.',
        ])->assertRedirect();

        $replyMsg = CommunicationMessage::query()->latest('id')->firstOrFail();
        $this->assertSame($msg->id, $replyMsg->metadata['reply_to_message_id'] ?? null);

        // 3. Inbound IMAP ingestion + duplicate prevention
        $sync = app(ImapInboxSyncService::class);
        $payload = [[
            'uid' => '1001',
            'message_id' => '<inbound-1001@example.test>',
            'from_email' => 'juan@example.test',
            'subject' => 'Re: Loan Requirements',
            'body' => 'Attached are the signed documents.',
        ]];
        $first = $sync->ingestMessages($payload, $cro);
        $second = $sync->ingestMessages($payload, $cro);

        $this->assertSame(1, $first['synced']);
        $this->assertSame(0, $second['synced']);
        $this->assertSame(1, $second['skipped_duplicates']);

        // 4. Protected contact deletion check
        $this->actingAs($cro)->delete("/lending/clients/{$client->id}")->assertSessionHasErrors('delete');
    }

    public function test_investigations_dedicated_workspace_and_feed_performance(): void
    {
        $investigator = $this->makeUserWithRole('Credit Investigator', 'ci.perf@finex.local');
        $ceo = $this->makeUserWithRole('Chief Executive Officer', 'ceo.perf@finex.local');
        $userOnly = $this->makeUserWithRole('User', 'basic.perf@finex.local');

        $this->actingAs($investigator)->get('/lending/investigations')->assertOk();
        $this->actingAs($ceo)->get('/lending/investigations')->assertOk();
        $this->actingAs($userOnly)->get('/lending/investigations')->assertForbidden();

        // Seed synthetic records and measure query count + cache efficiency
        for ($i = 1; $i <= 20; $i++) {
            Lead::query()->create(['company_or_name' => "Perf Lead {$i}", 'status' => 'new']);
        }

        $service = app(RoleNotificationFeedService::class);
        $service->invalidateUserCache($ceo->id);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $start = microtime(true);
        $service->getFeed($ceo, 35);
        $coldMs = (microtime(true) - $start) * 1000;
        $coldQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        $warmStart = microtime(true);
        $service->getUnreadCount($ceo);
        $warmQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(25, $coldQueries);
        $this->assertSame(0, $warmQueries);
        $this->assertLessThan(1500, $coldMs);
    }
}
