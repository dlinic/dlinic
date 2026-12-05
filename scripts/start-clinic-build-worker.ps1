param([switch] $Check)

$ErrorActionPreference = 'Stop'
$project = (Resolve-Path -LiteralPath (Split-Path -Parent $PSScriptRoot)).Path
$tools = Join-Path $project 'storage\app\private\build-toolchain'
$php = Join-Path $tools 'php-8.3.37\php.exe'
$node = Join-Path $tools 'node-v24.23.0-win-x64'
$java = 'C:\Program Files\Eclipse Adoptium\jdk-17.0.21.10002-hotspot'
$ruby = 'C:\Ruby33-x64\bin'
$sdk = [Environment]::GetEnvironmentVariable('ANDROID_HOME', 'User')
if ([string]::IsNullOrWhiteSpace($sdk)) { $sdk = Join-Path $env:LOCALAPPDATA 'Android\Sdk' }
$key = Join-Path $tools 'clinic-android-test-upload.p12'
$secret = Join-Path $tools 'clinic-android-test-upload.secret'
$missing = @()
foreach ($path in @($php, (Join-Path $node 'node.exe'), (Join-Path $java 'bin\java.exe'), (Join-Path $ruby 'fastlane.bat'), (Join-Path $sdk 'platforms\android-36\android.jar'), $key, $secret)) {
    if (-not (Test-Path -LiteralPath $path)) { $missing += $path }
}
if ($missing.Count) { throw ('Missing build requirements: ' + ($missing -join ', ')) }

# The worker clones committed Git content, so never consume queued jobs with stale build code.
$required = @('fastlane/Fastfile', 'fastlane/clinic_android.rb', 'app/Console/Commands/PrepareClinicAndroidBuild.php', 'scripts/patch_nativephp_android_cookie_logs.php', 'resources/nativephp/android-source/app/src/main/java/com/nativephp/mobile/network/WebViewManager.kt')
foreach ($path in $required) {
    $tracked = @(& git -C $project ls-tree -r --name-only HEAD -- $path)
    if ($LASTEXITCODE -ne 0 -or $tracked.Count -ne 1 -or $tracked[0] -ne $path) { throw 'Commit the build files to Git before starting the worker.' }
}
$changes = @(& git -C $project status --porcelain -- @required)
if ($LASTEXITCODE -ne 0 -or $changes.Count -gt 0) { throw 'Commit the latest build file changes to Git before starting the worker.' }

Add-Type -AssemblyName System.Security
$bytes = [System.Security.Cryptography.ProtectedData]::Unprotect([IO.File]::ReadAllBytes($secret), $null, [System.Security.Cryptography.DataProtectionScope]::CurrentUser)
try {
    $password = [Text.Encoding]::UTF8.GetString($bytes)
    if ([string]::IsNullOrEmpty($password)) { throw 'The protected test key password is empty.' }
    $env:JAVA_HOME = $java
    $env:ANDROID_HOME = $sdk
    $env:ANDROID_SDK_ROOT = $sdk
    $env:PATH = (Split-Path -Parent $php) + ';' + $node + ';' + (Join-Path $java 'bin') + ';' + $ruby + ';' + $env:PATH
    $env:ANDROID_KEYSTORE_FILE = $key
    $env:ANDROID_KEYSTORE_PASSWORD = $password
    $env:ANDROID_KEY_ALIAS = 'clinic-test-upload'
    $env:ANDROID_KEY_PASSWORD = $password
    $env:CLINIC_APPS_BUILD_SIGNING_ENV = 'ANDROID_KEYSTORE_FILE,ANDROID_KEYSTORE_PASSWORD,ANDROID_KEY_ALIAS,ANDROID_KEY_PASSWORD'
    if ($Check) { Write-Output 'Worker prerequisites are ready.'; exit 0 }
    Push-Location $project
    try {
        & $php artisan queue:work database_builds --queue=builds --sleep=3 --no-interaction
        exit $LASTEXITCODE
    } finally { Pop-Location }
} finally {
    [Array]::Clear($bytes, 0, $bytes.Length)
    foreach ($name in @('ANDROID_KEYSTORE_PASSWORD', 'ANDROID_KEY_PASSWORD')) { Remove-Item -LiteralPath ('Env:\' + $name) -ErrorAction SilentlyContinue }
}
