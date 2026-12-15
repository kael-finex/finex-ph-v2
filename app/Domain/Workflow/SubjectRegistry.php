<?php

namespace App\Domain\Workflow;

use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\WorkflowInstance;
use InvalidArgumentException;

class SubjectRegistry
{
    public const ALLOWED_SUBJECTS = [
        'demo_workflow_record' => WorkflowInstance::class,
        'workflow_instance' => WorkflowInstance::class,
        'loan_application' => LoanApplication::class,
        'lead' => Lead::class,
    ];

    public static function resolve(string $alias): string
    {
        if (! isset(self::ALLOWED_SUBJECTS[$alias])) {
            throw new InvalidArgumentException("Unsupported or unauthorized workflow subject type [{$alias}].");
        }

        return self::ALLOWED_SUBJECTS[$alias];
    }

    public static function isAllowed(string $alias): bool
    {
        return isset(self::ALLOWED_SUBJECTS[$alias]);
    }
}
