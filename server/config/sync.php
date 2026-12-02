<?php
return [
    'registration' => env('REGISTRATION', 'open'),
    'blob_ttl_days' => (int) env('BLOB_TTL_DAYS', 14),
    'inactive_device_days' => (int) env('INACTIVE_DEVICE_DAYS', 30),
    'sync_history_days' => (int) env('SYNC_HISTORY_DAYS', 180),
    'max_chunk_bytes' => (int) env('MAX_CHUNK_BYTES', 8 * 1024 * 1024),
    'default_quota_bytes' => (int) env('DEFAULT_QUOTA_MB', 500) * 1024 * 1024,
    'server_version' => env('SERVER_VERSION', '1.0.0'),
    'admin_ip_allowlist' => array_values(array_filter(array_map('trim', explode(',', env('ADMIN_IP_ALLOWLIST', ''))))),
    'admin_session_lifetime' => (int) env('ADMIN_SESSION_LIFETIME', 30),
];
