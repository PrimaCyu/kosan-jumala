<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SosialMedia extends Model
{
    protected $table = 'sosial_media';
    protected $fillable = ['title', 'url'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('global_sosial_media'));
        static::deleted(fn () => Cache::forget('global_sosial_media'));
    }
}
