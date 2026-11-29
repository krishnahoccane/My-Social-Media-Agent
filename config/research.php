<?php

return [
    'default_search_provider' => env('RESEARCH_SEARCH_PROVIDER', 'gemini_grounded'),
    'grounded_search_enabled' => (bool) env('RESEARCH_GROUNDED_SEARCH_ENABLED', true),
    'request_timeout_seconds' => (int) env('RESEARCH_TIMEOUT_SECONDS', 45),
    'max_sources_per_query' => (int) env('RESEARCH_MAX_SOURCES', 10),
    'max_daily_runs_per_brand' => 1,
    'max_weekly_runs_per_brand' => 1,
];
