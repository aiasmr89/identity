<?php

namespace App\Models;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\Http\Controllers\api\v1\Verification\VerificationController;
use Illuminate\Database\Eloquent\Model;

#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/v1/verification/create',
            controller: VerificationController::class . '@create',
            normalizationContext: ['groups' => ['read:create']],
            denormalizationContext: ['groups' => ['write:create']],
            name: 'verification.create'
        ),
        new Post(
            uriTemplate: '/v1/verification/verify',
            controller: VerificationController::class . '@verify',
            normalizationContext: ['groups' => ['read:verify']],
            denormalizationContext: ['groups' => ['write:verify']],
            name: 'verification.verify'
        )
    ]
)]
class Verification extends Model
{

    protected $fillable = ['phone',
        'code',
        'status',
        'otp_attempts',
        'otp_retry_count',
        'user_agent',
        'expire_at'];

    protected $casts = [
        'expire_at' => 'datetime',
        'status' => 'boolean',
    ];

}
