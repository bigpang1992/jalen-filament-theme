<?php

return [
    'disk' => 'local',
    'directory' => 'ai-cs',
    'max_upload_kb' => 5120,
    'max_question_chars' => 500,
    'max_history' => 40,
    'retrieve_limit' => 6,
    'chunk_chars' => 700,
    'chunk_overlap' => 80,
    'ask_per_minute_ip' => 20,
    'ask_per_minute_visitor' => 12,
    'session_per_minute_ip' => 30,
    'embed_batch' => 16,
    'vector_scan_limit' => 800,
    'keyword_scan_limit' => 200,
    'keyword_token_limit' => 32,
    'max_extract_bytes' => 20971520,
    'live_index_ttl' => 60,
    'session_retention_days' => (int) env('AI_CS_SESSION_RETENTION_DAYS', 90),
];
