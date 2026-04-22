<?php

namespace Init\PhotonProfiles\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WebsiteProfileAudit extends Model
{
    use HasUuids;

    protected $table = 'photon_profile_audits';

    protected $fillable = [
        'profile_id',
        'event',
        'actor',
        'payload',
    ];

    protected $casts = [
        'actor' => 'array',
        'payload' => 'array',
    ];
}

