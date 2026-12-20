<?php

use App\Models\ViewCount;

return [
    'enabled' => env('VISITOR_ANALYTICS_ENABLED', true),
    'table_name' => 'view_counts',
    'model' => ViewCount::class,
    'geoip' => false,
];
