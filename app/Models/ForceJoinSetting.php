<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ForceJoinSetting extends Model
{
    protected $table = 'force_join_settings';

    protected $fillable = [
        'is_enabled',
        'check_existing_users',
        'message',
        'check_button_text',
        'not_joined_message',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'check_existing_users' => 'boolean',
    ];

    public static function current(): self
    {
        return static::findOrFail(1);
    }
}
