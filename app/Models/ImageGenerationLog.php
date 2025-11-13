<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImageGenerationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'endpoint',
        'model',
        'prompt',
        'input_parameters',
        'output_images',
        'credits_used',
        'status',
        'error_message',
        'response_time',
    ];

    protected $casts = [
        'input_parameters' => 'array',
        'output_images' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the log
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get endpoint display name
     */
    public function getEndpointNameAttribute(): string
    {
        return match($this->endpoint) {
            'generate' => 'Image Generation',
            'edit' => 'Image Editing (Gemini)',
            'edit-mask' => 'Mask-Based Editing (Imagen)',
            'upscale' => 'Image Upscaling (Imagen)',
            default => $this->endpoint
        };
    }

    /**
     * Get status badge color
     */
    public function getStatusColorAttribute(): string
    {
        return $this->status === 'success' ? 'success' : 'danger';
    }
}
