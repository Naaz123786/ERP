<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class DebitNote extends Model
{
    use BelongsToCompany;
    protected $table = 'debit_notes';
    public $timestamps = false;
    protected $guarded = [];

    public function party()
    {
        return $this->belongsTo(Party::class, 'party_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items()
    {
        return $this->hasMany(DebitNoteItem::class, 'debit_note_id');
    }
}
