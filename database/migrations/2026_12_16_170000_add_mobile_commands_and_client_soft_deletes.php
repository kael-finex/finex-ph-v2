<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('clients', 'archived_by')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->foreignId('archived_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();
            });
        }

        Schema::create('mobile_device_commands', function (Blueprint $table) {
            $table->id();
            $table->uuid('command_uuid')->unique();
            $table->foreignId('mobile_device_id')->constrained('mobile_devices')->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
            $table->foreignId('communication_message_id')->nullable()->constrained('communication_messages')->nullOnDelete();
            $table->string('command_type', 20)->index(); // sms, call
            $table->string('recipient_number', 40);
            $table->json('payload')->nullable();
            $table->string('status', 30)->default('queued')->index(); // queued, dispatched, acknowledged, completed, failed, expired
            $table->string('idempotency_key', 120)->nullable()->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('failure_reason', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['mobile_device_id', 'status', 'expires_at'], 'mdc_device_status_exp_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_device_commands');
        Schema::table('clients', function (Blueprint $table) {
            $table->dropConstrainedForeignId('archived_by');
            $table->dropSoftDeletes();
        });
    }
};
