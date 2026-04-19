<?php

namespace Init\WebsiteBuilderProfiles\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WebsiteProfileAudit extends Model
{
    use HasUuids;

    protected $table = 'website_builder_profile_audits';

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

