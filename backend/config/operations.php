<?php

return [
    'stale_after_minutes' => 120,
    'queue_pending_warning' => env('OPERATIONS_QUEUE_PENDING_WARNING'),
    'backup_manifest' => storage_path('app/operations/backup-status.json'),
];