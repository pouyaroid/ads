<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class ForceJoinChannel extends Model
{
    protected $table = 'force_join_channels';

    protected $fillable = [
        'channel_id',
        'title',
        'username',
        'invite_link',
        'button_text',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'channel_id' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')
                     ->orderBy('id');
    }
}
