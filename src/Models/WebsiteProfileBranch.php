<?php

namespace Init\WebsiteBuilderProfiles\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteProfileBranch extends Model
{
    use HasUuids;

    protected $table = 'website_builder_profile_branches';

    protected $fillable = [
        'profile_id',
        'name',
        'head_revision_id',
        'created_from_revision_id',
        'is_main',
        'is_locked',
        'direct_write_policy',
        'created_by',
        'meta',
    ];

    protected $casts = [
        'is_main' => 'boolean',
        'is_locked' => 'boolean',
        'created_by' => 'array',
        'meta' => 'array',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(WebsiteProfile::class, 'profile_id');
    }
}

