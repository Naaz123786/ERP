<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class RecurringSchedule extends Model
{
    use BelongsToCompany;
    protected $table = 'recurring_schedules';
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
