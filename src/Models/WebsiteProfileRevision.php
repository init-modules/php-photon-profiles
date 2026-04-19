<?php

namespace Init\WebsiteBuilderProfiles\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteProfileRevision extends Model
{
    use HasUuids;

    protected $table = 'website_builder_profile_revisions';

    protected $fillable = [
        'profile_id',
        'branch_name',
        'parents',
        'message',
        'actor',
        'change_summary',
        'tree_hash',
        'tree',
    ];

    protected $casts = [
        'parents' => 'array',
        'actor' => 'array',
        'change_summary' => 'array',
        'tree' => 'array',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(WebsiteProfile::class, 'profile_id');
    }
}

