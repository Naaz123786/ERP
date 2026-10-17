<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';
    public $timestamps = false;
    protected $guarded = [];
    protected $hidden = ['password', 'security_answer'];

    /** The legacy users table has no remember_token column. */
    public function getRememberTokenName()
    {
        return '';
    }

    /** Legacy login: accept email, mobile number or username. */
    public static function findForLogin(string $loginId): ?self
    {
        return static::where('email', $loginId)->orWhere('mobile_number', $loginId)->orWhere('username', $loginId)->first();
    }
}
