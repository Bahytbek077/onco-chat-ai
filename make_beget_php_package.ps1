$ErrorActionPreference = "Stop"

$projectDir = $PSScriptRoot
$distDir = Join-Path $projectDir "dist"
$stamp = Get-Date -Format "yyyyMMdd_HHmmss"
$packageRoot = Join-Path $distDir "umitai_beget_php_$stamp"
$zipPath = "$packageRoot.zip"

New-Item -ItemType Directory -Force -Path $packageRoot | Out-Null
Copy-Item -LiteralPath (Join-Path $projectDir "beget_php\index.php") -Destination (Join-Path $packageRoot "index.php") -Force
Copy-Item -LiteralPath (Join-Path $projectDir "beget_php\health.php") -Destination (Join-Path $packageRoot "health.php") -Force
Copy-Item -LiteralPath (Join-Path $projectDir "beget_php\version.txt") -Destination (Join-Path $packageRoot "version.txt") -Force
Copy-Item -LiteralPath (Join-Path $projectDir "beget_php\.htaccess") -Destination (Join-Path $packageRoot ".htaccess") -Force
Copy-Item -LiteralPath (Join-Path $projectDir "knowledge_base.json") -Destination $packageRoot -Force
Copy-Item -LiteralPath (Join-Path $projectDir "clinic_knowledge_base_v2.json") -Destination $packageRoot -Force

if (Test-Path -LiteralPath $zipPath) {
    Remove-Item -LiteralPath $zipPath -Force
}

Compress-Archive -Path (Join-Path $packageRoot "*") -DestinationPath $zipPath -Force
Remove-Item -LiteralPath $packageRoot -Recurse -Force

Write-Output $zipPath
