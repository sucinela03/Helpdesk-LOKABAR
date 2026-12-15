<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KnowledgeArticle extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'category',
        'content',
        'embedding',
        'content_hash',
        'embedded_at',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'embedding' => 'array',       // JSON → array otomatis
        'embedded_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Cek apakah artikel perlu regenerate embedding
     */
    public function needsEmbedding(): bool
    {
        if (empty($this->embedding)) {
            return true;
        }

        $currentHash = hash('sha256', strip_tags($this->content));

        return $this->content_hash !== $currentHash;
    }

    /**
     * Scope: artikel yang sudah punya embedding
     */
    public function scopeWithEmbedding($query)
    {
        return $query->whereNotNull('embedding');
    }
}