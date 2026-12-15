<#
.SYNOPSIS
    Idempotent Phase 0 Windows setup script for Finex.
.DESCRIPTION
    Creates required project directories, ensures uv/Python 3.12/Graphify and Obsidian
    are installed, configures Graphify Antigravity integration, and initializes Git on main.
#>
[CmdletBinding()]
param(
    [string]$ProjectRoot = (Split-Path -Parent $PSScriptRoot)
)

$ErrorActionPreference = 'Stop'
Push-Location $ProjectRoot
try {
    Write-Host "=== Finex Phase 0 Setup ($ProjectRoot) ===" -ForegroundColor Cyan

    $dirs = @(
        'docs\00-Project-Overview', 'docs\01-Business-Requirements', 'docs\02-System-Architecture',
        'docs\03-Database-Design', 'docs\04-Security', 'docs\05-RBAC', 'docs\06-Workflows',
        'docs\07-API-Documentation', 'docs\08-UI-UX', 'docs\09-Testing', 'docs\10-Deployment',
        'docs\11-Decision-Records', 'docs\12-Development-Progress', 'docs\13-Data-Dictionary',
        'docs\14-Compliance', 'docs\15-Templates', 'docs\.obsidian',
        'infrastructure\apache', 'infrastructure\mysql', 'infrastructure\redis',
        'infrastructure\websocket', 'infrastructure\deployment',
        'scripts', 'tests', 'graphify-out'
    )
    foreach ($d in $dirs) {
        $full = Join-Path $ProjectRoot $d
        if (-not (Test-Path $full)) {
            New-Item -ItemType Directory -Path $full -Force | Out-Null
            Write-Host "Created: $d"
        }
    }

    if (-not (Get-Command uv -ErrorAction SilentlyContinue)) {
        Write-Host "Installing uv via winget..."
        winget install --id astral-sh.uv -e --accept-package-agreements --accept-source-agreements
    }

    $tools = uv tool list 2>$null | Out-String
    if ($tools -notmatch 'graphifyy') {
        Write-Host "Installing Python 3.12 and graphifyy via uv..."
        uv python install 3.12
        uv tool install --python 3.12 graphifyy
        uv tool update-shell
    } else {
        Write-Host "graphifyy already installed."
    }

    if (-not (Test-Path (Join-Path $ProjectRoot '.agents\rules\graphify.md'))) {
        Write-Host "Installing Graphify Antigravity integration..."
        graphify antigravity install
    } else {
        Write-Host "Graphify Antigravity integration already present."
    }

    $obsidianExe = Join-Path $env:LOCALAPPDATA 'Programs\Obsidian\Obsidian.exe'
    if (-not (Test-Path $obsidianExe)) {
        Write-Host "Installing Obsidian via winget..."
        winget install --id Obsidian.Obsidian -e --accept-package-agreements --accept-source-agreements
    } else {
        Write-Host "Obsidian already installed."
    }

    if (-not (Test-Path (Join-Path $ProjectRoot '.git'))) {
        git init -b main
    } else {
        Write-Host "Git repository already initialized."
    }

    Write-Host "Note: If PowerShell ExecutionPolicy blocks .ps1 scripts, run scripts\verify-environment.cmd instead." -ForegroundColor Yellow
    Write-Host "=== Setup Complete ===" -ForegroundColor Green
}
finally {
    Pop-Location
}
