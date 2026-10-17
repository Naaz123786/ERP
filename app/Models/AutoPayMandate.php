<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AutoPayMandate extends Model
{
    protected $table = 'auto_pay_mandates';
    public $timestamps = false;
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
