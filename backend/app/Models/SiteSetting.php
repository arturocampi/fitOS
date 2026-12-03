<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    public $incrementing = false;

    protected $fillable = ['default_theme', 'version'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    public static function current(): self
    {
        return static::findOrFail(1);
    }
}
