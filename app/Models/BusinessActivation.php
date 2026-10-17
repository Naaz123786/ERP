<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessActivation extends Model
{
    protected $table = 'business_activations';
    public $timestamps = false;
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
