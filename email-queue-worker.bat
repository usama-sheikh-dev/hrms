@echo off
setlocal

REM Same pattern as registration_sys\email-queue-worker.bat
REM Run as a Windows service / always-on Task Scheduler job (or leave a console open).
REM Edit APP_DIR and PHP_EXE for your server.

set APP_DIR=C:\nvqf-sites\hrms
set PHP_EXE=C:\php\php.exe
set LOG_DIR=%APP_DIR%\storage\logs\workers
set LOG_FILE=%LOG_DIR%\mail-worker.log

if not exist "%LOG_DIR%" mkdir "%LOG_DIR%"

cd /d "%APP_DIR%"

echo [%date% %time%] Mail queue worker starting >> "%LOG_FILE%"

:restart
"%PHP_EXE%" artisan queue:work database --queue=mail,default --sleep=3 --tries=3 --timeout=120 --memory=256 >> "%LOG_FILE%" 2>&1

echo [%date% %time%] Mail worker exited with code %ERRORLEVEL%. Restarting in 10 seconds... >> "%LOG_FILE%"
timeout /t 10 /nobreak >nul
goto restart
