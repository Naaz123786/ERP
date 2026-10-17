<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AutoPayWebhookLog extends Model
{
    protected $table = 'auto_pay_webhook_log';
    public $timestamps = false;
    protected $guarded = [];
}
