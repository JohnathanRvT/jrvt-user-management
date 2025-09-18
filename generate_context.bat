@echo off
setlocal EnableDelayedExpansion

:: Configuration
set "OUTPUT_FILE=ai_context.txt"
set "EXCLUDE_DIRS=.git"
set "EXCLUDE_EXTENSIONS=.exe .dll .png .jpg .jpeg .gif .bmp .zip .rar .7z .pdf .psd"

:: Initialize output file
echo Creating AI context file... This may take a while...
echo ====================================================== > "%OUTPUT_FILE%"
echo AI CONTEXT FILE - GENERATED ON %DATE% %TIME% >> "%OUTPUT_FILE%"
echo Root Directory: %CD% >> "%OUTPUT_FILE%"
echo ====================================================== >> "%OUTPUT_FILE%"
echo. >> "%OUTPUT_FILE%"

:: Loop through all files recursively
for /r %%f in (*) do (
    set "filepath=%%f"
    set "skip=0"

    :: Check for excluded directories
    for %%d in (%EXCLUDE_DIRS%) do (
        echo !filepath! | findstr /i "\\%%d\\" >nul
        if !errorlevel! == 0 (
            set "skip=1"
        )
    )

    :: Check for excluded extensions
    for %%e in (%EXCLUDE_EXTENSIONS%) do (
        if /i "%%~xf"=="%%e" (
            set "skip=1"
        )
    )

    :: Check if file is hidden
    for %%A in ("%%f") do (
        set "attr=%%~aA"
        if "!attr:~0,1!"=="h" (
            set "skip=1"
        )
    )

    if !skip! == 0 (
        set "relPath=%%~f"
        set "relPath=!relPath:%CD%=.!"

        echo Processing: !relPath!

        (
        echo ======================================================
        echo FILE: !relPath!
        echo ======================================================
        ) >> "%OUTPUT_FILE%"

        :: Try to type the file; fallback if binary
        >> "%OUTPUT_FILE%" type "%%f" 2>nul
        if errorlevel 1 (
            echo [BINARY FILE - CONTENT NOT EXTRACTED] >> "%OUTPUT_FILE%"
        )

        echo. >> "%OUTPUT_FILE%"
        echo. >> "%OUTPUT_FILE%"
    )
)

:: Footer
echo. >> "%OUTPUT_FILE%"
echo ====================================================== >> "%OUTPUT_FILE%"
echo END OF CONTEXT FILE >> "%OUTPUT_FILE%"
echo ====================================================== >> "%OUTPUT_FILE%"

echo.
echo Context file created successfully: %OUTPUT_FILE%
pause
endlocal
