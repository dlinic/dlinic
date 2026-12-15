<?php

return [
    /**
     * The version of your app.
     * It is used to determine if the app needs to be updated.
     * Increment this value every time you release a new version of your app.
     */
    'version' => env('NATIVEPHP_APP_VERSION', '1.0.0'),

    /**
     * The ID of your application. This should be a unique identifier
     * usually in the form of a reverse domain name.
     * For example: com.nativephp.app
     */
    'app_id' => env('NATIVEPHP_APP_ID', 'com.nativephp.app'),

    /**
     * If your application allows deep linking, you can specify the scheme
     * to use here. This is the scheme that will be used to open your
     * application from within other applications.
     * For example: "nativephp"
     *
     * This would allow you to open your application using a URL like:
     * nativephp://some/path
     */
    'deeplink_scheme' => env('NATIVEPHP_DEEPLINK_SCHEME'),

    /**
     * The author of your application.
     */
    'author' => env('NATIVEPHP_APP_AUTHOR'),

    /**
     * The copyright notice for your application.
     */
    'copyright' => env('NATIVEPHP_APP_COPYRIGHT'),

    /**
     * The description of your application.
     */
    'description' => env('NATIVEPHP_APP_DESCRIPTION', 'An awesome app built with NativePHP'),

    /**
     * The Website of your application.
     */
    'website' => env('NATIVEPHP_APP_WEBSITE', 'https://nativephp.com'),

    /**
     * The default service provider for your application. This provider
     * takes care of bootstrapping your application and configuring
     * any global hotkeys, menus, windows, etc.
     */
    'provider' => \App\Providers\NativeAppServiceProvider::class,

    /**
     * A list of environment keys that should be removed from the
     * .env file when the application is bundled for production.
     * You may use wildcards to match multiple keys.
     */
    'cleanup_env_keys' => [
        'APP_KEY',
        'APP_PREVIOUS_KEYS',
        'APP_URL',
        'DATABASE_URL',
        'DB_*',
        'CACHE_*',
        'QUEUE_*',
        'REDIS_*',
        'SESSION_*',
        'PUSHER_*',
        'VITE_*',
        'AWS_*',
        'AZURE_*',
        'GITHUB_*',
        'DO_SPACES_*',
        'PAYMOB_*',
        'MOYASAR_*',
        'NATIVEPHP_ANDROID_ALLOW_LOCAL_PREVIEW',
        'ANDROID_KEYSTORE_*',
        'ANDROID_KEY_*',
        // NATIVEPHP_START_URL is kept: the release app reads its first page from it (not a secret).
        '*_SECRET',
        'ZEPHPYR_*',
        'NATIVEPHP_UPDATER_PATH',
        'NATIVEPHP_APPLE_ID',
        'NATIVEPHP_APPLE_ID_PASS',
        'NATIVEPHP_APPLE_TEAM_ID',
        'NATIVEPHP_AZURE_PUBLISHER_NAME',
        'NATIVEPHP_AZURE_ENDPOINT',
        'NATIVEPHP_AZURE_CERTIFICATE_PROFILE_NAME',
        'NATIVEPHP_AZURE_CODE_SIGNING_ACCOUNT_NAME',
        // Server-only secrets and service keys: the phone never needs them.
        'R2_*',
        'TWILIO_*',
        'ULTRAMSG_*',
        'CLOUDFLARE_*',
        'WEBRTC_TURN_*',
        'FCM_*',
        'FIREBASE_CREDENTIALS',
        'MAIL_*',
        'MOBILE_PREVIEW_TOKEN',
        'HEALTH_TOKEN',
        'AUTH_OTP_TEST_CODE',
        'ADMIN_*',
        'TELESCOPE_*',
        'BACKUP_*',
        'MEMCACHED_*',
        '*_TOKEN',
        '*_PASSWORD',
        '*_SECRET_*',
        '*_API_KEY',
    ],

    /**
     * A list of files and folders that should be removed from the
     * final app before it is bundled for production.
     * You may use glob / wildcard patterns here.
     */
    'cleanup_exclude_files' => [
        'temp',
        'content',
        'node_modules',
        '*/tests',
        'tests',
        'database/seeders',
        'database/seeders/*',
        'scripts',
        'scripts/*',
        // Local cleanup archive (emulator, design and obsolete artifacts).
        'archive',
        'archive/*',
        'android-app-audit',
        'android-app-audit/*',
        'tests/evidence',
        'tests/evidence/*',
        // Keep release bundles free of local QA captures and graph artifacts.
        'screenshots',
        'screenshots/*',
        'graphify-out',
        'graphify-out/*',
        'storybook-static',
        'storybook-static/*',
        '.route_inventory.tmp.json',
        '.phpunit.result.cache',
        '.env.*',
        '.aws',
        '*.jks',
        '*.keystore',
        'bootstrap/cache/config.php',
        'storage/framework/sessions',
        'storage/framework/testing',
        'storage/logs/*.log',
        'database/database.sqlite',
        // Server key files and backups never ship inside the app.
        'storage/app/firebase',
        'storage/app/firebase/*',
        'storage/app/private',
        'storage/app/private/*',
        'storage/app/backups',
        'storage/app/backups/*',
    ],

    // Native push (free FCM bridge in resources/nativephp/android-source/.../push).
    // Without this flag the Android build strips POST_NOTIFICATIONS from the manifest.
    'permissions' => [
        'push_notifications' => filter_var(env('NATIVEPHP_PUSH_NOTIFICATIONS', true), FILTER_VALIDATE_BOOL),
    ],

    // Keep Laravel booted between mobile requests so screen changes and chat
    // actions do not pay the full framework startup cost each time.
    'runtime' => [
        'mode' => env('NATIVEPHP_RUNTIME_MODE', 'persistent'),
        'reset_instances' => true,
        'gc_between_dispatches' => false,
    ],

    // iOS asks the user before the camera, microphone or photos are used, and shows this text
    // as the reason; without it the app is closed on first use and App Review rejects it.
    // NativePHP does not read these from nativephp.json any more: native:sync-ios-permissions
    // writes them into nativephp/ios Info.plist (it runs on its own before every iOS build).
    'ios' => [
        'usage_descriptions' => [
            'NSCameraUsageDescription' => 'نحتاج صلاحية الوصول للكاميرا لمسح باركود وQR العيادة وربط ملفك الطبي تلقائياً، ولمكالمات الفيديو مع الطبيب.',
            'NSMicrophoneUsageDescription' => 'نحتاج صلاحية الميكروفون لمكالمات الفيديو والصوت مع الطبيب ولتسجيل الرسائل الصوتية في المحادثة.',
            'NSPhotoLibraryUsageDescription' => 'نحتاج الوصول لصورك لإرفاق الروشتات والتحاليل والصور في المحادثة مع العيادة.',
        ],
    ],

    'android' => [
        'trusted_origin' => env('NATIVEPHP_ANDROID_TRUSTED_ORIGIN'),
        'allow_local_preview' => filter_var(env('NATIVEPHP_ANDROID_ALLOW_LOCAL_PREVIEW', false), FILTER_VALIDATE_BOOL),
        'compile_sdk' => (int) env('NATIVEPHP_ANDROID_COMPILE_SDK', 36),
        'min_sdk' => (int) env('NATIVEPHP_ANDROID_MIN_SDK', 30),
        'target_sdk' => (int) env('NATIVEPHP_ANDROID_TARGET_SDK', 36),
        'gradle_jdk_path' => env('NATIVEPHP_GRADLE_PATH'),
        'android_sdk_path' => env('NATIVEPHP_ANDROID_SDK_LOCATION'),
        'emulator_path' => env('ANDROID_EMULATOR'),
        '7zip-location' => env('NATIVEPHP_7ZIP_LOCATION', 'C:\\Program Files\\7-Zip\\7z.exe'),
    ],

    /**
     * The NativePHP updater configuration.
     */
    'updater' => [
        /**
         * Whether or not the updater is enabled. Please note that the
         * updater will only work when your application is bundled
         * for production.
         */
        'enabled' => env('NATIVEPHP_UPDATER_ENABLED', true),

        /**
         * The updater provider to use.
         * Supported: "github", "s3", "spaces"
         */
        'default' => env('NATIVEPHP_UPDATER_PROVIDER', 'spaces'),

        'providers' => [
            'github' => [
                'driver' => 'github',
                'repo' => env('GITHUB_REPO'),
                'owner' => env('GITHUB_OWNER'),
                'token' => env('GITHUB_TOKEN'),
                'vPrefixedTagName' => env('GITHUB_V_PREFIXED_TAG_NAME', true),
                'private' => env('GITHUB_PRIVATE', false),
                'channel' => env('GITHUB_CHANNEL', 'latest'),
                'releaseType' => env('GITHUB_RELEASE_TYPE', 'draft'),
            ],

            's3' => [
                'driver' => 's3',
                'key' => env('AWS_ACCESS_KEY_ID'),
                'secret' => env('AWS_SECRET_ACCESS_KEY'),
                'region' => env('AWS_DEFAULT_REGION'),
                'bucket' => env('AWS_BUCKET'),
                'endpoint' => env('AWS_ENDPOINT'),
                'path' => env('NATIVEPHP_UPDATER_PATH', null),
            ],

            'spaces' => [
                'driver' => 'spaces',
                'key' => env('DO_SPACES_KEY_ID'),
                'secret' => env('DO_SPACES_SECRET_ACCESS_KEY'),
                'name' => env('DO_SPACES_NAME'),
                'region' => env('DO_SPACES_REGION'),
                'path' => env('NATIVEPHP_UPDATER_PATH', null),
            ],
        ],
    ],

    /**
     * The queue workers that get auto-started on your application start.
     */
    'queue_workers' => [
        'default' => [
            'queues' => ['default'],
            'memory_limit' => 128,
            'timeout' => 60,
            'sleep' => 3,
        ],
    ],

    /**
     * Define your own scripts to run before and after the build process.
     */
    'prebuild' => [
        // 'npm run build',
    ],

    'postbuild' => [
        // 'rm -rf public/build',
    ],

    /**
     * Custom PHP binary path.
     */
    'binary_path' => env('NATIVEPHP_PHP_BINARY_PATH', null),
];
