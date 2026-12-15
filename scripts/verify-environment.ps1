<#
.SYNOPSIS
    Phase 0 environment verification script for Finex.
#>
[CmdletBinding()]
param(
    [string]$ProjectRoot = (Split-Path -Parent $PSScriptRoot)
)

$ErrorActionPreference = 'Continue'
Push-Location $ProjectRoot
try {
    Write-Host "=== Finex Phase 0 Environment Verification ===" -ForegroundColor Cyan

    $checks = @(
        @{ Name = 'Git';       Cmd = { (git --version) -join ' ' } },
        @{ Name = 'PHP';       Cmd = { (php -r "echo PHP_VERSION;") } },
        @{ Name = 'Composer';  Cmd = { (composer --version) -join ' ' } },
        @{ Name = 'Node.js';   Cmd = { (node -v) } },
        @{ Name = 'npm';       Cmd = { (npm.cmd -v) } },
        @{ Name = 'Python';    Cmd = { (python --version) -join ' ' } },
        @{ Name = 'uv';        Cmd = { (uv --version) } },
        @{ Name = 'Graphify';  Cmd = { (uv tool list | Select-String 'graphifyy').ToString().Trim() } },
        @{ Name = 'MySQL/DB';  Cmd = { (mysql --version) } }
    )

    foreach ($c in $checks) {
        try {
            $out = & $c.Cmd
            if ($LASTEXITCODE -eq 0 -and $out) {
                Write-Host "[VERIFIED] $($c.Name): $out" -ForegroundColor Green
            } else {
                Write-Host "[FAILED]   $($c.Name)" -ForegroundColor Red
            }
        } catch {
            Write-Host "[FAILED]   $($c.Name): $_" -ForegroundColor Red
        }
    }

    $obsidianPaths = @(
        (Join-Path $env:LOCALAPPDATA 'Programs\Obsidian\Obsidian.exe'),
        'C:\Program Files\Obsidian\Obsidian.exe'
    )
    $obsFound = $obsidianPaths | Where-Object { Test-Path $_ } | Select-Object -First 1
    if ($obsFound) {
        Write-Host "[VERIFIED] Obsidian: $obsFound" -ForegroundColor Green
    } else {
        Write-Host "[PENDING]  Obsidian executable not found in standard user/program paths" -ForegroundColor Yellow
    }

    Write-Host "`n=== Port Status (80, 443, 3306, 6379, 5173, 8000, 8080) ===" -ForegroundColor Cyan
    Get-NetTCPConnection -State Listen -ErrorAction SilentlyContinue |
        Where-Object { $_.LocalPort -in 80,443,3306,6379,5173,8000,8080 } |
        Select-Object LocalAddress, LocalPort, OwningProcess |
        Sort-Object LocalPort |
        Format-Table -AutoSize

    Write-Host "=== Workspace & Integration Checks ===" -ForegroundColor Cyan
    $paths = @(
        'AGENTS.md', '.gitignore', 'README.md',
        'docs\.obsidian\core-plugins.json', 'docs\00-Project-Overview\Home.md',
        '.agents\rules\graphify.md', '.agents\workflows\graphify.md',
        'graphify-out\graph.json'
    )
    foreach ($p in $paths) {
        $exists = Test-Path (Join-Path $ProjectRoot $p)
        $tag = if ($exists) { '[OK]     ' } else { '[MISSING]' }
        Write-Host "$tag $p"
    }
}
finally {
    Pop-Location
}
