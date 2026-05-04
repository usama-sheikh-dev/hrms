<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RefGender extends Model
{
    protected $table = 'tbl_ref_gender';

    protected $primaryKey = 'genderId';

    public $incrementing = true;

    protected $fillable = [
        'gender',
    ];

    /**
     * Admin staff members that have this gender.
     */
    public function adminStaffMembers(): HasMany
    {
        return $this->hasMany(AdminStaffMember::class, 'genderId', 'genderId');
    }
}
