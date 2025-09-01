@echo off
REM PhpQueue - PHP Queue Management Tool
REM This batch file allows running the queue tool like an executable

setlocal

REM Get the directory where this batch file is located
set "SCRIPT_DIR=%~dp0"

REM Set the path to the PHP script
set "QUEUE_SCRIPT=%SCRIPT_DIR%queue"

REM Check if PHP is available in PATH
php --version >nul 2>&1
if %errorlevel% neq 0 (
    echo Error: PHP is not found in PATH. Please install PHP or add it to your PATH environment variable.
    exit /b 1
)

REM Check if the queue script exists
if not exist "%QUEUE_SCRIPT%" (
    echo Error: Queue script not found at %QUEUE_SCRIPT%
    exit /b 1
)

REM Execute the PHP queue script with all passed arguments
php "%QUEUE_SCRIPT%" %*

REM Exit with the same code as the PHP script
exit /b %errorlevel%