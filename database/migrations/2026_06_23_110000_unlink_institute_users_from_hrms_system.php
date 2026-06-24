<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @return list<string>
     */
    private function targetEmails(): array
    {
        return [
            'hafizmanas3838@gmail.com',
            'hafizanas3838@gmail.com',
        ];
    }

    public function up(): void
    {
        $hrmsSystemId = (int) config('hrms.system_id', 8);

        foreach ($this->targetEmails() as $email) {
            $loginId = DB::table('login')->where('email', $email)->value('loginId');

            if (! $loginId) {
                continue;
            }

            DB::table('sys_user_roles')
                ->where('uid', $loginId)
                ->where('systemId', $hrmsSystemId)
                ->delete();

            DB::table('sys_user_permissions')
                ->where('uid', $loginId)
                ->where('systemId', $hrmsSystemId)
                ->delete();

            $amsSystemId = DB::table('sys_user_roles')
                ->where('uid', $loginId)
                ->where('systemId', '!=', $hrmsSystemId)
                ->orderBy('systemId')
                ->value('systemId');

            if ($amsSystemId) {
                DB::table('login')
                    ->where('loginId', $loginId)
                    ->update(['systemId' => $amsSystemId]);
            }
        }
    }

    public function down(): void
    {
        // Role assignments are environment-specific; not restored automatically.
    }
};
