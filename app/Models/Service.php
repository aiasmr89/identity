<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Service extends BasicModel
{
    protected $fillable = ['name', 'display_name'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
