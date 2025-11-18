<?php

namespace App\Models;

class UserMeta extends BasicModel
{
    protected $fillable = ['user_id', 'meta_key', 'meta_value'];
}
