<?php



namespace Database\Seeders;



use App\Models\HrmsDepartment;

use App\Models\HrmsOrgHead;

use App\Services\Hrms\HrmsOrganogramTierSync;

use Illuminate\Database\Seeder;



class HrmsOrgUnitsSeeder extends Seeder

{

    public function run(): void

    {

        if (HrmsOrgHead::query()->exists()) {

            return;

        }



        $tree = require database_path('seeders/data/navttc_hq_org_tree.php');

        $departmentByCode = HrmsDepartment::query()

            ->where('status', 'active')

            ->get()

            ->keyBy(fn (HrmsDepartment $d) => strtoupper((string) $d->code));



        app(HrmsOrganogramTierSync::class)->seedTree($tree, $departmentByCode);

    }

}

