@echo off
REM PhpQueue - Universal Queue Launcher for Windows
REM Automatically detects and launches the appropriate queue executable

setlocal EnableDelayedExpansion

REM Get the directory where this batch file is located
set "SCRIPT_DIR=%~dp0"

REM Set the path to the PHP launcher script
set "PHP_LAUNCHER=%SCRIPT_DIR%phpqueue"

REM Check if PHP is available in PATH
php --version >nul 2>&1
if !errorlevel! neq 0 (
    echo Error: PHP is not found in PATH.
    echo Please install PHP or add it to your PATH environment variable.
    echo.
    echo You can download PHP from: https://www.php.net/downloads
    pause
    exit /b 1
)

REM Check if the PHP launcher script exists
if not exist "!PHP_LAUNCHER!" (
    echo Error: PHP launcher script not found at !PHP_LAUNCHER!
    pause
    exit /b 1
)

REM Execute the PHP launcher script with all passed arguments
php "!PHP_LAUNCHER!" %*

REM Store the exit code
set "EXIT_CODE=!errorlevel!"

REM If running interactively (double-clicked), pause to show output
echo %cmdcmdline% | find /i "%~0" >nul
if not errorlevel 1 (
    if !EXIT_CODE! neq 0 (
        echo.
        echo Command failed with exit code !EXIT_CODE!
    )
    echo.
    echo Press any key to exit...
    pause >nul
)

REM Exit with the same code as the PHP script
exit /b !EXIT_CODE!