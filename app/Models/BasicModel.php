<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BasicModel extends Model
{
    protected static function booted(): void
    {
        parent::booted();

        static::addGlobalScope('order', function (Builder $builder) {
            $builder->orderByDesc('id');
        });

        static::saving(function ($model) {
            if (array_key_exists('slug', $model->getAttributes()) || $model->isFillable('slug')) {
                if (!empty($model->slug)) {
                    $model->slug = Str::slug($model->slug);
                }
            }
        });
    }
}
