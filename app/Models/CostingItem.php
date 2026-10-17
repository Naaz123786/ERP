<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class CostingItem extends Model
{
    use BelongsToCompany;
    protected $table = 'costing_items';
    public $timestamps = false;
    protected $guarded = [];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function costingHistory()
    {
        return $this->belongsTo(CostingHistory::class, 'costing_history_id');
    }
}
