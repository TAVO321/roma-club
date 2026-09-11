<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public $timestamps = true;

    protected $fillable = ['key', 'value'];

    private static array $resolved = [];

    public static function get(string $key, mixed $default = null): mixed
    {
        if (! array_key_exists($key, static::$resolved)) {
            static::$resolved[$key] = Cache::rememberForever("settings.{$key}", function () use ($key, $default) {
                return static::query()->where('key', $key)->value('value') ?? $default;
            });
        }

        return static::$resolved[$key];
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        static::$resolved[$key] = $value;
        Cache::forget("settings.{$key}");
    }
}
