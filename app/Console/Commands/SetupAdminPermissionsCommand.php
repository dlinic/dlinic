<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Admin\AdminPermissionSetupService;
use Illuminate\Console\Command;

class SetupAdminPermissionsCommand extends Command
{
    protected $signature = 'admin:permissions-setup
        {--initialize : Assign the initial root accounts on a fresh installation only}
        {--check : Check the two initial root accounts without changing data}';

    protected $description = 'Synchronize the panel permission catalog without resetting administrator roles';

    public function handle(AdminPermissionSetupService $setup): int
    {
        $rootEmails = $setup->rootEmails();

        if (($this->option('check') || $this->option('initialize')) && $rootEmails === []) {
            $this->error('ADMIN_INITIAL_ROOT_EMAILS is not configured.');

            return self::FAILURE;
        }

        if ($this->option('check')) {
            $users = User::whereIn('email', $rootEmails)->get();
            $valid = true;
            foreach ($rootEmails as $email) {
                $user = $users->first(fn (User $candidate): bool => strtolower((string) $candidate->email) === $email);
                $active = $user && $user->isSuperAdmin() && ! $user->is_suspended;
                $this->line($email.': '.($active ? 'active administrator' : 'missing, suspended, or not a panel administrator'));
                $valid = $valid && $active;
            }
            return $valid ? self::SUCCESS : self::FAILURE;
        }

        if ($this->option('initialize')) {
            $connection = (new User)->getConnection();
            if ($connection->table('admin_model_has_roles')->exists()) {
                $this->error('Initial roles are already assigned. Run without --initialize to preserve assignments.');
                return self::FAILURE;
            }
            $setup->snapshotLegacyAssignments();
            $setup->initialize($rootEmails);
        } else {
            $setup->syncCatalog();
        }

        $this->info('Admin permissions synchronized.');
        return self::SUCCESS;
    }
}
