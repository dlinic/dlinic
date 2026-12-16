<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clinics')) {
            return;
        }

        Schema::table('clinics', function (Blueprint $table): void {
            if (! Schema::hasColumn('clinics', 'is_trial')) {
                $table->boolean('is_trial')->default(false)->index()->after('status');
            }
            if (! Schema::hasColumn('clinics', 'trial_source')) {
                $table->string('trial_source', 32)->nullable()->after('is_trial');
            }
            if (! Schema::hasColumn('clinics', 'trial_started_at')) {
                $table->timestamp('trial_started_at')->nullable()->after('trial_source');
            }
            if (! Schema::hasColumn('clinics', 'trial_ends_at')) {
                $table->timestamp('trial_ends_at')->nullable()->index()->after('trial_started_at');
            }
            if (! Schema::hasColumn('clinics', 'trial_expired_at')) {
                $table->timestamp('trial_expired_at')->nullable()->after('trial_ends_at');
            }
            if (! Schema::hasColumn('clinics', 'trial_converted_at')) {
                $table->timestamp('trial_converted_at')->nullable()->after('trial_expired_at');
            }
            if (! Schema::hasColumn('clinics', 'awaiting_kyc_activation')) {
                $table->boolean('awaiting_kyc_activation')->default(false)->index()->after('trial_converted_at');
            }
            if (! Schema::hasColumn('clinics', 'awaiting_kyc_billing_id')) {
                $table->unsignedBigInteger('awaiting_kyc_billing_id')->nullable()->after('awaiting_kyc_activation');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('clinics')) {
            return;
        }

        $columns = array_values(array_filter([
            'is_trial',
            'trial_source',
            'trial_started_at',
            'trial_ends_at',
            'trial_expired_at',
            'trial_converted_at',
            'awaiting_kyc_activation',
            'awaiting_kyc_billing_id',
        ], static fn (string $col): bool => Schema::hasColumn('clinics', $col)));

        if ($columns !== []) {
            Schema::table('clinics', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }
};
