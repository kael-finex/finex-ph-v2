<?php

namespace Tests\Feature;

use App\Domain\Lending\DocumentProgressService;
use App\Models\Lead;
use App\Models\LeadChecklistItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\EvidenceFixtures;
use Tests\TestCase;

class DocumentProgressServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_progress_rules_exclude_na_optional_provisional_rejected_and_superseded_and_separate_verification(): void
    {
        $user = User::factory()->create();

        $lead = Lead::query()->create([
            'lead_code' => 'LD-TEST-PROG-1',
            'company_or_name' => 'Progress Rules Corp',
            'lead_source' => 'referral',
            'stage' => 'requirements_collected',
            'priority' => 'normal',
            'assigned_cro_id' => $user->id,
            'created_by' => $user->id,
        ]);

        // 1. Applicable mandatory endorsement item - verified (counts as collected AND verified)
        LeadChecklistItem::query()->create([
            'lead_id' => $lead->id,
            'item_code' => 'E01',
            'title' => 'Loan Application Form',
            'pack_group' => 'endorsement',
            'requirement_level' => 'required',
            'is_provisional' => false,
            'status' => 'verified',
            'is_superseded' => false,
        ]);

        // 2. Applicable mandatory endorsement item - received (counts as collected ONLY, NOT verified)
        LeadChecklistItem::query()->create([
            'lead_id' => $lead->id,
            'item_code' => 'E02',
            'title' => 'Valid ID',
            'pack_group' => 'endorsement',
            'requirement_level' => 'required',
            'is_provisional' => false,
            'status' => 'received',
            'is_superseded' => false,
        ]);

        // 3. Applicable mandatory endorsement item - rejected (does NOT count as collected or verified)
        LeadChecklistItem::query()->create([
            'lead_id' => $lead->id,
            'item_code' => 'E03',
            'title' => 'Bank Statement',
            'pack_group' => 'endorsement',
            'requirement_level' => 'required',
            'is_provisional' => false,
            'status' => 'rejected',
            'is_superseded' => false,
        ]);

        // 4. Applicable mandatory completion item - pending (does NOT count)
        LeadChecklistItem::query()->create([
            'lead_id' => $lead->id,
            'item_code' => 'C01',
            'title' => 'GIS',
            'pack_group' => 'completion',
            'requirement_level' => 'required',
            'is_provisional' => false,
            'status' => 'pending',
            'is_superseded' => false,
        ]);

        // 5. Authorized Not Applicable item - MUST be excluded from denominator!
        LeadChecklistItem::query()->create([
            'lead_id' => $lead->id,
            'item_code' => 'E04',
            'title' => 'Board Resolution',
            'pack_group' => 'endorsement',
            'requirement_level' => 'required',
            'is_provisional' => false,
            'status' => 'not_applicable',
            'is_superseded' => false,
        ]);

        // 6. Unapproved provisional industry-proposed item - MUST be excluded from overall mandatory progress!
        LeadChecklistItem::query()->create([
            'lead_id' => $lead->id,
            'item_code' => 'IND-1',
            'title' => 'PCAB License',
            'pack_group' => 'industry_proposed',
            'requirement_level' => 'required',
            'is_provisional' => true,
            'status' => 'pending',
            'is_superseded' => false,
        ]);

        // 7. Superseded item - MUST be excluded completely!
        LeadChecklistItem::query()->create([
            'lead_id' => $lead->id,
            'item_code' => 'OLD-1',
            'title' => 'Old Industry Item',
            'pack_group' => 'endorsement',
            'requirement_level' => 'required',
            'is_provisional' => false,
            'status' => 'verified',
            'is_superseded' => true,
        ]);

        foreach ($lead->checklistItems()->whereIn('status', ['received', 'verified'])->get() as $fixture) {
            EvidenceFixtures::attach($fixture, $user);
        }

        $summary = app(DocumentProgressService::class)->summarizeLead($lead);

        // Applicable mandatory items = 4 (E01, E02, E03, C01). E04 is N/A, IND-1 is provisional, OLD-1 is superseded.
        $this->assertSame(4, $summary['overall']['total']);
        $this->assertSame(2, $summary['overall']['collected']); // E01 + E02
        $this->assertSame(1, $summary['overall']['verified']);  // E01 only
        $this->assertSame(2, $summary['overall']['missing']);   // E03 + C01
        $this->assertSame(50, $summary['overall']['percent']);
        $this->assertSame(25, $summary['overall']['verified_percent']);
    }

    public function test_zero_applicable_requirements_does_not_divide_by_zero(): void
    {
        $user = User::factory()->create();

        $lead = Lead::query()->create([
            'lead_code' => 'LD-TEST-PROG-0',
            'company_or_name' => 'Empty Checklist Corp',
            'lead_source' => 'referral',
            'stage' => 'new',
            'priority' => 'normal',
            'assigned_cro_id' => $user->id,
            'created_by' => $user->id,
        ]);

        $summary = app(DocumentProgressService::class)->summarizeLead($lead);

        $this->assertSame(0, $summary['overall']['total']);
        $this->assertSame(0, $summary['overall']['percent']);
        $this->assertSame(0, $summary['overall']['verified_percent']);
    }
}
