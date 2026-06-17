@echo off
echo ===================================================
echo   GitHub Repository Initializer - Smart Saver
echo ===================================================
echo.

:: Check if git is installed
where git >nul 2>nul
if %errorlevel% neq 0 (
    echo [ERROR] Git is not installed or not in your system PATH.
    echo Please download and install Git from: https://git-scm.com/
    pause
    exit /b
)

:: Initialize local git repo
echo [*] Initializing Git repository...
git init
if %errorlevel% neq 0 (
    echo [ERROR] Failed to initialize Git repository.
    pause
    exit /b
)

:: Add files
echo [*] Adding files to commit...
git add .

:: Commit
echo [*] Creating initial commit...
git commit -m "Initial commit of Smart Expense Tracker: A Family Savings Management System"

:: Pre-configured URL
set repo_url=https://github.com/ravitejakolluru/Smart-Budget-Plan.git
echo [*] Pre-configured URL detected: %repo_url%

:: Add remote
echo [*] Linking to GitHub repository...
git remote remove origin >nul 2>nul
git remote add origin %repo_url%

:: Rename branch to main
git branch -M main

:: Push
echo [*] Pushing files to GitHub (this might require signing in)...
git push -u origin main

echo.
if %errorlevel% eq 0 (
    echo [SUCCESS] Project successfully pushed to GitHub!
) else (
    echo [ERROR] Failed to push code to GitHub. Please verify your internet connection and credentials.
)
echo.
pause
