<?php

namespace Tests\Feature\Audit;

use App\Domain\Audit\AuditLogger;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_logger_redacts_sensitive_fields(): void
    {
        $user = User::factory()->create();
        $log = app(AuditLogger::class)->log(
            action: 'user.updated',
            resourceType: User::class,
            resourceId: $user->id,
            previousValues: ['password' => 'old-secret', 'name' => 'Old'],
            newValues: ['password' => 'new-secret', 'two_factor_secret' => 'TOTPSECRET', 'name' => 'New'],
            actor: $user,
        );

        $this->assertSame('[REDACTED]', $log->previous_values['password']);
        $this->assertSame('[REDACTED]', $log->new_values['password']);
        $this->assertSame('[REDACTED]', $log->new_values['two_factor_secret']);
        $this->assertSame('New', $log->new_values['name']);
    }

    public function test_audit_logs_cannot_be_updated_or_deleted_via_eloquent(): void
    {
        $log = app(AuditLogger::class)->log('system.check', 'System', 1);

        $this->expectException(LogicException::class);
        $log->update(['action' => 'tampered']);
    }

    public function test_audit_logs_cannot_be_deleted_via_eloquent(): void
    {
        $log = app(AuditLogger::class)->log('system.check', 'System', 1);

        $this->expectException(LogicException::class);
        $log->delete();

        $this->assertDatabaseHas('audit_logs', ['id' => $log->id]);
    }
}
