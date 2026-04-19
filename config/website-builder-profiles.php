<?php

return [
    'route_prefix' => 'api/website-builder-profiles/v1',
    'middleware' => ['api'],
    'manage_middleware' => ['auth:sanctum'],
    'activation_key' => 'public-site',
];

