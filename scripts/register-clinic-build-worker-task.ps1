# Registers a Windows scheduled task that starts the clinic build worker when
# the current user logs in, and restarts it every minute if it stops/fails
# (for example when MySQL is not up yet). Run once from a normal PowerShell:
#   powershell -ExecutionPolicy Bypass -File scripts\register-clinic-build-worker-task.ps1
# Remove it with:
#   Unregister-ScheduledTask -TaskName 'Dlinic Clinic Build Worker' -Confirm:$false

$ErrorActionPreference = 'Stop'
$project = (Resolve-Path -LiteralPath (Split-Path -Parent $PSScriptRoot)).Path
$script = Join-Path $project 'scripts\start-clinic-build-worker.ps1'
$log = Join-Path $project 'storage\app\private\build-toolchain\worker-autostart.log'
$user = "$env:USERDOMAIN\$env:USERNAME"

$argument = "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -Command `"& '$script' *>> '$log'; exit `$LASTEXITCODE`""
$action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument $argument -WorkingDirectory $project
$trigger = New-ScheduledTaskTrigger -AtLogOn -User $user
$trigger.Delay = 'PT1M'
$settings = New-ScheduledTaskSettingsSet -ExecutionTimeLimit ([TimeSpan]::Zero) -RestartCount 999 `
    -RestartInterval (New-TimeSpan -Minutes 1) -MultipleInstances IgnoreNew `
    -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable
# Interactive logon of the same Windows user: the test signing key password is
# DPAPI-protected for this account, so the worker must run as this user.
$principal = New-ScheduledTaskPrincipal -UserId $user -LogonType Interactive -RunLevel Limited

Register-ScheduledTask -TaskName 'Dlinic Clinic Build Worker' `
    -Description 'Starts the Dlinic clinic app build queue worker at logon (restarts on failure).' `
    -Action $action -Trigger $trigger -Settings $settings -Principal $principal -Force |
    Select-Object TaskName, State
