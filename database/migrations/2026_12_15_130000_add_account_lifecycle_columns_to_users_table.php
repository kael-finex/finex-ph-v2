<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique()->after('id');
            $table->string('account_status', 30)->default('active')->after('email');
            $table->boolean('must_change_password')->default(false)->after('password');
            $table->boolean('mfa_enforced')->default(false)->after('must_change_password');
            $table->string('activation_token_hash', 64)->nullable()->after('remember_token');
            $table->timestamp('activation_expires_at')->nullable()->after('activation_token_hash');
            $table->timestamp('activated_at')->nullable()->after('activation_expires_at');
            $table->timestamp('suspended_at')->nullable()->after('activated_at');
            $table->timestamp('disabled_at')->nullable()->after('suspended_at');
            $table->timestamp('last_login_at')->nullable()->after('disabled_at');
            $table->unsignedSmallInteger('failed_login_attempts')->default(0)->after('last_login_at');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');

            $table->index('account_status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['account_status']);
            $table->dropColumn([
                'uuid',
                'account_status',
                'must_change_password',
                'mfa_enforced',
                'activation_token_hash',
                'activation_expires_at',
                'activated_at',
                'suspended_at',
                'disabled_at',
                'last_login_at',
                'failed_login_attempts',
                'locked_until',
            ]);
        });
    }
};
