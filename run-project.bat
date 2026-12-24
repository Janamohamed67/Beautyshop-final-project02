@echo off
cd /d "%~dp0"
echo Start MySQL first and import database\schema.sql before opening the site.
echo Starting PHP development server at http://localhost:8000/
php -S localhost:8000
pause
