<?php

return [
    // Queue to use for background processing. If null/empty, dispatches use the default queue.
    // Configure via SEARCH_QUEUE in .env, e.g., SEARCH_QUEUE=search
    'queue' => env('SEARCH_QUEUE', null),
    // Proposed change 4: caching of match candidates per target signature and filters
    // Enable/disable caching (default: disabled)
    'enable_match_cache' => filter_var(env('ENABLE_MATCH_CACHE', false), FILTER_VALIDATE_BOOLEAN),
    // TTL in seconds for cached ID lists
    'match_cache_ttl' => (int) env('MATCH_CACHE_TTL', 120),
    // A TargetPattern still "processing" with no update for this many minutes is treated as
    // abandoned (its run was killed) and retried on the next Target search. Keep this above
    // the fill/expand jobs' 300s timeout so a live run is never mistaken for a dead one.
    'stale_processing_minutes' => (int) env('SEARCH_STALE_PROCESSING_MINUTES', 10),
];
