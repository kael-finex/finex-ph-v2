<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('board_memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('board_title', 120); // President & CEO, COO, Treasurer, Director & Compliance Officer, Corporate Secretary
            $table->boolean('is_active')->default(true);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->timestamps();
        });

        Schema::create('committees', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('meeting_schedule_rule')->nullable();
            $table->string('cutoff_rule')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('committee_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('committee_id')->constrained('committees')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role_in_committee', 80)->default('member');
            $table->boolean('is_active')->default(true);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->timestamps();

            $table->unique(['committee_id', 'user_id'], 'committee_member_unique');
        });

        Schema::create('approval_authority_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('authority_tier', 80); // Credit Head | Credit Committee | President / CEO
            $table->string('role_name', 80);
            $table->decimal('min_amount', 15, 2)->nullable();
            $table->decimal('max_amount', 15, 2)->nullable();
            $table->boolean('requires_committee')->default(false);
            $table->string('config_status', 30)->default('pending_configuration'); // pending_configuration | active | retired
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reporting_relationships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subordinate_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('supervisor_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('relationship_type', 30)->default('direct'); // direct | acting | dotted
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporting_relationships');
        Schema::dropIfExists('approval_authority_rules');
        Schema::dropIfExists('committee_members');
        Schema::dropIfExists('committees');
        Schema::dropIfExists('board_memberships');
    }
};
