<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;

class AssignRoleToUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:assign-role {loginId : The login ID of the user} {role : The role code to assign}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign a role to a user by login ID';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $loginId = $this->argument('loginId');
        $roleCode = $this->argument('role');

        $user = User::find($loginId);

        if (!$user) {
            $this->error("User with login ID {$loginId} not found.");
            return 1;
        }

        try {
            $user->assignRole($roleCode);
            $this->info("Successfully assigned role '{$roleCode}' to user {$loginId} ({$user->email}).");
            return 0;
        } catch (\Exception $e) {
            $this->error("Failed to assign role: " . $e->getMessage());
            return 1;
        }
    }
}
