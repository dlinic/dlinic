<?php

// Nightly database backup (php artisan db:backup).
return [
    // Folder for the dumps (one sub-folder per day). Outside the web root.
    'path' => env('BACKUP_PATH', storage_path('app/backups')),

    // Days of backups kept.
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),

    // Optional filesystems.php disk that also receives each dump (offsite copy).
    'disk' => env('BACKUP_DISK', ''),
];
