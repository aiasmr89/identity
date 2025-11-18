<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'email',
        'email_verified_at',
        'display_name',
        'remember_token'
    ];

    protected static function booted(): void
    {
        parent::booted();

        static::addGlobalScope('order', function (Builder $builder) {
            $builder->orderByDesc('id');
        });
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->withTimestamps();
    }

    public function address(): HasMany
    {
        return $this->hasMany(UserAddress::class);
    }
    
    public function metas(): HasMany
    {
        return $this->hasMany(UserMeta::class);
    }

    public function files(): hasMany
    {
        return $this->hasMany(File::class, 'fileable_id');
    }

    protected function casts(): array
    {
        return [
            'services' => 'array'
        ];
    }
}
