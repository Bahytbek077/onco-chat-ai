$ErrorActionPreference = "Stop"

$taskName = "Umitai Watchdog"
$task = Get-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue
if (-not $task) {
    Write-Output '{"ok":false,"installed":false,"error":"Scheduled task Umitai Watchdog is missing"}'
    exit 1
}

$action = $task.Actions | Select-Object -First 1
$expectedBat = Join-Path $PSScriptRoot "watchdog_loop.bat"
$expectedArgument = "/c `"$expectedBat`""
$actionPath = [string]$action.Execute
$actionArgument = [string]$action.Arguments
$workingDirectory = [string]$action.WorkingDirectory

$ok = $actionPath -ieq $env:ComSpec -and $actionArgument -ieq $expectedArgument -and $workingDirectory -ieq $PSScriptRoot
$result = [ordered]@{
    ok = $ok
    installed = $true
    state = [string]$task.State
    action = $actionPath
    argument = $actionArgument
    working_directory = $workingDirectory
    expected_action = $env:ComSpec
    expected_argument = $expectedArgument
    expected_working_directory = $PSScriptRoot
}

$result | ConvertTo-Json -Compress
if (-not $ok) {
    exit 1
}
