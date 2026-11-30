<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Channel extends Model
{
    protected $fillable = [
        'category',
        'title',
        'username',
        'members_count',
        'photo_url',
        'photo_file_id',
        'is_active',
    ];

    protected $casts = [
        'members_count' => 'integer',
        'is_active' => 'boolean',
    ];
}

