<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Cheque extends Model
{
    use BelongsToCompany;
    protected $table = 'cheques';
    public $timestamps = false;
    protected $guarded = [];

    public function party()
    {
        return $this->belongsTo(Party::class, 'party_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}
