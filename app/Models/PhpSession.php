<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhpSession extends Model
{
    protected $table = 'php_sessions';
    public $timestamps = false;
    protected $guarded = [];
}
