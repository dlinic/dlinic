<?php

namespace App\Console\Commands;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Modules\Clinic\Models\ClinicStaff;

class FlagDefaultStaffPasswords extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clinic:flag-default-passwords
                            {--revoke-tokens : Revoke active Sanctum tokens for flagged accounts}
                            {--dry-run : Report matching accounts without modifying the database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Flag any ClinicStaff accounts still using the legacy default password so they must change it on next login';

    /**
     * Execute the console command.
     */
    public function handle(TenantManager $tenantManager): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $revokeTokens = (bool) $this->option('revoke-tokens');
        $flaggedCount = 0;

        if (config('tenancy.multi_database') && config('database.default') !== 'sqlite' && ! app()->runningUnitTests()) {
            $tenantManager->switchCentral();
            $clinics = Clinic::select(['id', 'name', 'database_name'])->get();

            foreach ($clinics as $clinic) {
                $tenantManager->setTenant($clinic);
                $flaggedCount += $this->scanCurrentDatabase($dryRun, $revokeTokens);
            }

            $tenantManager->forget();
        } else {
            $flaggedCount += $this->scanCurrentDatabase($dryRun, $revokeTokens);
        }

        $action = $dryRun ? 'Detected (dry-run)' : 'Flagged';
        $this->info("{$action} {$flaggedCount} staff account(s) still using the legacy default password.");

        return Command::SUCCESS;
    }

    protected function scanCurrentDatabase(bool $dryRun, bool $revokeTokens): int
    {
        $count = 0;

        ClinicStaff::withoutGlobalScopes()
            ->where('must_change_password', false)
            ->chunkById(100, function ($staffMembers) use (&$count, $dryRun, $revokeTokens) {
                foreach ($staffMembers as $staff) {
                    if (! $staff->password || ! Hash::check('123456789', (string) $staff->password)) {
                        continue;
                    }

                    $count++;

                    if ($dryRun) {
                        continue;
                    }

                    $staff->update(['must_change_password' => true]);
                    if ($revokeTokens) {
                        $staff->tokens()->delete();
                    }
                }
            });

        return $count;
    }
}
