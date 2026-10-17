<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Salesman extends Model
{
    use BelongsToCompany;
    protected $table = 'salesmen';
    public $timestamps = false;
    protected $guarded = [];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function locations()
    {
        return $this->hasMany(SalesmanLocation::class, 'salesman_id');
    }

    public function latestLocation()
    {
        return $this->hasOne(SalesmanLocation::class, 'salesman_id')->latestOfMany('id');
    }
}
