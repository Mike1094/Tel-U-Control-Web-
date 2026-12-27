<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LostFoundMatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_item_id',
        'candidate_item_id',
        'similarity_score',
        'similarity_percent',
        'match_level',
        'top_matched_terms',
        'ml_metadata',
        'candidate_status',
        'marked_by',
        'computed_at',
    ];

    protected function casts(): array
    {
        return [
            'similarity_score' => 'float',
            'similarity_percent' => 'float',
            'top_matched_terms' => 'array',
            'ml_metadata' => 'array',
            'computed_at' => 'datetime',
        ];
    }

    public function sourceItem()
    {
        return $this->belongsTo(LostFoundItem::class, 'source_item_id');
    }

    public function candidateItem()
    {
        return $this->belongsTo(LostFoundItem::class, 'candidate_item_id');
    }

    public function marker()
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
