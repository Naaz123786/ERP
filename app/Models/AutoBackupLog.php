<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class AutoBackupLog extends Model
{
    use BelongsToCompany;
    protected $table = 'auto_backup_log';
    public $timestamps = false;
    protected $guarded = [];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}
