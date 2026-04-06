<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuration extends Model
{
    protected $guarded = [];

    /** Always work with the single-row config (id = 1) */
    public static function current(): static
    {
        return static::firstOrCreate(['id' => 1]);
    }
}
