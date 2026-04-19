<?php

namespace Init\WebsiteBuilderProfiles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteProfileActivation extends Model
{
    protected $table = 'website_builder_profile_activations';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'profile_id',
        'branch_name',
        'revision_id',
        'actor',
    ];

    protected $casts = [
        'actor' => 'array',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(WebsiteProfile::class, 'profile_id');
    }
}

