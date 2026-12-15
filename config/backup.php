<?php

// Nightly backups: databases (php artisan db:backup) and uploaded files + keys (php artisan files:backup).
$dbPath = env('BACKUP_PATH', storage_path('app/backups'));
// Next to the database folder by default: BACKUP_PATH=~/backups/databases/daily gives ~/backups/files and ~/backups/keys.
$filesRoot = env('BACKUP_PATH') ? dirname((string) $dbPath, 2) : storage_path('app/backups');

return [
    // Folder for the dumps (one sub-folder per day). Outside the web root.
    'path' => $dbPath,

    // Days of backups kept.
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),

    // Optional passphrase: when set, every database dump is encrypted (AES-256) before it is saved
    // or copied offsite. Keep it OUTSIDE the server (password manager): without it a dump cannot be read.
    // Decrypt: openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -in FILE.sql.gz.enc -pass env:BACKUP_ENCRYPTION_KEY | gunzip
    'encryption_key' => env('BACKUP_ENCRYPTION_KEY', ''),

    // Optional filesystems.php disk that also receives each dump (offsite copy).
    'disk' => env('BACKUP_DISK', ''),

    // Copy of every uploaded file (prescriptions, lab reports, chat attachments, images).
    'files_path' => env('BACKUP_FILES_PATH', $filesRoot.'/files'),

    // Disks whose files are copied (only new or changed files are fetched each night).
    'file_disks' => array_values(array_filter(array_map('trim', explode(',', (string) env('BACKUP_FILE_DISKS', 'r2_private,r2_public,public,local,landing_uploads'))))),

    // Secret files the app cannot run without (booking QR signing key, Firebase service account).
    'keys_path' => env('BACKUP_KEYS_PATH', $filesRoot.'/keys'),
    'key_files' => [
        'storage/app/private/booking-qr-key.pem',
        'storage/app/firebase/service-account.json',
    ],
];
