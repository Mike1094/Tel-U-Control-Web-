<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LostFoundClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'lost_found_item_id',
        'user_id',
        'keterangan_klaim',
        'kontak_pengklaim',
        'foto_bukti',
        'status',
        'verified_by',
        'catatan_verifikasi',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function lostFoundItem()
    {
        return $this->belongsTo(LostFoundItem::class, 'lost_found_item_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
