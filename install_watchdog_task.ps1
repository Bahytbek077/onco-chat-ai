param(
    [string]$ProjectDir = $PSScriptRoot
)

$ErrorActionPreference = "Stop"

$taskName = "Umitai Watchdog"
$watchdogBat = Join-Path $ProjectDir "watchdog_loop.bat"

if (-not (Test-Path -LiteralPath $watchdogBat)) {
    throw "watchdog_loop.bat was not found in $ProjectDir"
}

$principal = New-ScheduledTaskPrincipal -UserId $env:USERNAME -LogonType Interactive -RunLevel Highest
$trigger = New-ScheduledTaskTrigger -AtLogOn
$action = New-ScheduledTaskAction -Execute $env:ComSpec -Argument "/c `"$watchdogBat`"" -WorkingDirectory $ProjectDir
$settings = New-ScheduledTaskSettingsSet `
    -AllowStartIfOnBatteries `
    -DontStopIfGoingOnBatteries `
    -ExecutionTimeLimit (New-TimeSpan -Seconds 0) `
    -MultipleInstances IgnoreNew `
    -RestartCount 3 `
    -RestartInterval (New-TimeSpan -Minutes 1) `
    -StartWhenAvailable

$existing = Get-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue
if ($existing) {
    Unregister-ScheduledTask -TaskName $taskName -Confirm:$false
}

Register-ScheduledTask `
    -TaskName $taskName `
    -Action $action `
    -Trigger $trigger `
    -Principal $principal `
    -Settings $settings `
    -Description "Keeps the local Umitai demo server running after Windows logon." | Out-Null

$task = Get-ScheduledTask -TaskName $taskName
$task | Select-Object TaskName, State
