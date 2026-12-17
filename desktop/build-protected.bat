@echo off
setlocal enabledelayedexpansion

echo ============================================================
echo  God's Way Stock Manager — Protected Build
echo  Builds installer + portable, then wraps with password gate
echo ============================================================
echo.

:: ── Locate NSIS ─────────────────────────────────────────────
set NSIS_PATH=C:\Program Files (x86)\NSIS\makensis.exe
if not exist "%NSIS_PATH%" (
    set NSIS_PATH=C:\Program Files\NSIS\makensis.exe
)
if not exist "%NSIS_PATH%" (
    echo [ERROR] NSIS not found. Install from https://nsis.sourceforge.io
    pause
    exit /b 1
)
echo [OK] NSIS found: %NSIS_PATH%

:: ── Step 0: Pre-build checks ─────────────────────────────────
echo.
echo [Step 0] Running pre-build checks...
node pre-build-check.js
if %ERRORLEVEL% neq 0 (
    echo [ERROR] Pre-build checks failed. Fix issues before building.
    pause
    exit /b 1
)

:: ── Step 1: Build core NSIS installer ────────────────────────
echo.
echo [Step 1] Building core NSIS installer...
if not exist "dist\internal" mkdir "dist\internal"

:: Temporarily change output dir for the core build
call npx electron-builder --win nsis --config.nsis.oneClick=false --config.directories.output=dist/internal
if %ERRORLEVEL% neq 0 (
    echo [ERROR] Core installer build failed.
    pause
    exit /b 1
)

:: Rename the output to setup-core.exe
for %%f in (dist\internal\*.exe) do (
    if /i not "%%~nxf"=="setup-core.exe" (
        rename "%%f" "setup-core.exe"
    )
)

if not exist "dist\internal\setup-core.exe" (
    echo [ERROR] setup-core.exe not found after build.
    pause
    exit /b 1
)
echo [OK] Core installer: dist\internal\setup-core.exe

:: ── Step 2: Build portable ───────────────────────────────────
echo.
echo [Step 2] Building portable executable...
call npx electron-builder --win portable
if %ERRORLEVEL% neq 0 (
    echo [ERROR] Portable build failed.
    pause
    exit /b 1
)
echo [OK] Portable build complete.

:: ── Step 3: Wrap with password launcher ──────────────────────
echo.
echo [Step 3] Building password-protected installer wrapper...
"%NSIS_PATH%" launcher.nsi
if %ERRORLEVEL% neq 0 (
    echo [ERROR] NSIS launcher build failed.
    pause
    exit /b 1
)
echo [OK] Password-protected installer: dist\Gods Way Stock Manager Setup 0.1.0.exe

:: ── Step 4: Cleanup internal files ───────────────────────────
echo.
echo [Step 4] Cleaning up internal build files...
if exist "dist\internal" rmdir /s /q "dist\internal"
echo [OK] Cleanup complete.

:: ── Done ─────────────────────────────────────────────────────
echo.
echo ============================================================
echo  BUILD COMPLETE
echo.
echo  Password-protected installer:
echo    dist\Gods Way Stock Manager Setup 0.1.0.exe
echo.
echo  Portable (no password):
echo    dist\God's Way Stock Manager-0.1.0-portable.exe
echo.
echo  REMINDER: The portable has NO password protection.
echo  Only share the Setup file with clients.
echo ============================================================
echo.
pause
