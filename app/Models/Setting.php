<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public static function get(string $key, $default = null)
    {
        return Cache::rememberForever("setting:$key", fn () => static::where('key', $key)->value('value') ?? $default);
    }

    public static function set(string $key, $value, string $group = 'general'): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
        Cache::forget("setting:$key");
    }
}
