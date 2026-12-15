@echo off
pushd "%~dp0\.."
php artisan schedule:work
popd
