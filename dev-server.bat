@echo off
setlocal
REM Stoots website - Local dev server (Windows)
REM Usage: dev-server.bat [port] [--no-dev-mode] [--no-coming-soon] [--no-maintenance] [--lan]
REM   port              default: 8000
REM   --no-dev-mode     don't force DEV_MODE on for this run: see the site exactly as production serves it
REM   --no-coming-soon  force COMING_SOON_MODE off for this run (with --no-dev-mode: see the launched site)
REM   --no-maintenance  force MAINTENANCE_MODE off for this run
REM   --lan             listen on all interfaces so phones/tablets on your network can open it (prints the
REM                     addresses to open); default is 127.0.0.1 only
REM
REM DEV_MODE is forced ON for every run of this script, regardless of config.php - pass --no-dev-mode to test
REM production behaviour instead. In dev mode the real site always shows; add ?preview=soon or
REM ?preview=maintenance to any address to see a holding page.
REM
REM Serves public\ as the document root (same as production) with a tiny router, since PHP's built-in
REM server doesn't apply .htaccess.

set "DIR=%~dp0"
set "PUBLIC=%DIR%public"
set "PORT=8000"
set "NO_DEV_MODE=0"
set "NO_SOON=0"
set "NO_MAINT=0"
set "HOST=127.0.0.1"

REM First run: copy the example settings to config.php (gitignored) so there is a local one to edit.
if not exist "%DIR%config.php" (
    copy "%DIR%config.example.php" "%DIR%config.php" >nul
    echo Created config.php from config.example.php.
)

:parse_args
if "%~1"=="" goto args_done
if "%~1"=="--no-dev-mode" (
    set "NO_DEV_MODE=1"
    shift
    goto parse_args
)
if "%~1"=="--no-coming-soon" (
    set "NO_SOON=1"
    shift
    goto parse_args
)
if "%~1"=="--no-maintenance" (
    set "NO_MAINT=1"
    shift
    goto parse_args
)
if "%~1"=="--lan" (
    set "HOST=0.0.0.0"
    shift
    goto parse_args
)
echo %~1| findstr /r "^[0-9][0-9]*$" >nul
if errorlevel 1 (
    echo Unknown option: %~1
    echo Usage: dev-server.bat [port] [--no-dev-mode] [--no-coming-soon] [--no-maintenance] [--lan]
    exit /b 1
)
set "PORT=%~1"
shift
goto parse_args
:args_done

set "ROUTER=%PUBLIC%\.dev-router.php"
(
echo ^<?php
echo // Written by dev-server.sh/.bat on every run (gitignored^). Settings defined here win over config.php's.
echo if (getenv('DEV_NO_DEV_MODE'^) !== '1'^) { define('DEV_MODE', true^); define('SITE_ENV', 'local'^); }
echo if (getenv('DEV_NO_COMING_SOON'^) === '1'^) { define('COMING_SOON_MODE', false^); }
echo if (getenv('DEV_NO_MAINTENANCE'^) === '1'^) { define('MAINTENANCE_MODE', false^); }
echo.
echo $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH^);
echo if ($path !== '/' ^&^& is_file(__DIR__ . $path^)^) {
echo     if (substr($path, -12^) === '.webmanifest'^) { header('Content-Type: application/manifest+json'^); readfile(__DIR__ . $path^); return true; }
echo     return false;
echo }
echo require __DIR__ . '/index.php';
) > "%ROUTER%"

echo Stoots website running at http://127.0.0.1:%PORT%
if "%HOST%"=="0.0.0.0" (
    echo On your local network ^(--lan^), open one of these on the other device:
    for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4"') do (
        for /f "tokens=* delims= " %%b in ("%%a") do echo     http://%%b:%PORT%
    )
    echo   ^(usually the 192.168.x.x one; allow PHP through the firewall if asked^)
)
if "%NO_DEV_MODE%"=="1" (
    set "DEV_NO_DEV_MODE=1"
    echo DEV_MODE NOT forced on for this run.
) else (
    echo DEV_MODE forced on for this run - pass --no-dev-mode to disable.
)
if "%NO_SOON%"=="1" (
    set "DEV_NO_COMING_SOON=1"
    echo COMING_SOON_MODE forced off for this run.
)
if "%NO_MAINT%"=="1" (
    set "DEV_NO_MAINTENANCE=1"
    echo MAINTENANCE_MODE forced off for this run.
)

rem The site targets PHP 7.4+: %PHP_BIN% if set, else php on PATH.
set "PHP=%PHP_BIN%"
if not defined PHP set "PHP=php"
for /f "delims=" %%v in ('call "%PHP%" -r "echo PHP_VERSION;"') do set "PHPVER=%%v"
"%PHP%" -r "exit(PHP_VERSION_ID >= 70400 ? 0 : 1);"
if errorlevel 1 echo WARNING: running on PHP %PHPVER%, but the site needs PHP 7.4 or newer. Set PHP_BIN. 1>&2
echo Using PHP %PHPVER% (%PHP%)
"%PHP%" -S %HOST%:%PORT% -t "%PUBLIC%" "%ROUTER%"
