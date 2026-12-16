<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('loan_application_id')->nullable()->constrained('loan_applications')->nullOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('contact_phone', 40)->nullable()->index();
            $table->string('contact_email', 255)->nullable()->index();
            $table->string('contact_label', 200)->nullable();
            $table->string('channel', 30)->default('sms')->index();
            $table->string('status', 30)->default('open')->index(); // open, closed, archived, unmatched
            $table->unsignedInteger('unread_count')->default(0);
            $table->string('last_message_preview', 255)->nullable();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('communication_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 30)->index(); // sms, email, call, note, system
            $table->string('direction', 20)->default('outbound'); // inbound, outbound, internal
            $table->string('subject', 255)->nullable();
            $table->text('body');
            $table->text('sanitized_html')->nullable();
            $table->string('status', 30)->default('sent')->index(); // queued, dispatched, sent, delivered, failed, expired, cancelled, missed, completed
            $table->string('provider_event_id', 120)->nullable()->unique();
            $table->string('idempotency_key', 120)->nullable()->unique();
            $table->string('email_message_id', 255)->nullable()->index();
            $table->unsignedInteger('call_duration_seconds')->nullable();
            $table->string('failure_reason', 500)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at')->useCurrent()->index();
            $table->timestamps();
        });

        Schema::create('communication_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 150);
            $table->string('channel', 30)->default('sms');
            $table->string('category', 80);
            $table->string('subject', 255)->nullable();
            $table->text('body');
            $table->string('status', 30)->default('draft'); // draft, approved
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mobile_devices', function (Blueprint $table) {
            $table->id();
            $table->string('device_uid', 100)->unique();
            $table->string('name', 120);
            $table->string('company_number', 40);
            $table->json('capabilities')->nullable(); // ["sms", "calls", "click_to_call"]
            $table->foreignId('assigned_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedBigInteger('sanctum_token_id')->nullable();
            $table->string('app_version', 40)->nullable();
            $table->string('android_version', 40)->nullable();
            $table->unsignedTinyInteger('battery_level')->nullable();
            $table->string('network_type', 40)->nullable();
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('last_sms_sync_at')->nullable();
            $table->timestamp('last_call_sync_at')->nullable();
            $table->text('last_error')->nullable();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('device_pairing_requests', function (Blueprint $table) {
            $table->id();
            $table->string('device_name', 120);
            $table->string('company_number', 40);
            $table->json('capabilities')->nullable();
            $table->foreignId('assigned_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('code_hash', 128)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('used_at')->nullable();
            $table->foreignId('used_by_device_id')->nullable()->constrained('mobile_devices')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('integration_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider_key', 60)->unique(); // email_smtp_imap, telephony_sip, malware_scanner, webhooks
            $table->string('display_name', 120);
            $table->boolean('is_enabled')->default(false);
            $table->string('health_status', 30)->default('not_configured'); // not_configured, healthy, warning, error
            $table->text('encrypted_config')->nullable();
            $table->json('public_metadata')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_settings');
        Schema::dropIfExists('device_pairing_requests');
        Schema::dropIfExists('mobile_devices');
        Schema::dropIfExists('communication_templates');
        Schema::dropIfExists('communication_messages');
        Schema::dropIfExists('conversations');
    }
};
