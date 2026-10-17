<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class CostingHistory extends Model
{
    use BelongsToCompany;
    protected $table = 'costing_history';
    public $timestamps = false;
    protected $guarded = [];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function items()
    {
        return $this->hasMany(CostingItem::class, 'costing_history_id');
    }
}
