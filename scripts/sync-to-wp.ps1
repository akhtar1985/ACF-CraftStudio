<#
.SYNOPSIS
  Sync ACF CraftStudio source (this folder) into the local WordPress install.
.DESCRIPTION
  Mirrors this plugin folder to:
    E:\sitepath\app\public\wp-content\plugins\acf-craftstudio\
  using robocopy. Run it from a REAL PowerShell window (the Claude sandbox
  Run button writes to a shadow copy and does NOT affect the real drive).
  Add -DryRun to preview without copying.
.EXAMPLE
  .\scripts\sync-to-wp.ps1
  .\scripts\sync-to-wp.ps1 -DryRun
#>
param(
    [string]$Destination = "E:\sitepath\app\public\wp-content\plugins\acf-craftstudio",
    [switch]$DryRun
)

$ErrorActionPreference = "Stop"
$Source = Split-Path -Parent $PSScriptRoot

if (-not (Test-Path -LiteralPath $Destination)) {
    New-Item -ItemType Directory -Path $Destination -Force | Out-Null
}

# Deployed plugin must match the release zip contents (WP.org scan-clean):
# exclude dev-only dirs and files so the installed copy never ships them.
$robocopyArgs = @($Source, $Destination, "/E",
    "/XD", "$Source\tests", "$Source\tools", "$Source\scripts", "$Source\docs",
          "$Source\.git", "$Source\.devin", "$Source\.freebuff", "$Source\node_modules",
    "/XF", "*.zip", ".gitignore", ".env", ".tmp-*", "*.local", "AGENTS.md", "wp-config.php",
    "/R:1", "/W:1", "/NFL", "/NDL", "/NJH", "/NJS")
if ($DryRun) { $robocopyArgs += "/L" }

Write-Host "Source : $Source"
Write-Host "Dest   : $Destination"
if ($DryRun) { Write-Host "(dry run - nothing will be copied)" }

robocopy @robocopyArgs
$code = $LASTEXITCODE

# robocopy: 0 = no changes, 1 = copied, 2 = extra files, 3 = copied+extra, 4+ = mismatch/errors>=8 fail
if ($code -ge 8) {
    throw "robocopy failed with exit code $code"
}

Write-Host "Sync complete (robocopy exit $code)."
Write-Host "Verify: compare timestamps/sizes in dest, then hard-refresh wp-admin (Ctrl+F5)."
