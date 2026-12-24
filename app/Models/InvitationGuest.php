<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvitationGuest extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'phone',
        'email',
        'company',
        'position',
        'industry',
        'sub_industry',
        'status',
        'sent_at',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    /**
     * Konversi nomor HP/WA ke format internasional (628xxx)
     */
    public function getFormattedPhoneAttribute(): string
    {
        $raw = (string)($this->phone ?? '');
        $digits = preg_replace('/[^0-9]/', '', $raw);

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return $digits;
    }
}
