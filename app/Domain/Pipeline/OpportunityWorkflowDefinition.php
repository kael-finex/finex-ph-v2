<?php

namespace App\Domain\Pipeline;

use App\Models\LoanApplication;

final class OpportunityWorkflowDefinition
{
    /** @var array<string, string> */
    private const LEGACY_STAGE_ALIASES = [
        'new' => 'review',
        'ongoing' => 'analysis_compliance',
        'contracted' => 'processing_contract',
        'awaiting_insurance' => 'processing_insurance',
        'for_disbursement' => 'disbursement',
    ];

    /** @var array<string, string> */
    private const PHASES = [
        'review' => 'A',
        'verification' => 'B',
        'for_schedule' => 'B',
        'scheduled' => 'B',
        'analysis_compliance' => 'C',
        'for_approval' => 'D',
        'final_requirements' => 'D',
        'processing_contract' => 'E',
        'processing_insurance' => 'F',
        'disbursement' => 'F',
        'closeout' => 'G',
        'closed' => 'G',
        'lost' => 'G',
    ];

    public static function canonicalStage(?string $stage): string
    {
        $stage = trim((string) $stage);

        return self::LEGACY_STAGE_ALIASES[$stage] ?? ($stage !== '' ? $stage : 'review');
    }

    public static function phaseFor(?string $stage): string
    {
        return self::PHASES[self::canonicalStage($stage)] ?? 'A';
    }

    public static function displayStage(LoanApplication $opportunity): string
    {
        return self::canonicalStage($opportunity->opportunity_stage);
    }

    public static function isLegacyStage(?string $stage): bool
    {
        return array_key_exists(trim((string) $stage), self::LEGACY_STAGE_ALIASES);
    }

    /** @return array<string, string> */
    public static function legacyAliases(): array
    {
        return self::LEGACY_STAGE_ALIASES;
    }
}
