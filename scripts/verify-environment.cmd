@echo off
setlocal enabledelayedexpansion
pushd "%~dp0\.."

echo === Finex Phase 0 Environment Verification (CMD) ===
for /f "delims=" %%i in ('git --version 2^>nul') do echo [VERIFIED] Git: %%i
for /f "delims=" %%i in ('php -r "echo PHP_VERSION;" 2^>nul') do echo [VERIFIED] PHP: %%i
for /f "delims=" %%i in ('composer --version 2^>nul') do (echo [VERIFIED] Composer: %%i & goto :done_comp)
:done_comp
for /f "delims=" %%i in ('node -v 2^>nul') do echo [VERIFIED] Node.js: %%i
for /f "delims=" %%i in ('call npm.cmd -v 2^>nul') do echo [VERIFIED] npm: %%i
for /f "delims=" %%i in ('python --version 2^>nul') do echo [VERIFIED] Python: %%i
for /f "delims=" %%i in ('uv --version 2^>nul') do echo [VERIFIED] uv: %%i
for /f "delims=" %%i in ('uv tool list 2^>nul ^| findstr /i "graphifyy"') do echo [VERIFIED] Graphify: %%i
for /f "delims=" %%i in ('mysql --version 2^>nul') do echo [VERIFIED] MySQL/MariaDB: %%i

if exist "%LOCALAPPDATA%\Programs\Obsidian\Obsidian.exe" (
    echo [VERIFIED] Obsidian: %LOCALAPPDATA%\Programs\Obsidian\Obsidian.exe
) else (
    echo [MISSING] Obsidian.exe not found
)

echo.
echo === Workspace and Integration Checks ===
for %%F in (
    "AGENTS.md"
    ".gitignore"
    "README.md"
    "docs\.obsidian\core-plugins.json"
    "docs\00-Project-Overview\Home.md"
    ".agents\rules\graphify.md"
    ".agents\workflows\graphify.md"
    "graphify-out\graph.json"
) do (
    if exist "%%~F" (echo [OK]      %%~F) else (echo [MISSING] %%~F)
)

popd
endlocal
