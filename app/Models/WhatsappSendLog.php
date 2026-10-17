<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class WhatsAppSendLog extends Model
{
    use BelongsToCompany;

    protected $table = 'whatsapp_send_log';

    public $timestamps = false;

    protected $fillable = [
        'company_id',
        'party_id',
        'party_name',
        'phone_number',
        'message_type',
        'sale_id',
        'invoice_number',
        'amount',
        'created_at',
    ];

    public function party()
    {
        return $this->belongsTo(Party::class, 'party_id');
    }
}
