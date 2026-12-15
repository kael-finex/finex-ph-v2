@echo off
pushd "%~dp0\.."
php artisan test
popd
