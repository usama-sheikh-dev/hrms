@echo off
setlocal

REM Laravel scheduler tick — same ops model as registration_sys (docs: cron * * * * * php artisan schedule:run).
REM Register in Windows Task Scheduler to run every 1 minute.
REM Laravel then fires due tasks (e.g. hrms:notify-period-expiry daily at HRMS_PERIOD_EXPIRY_SCHEDULE_TIME).
REM Edit APP_DIR and PHP_EXE for your server.

set APP_DIR=C:\nvqf-sites\hrms
set PHP_EXE=C:\php\php.exe
set LOG_DIR=%APP_DIR%\storage\logs\workers
set LOG_FILE=%LOG_DIR%\scheduler.log

if not exist "%LOG_DIR%" mkdir "%LOG_DIR%"

cd /d "%APP_DIR%"

echo [%date% %time%] schedule:run >> "%LOG_FILE%"
"%PHP_EXE%" artisan schedule:run >> "%LOG_FILE%" 2>&1
