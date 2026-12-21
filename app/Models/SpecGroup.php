<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpecGroup extends Model
{
    protected $fillable = ['name', 'position'];

    public function specs(): HasMany
    {
        return $this->hasMany(ProductSpec::class);
    }
}
