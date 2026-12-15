@echo off
pushd "%~dp0\.."
php artisan reverb:start --host=127.0.0.1 --port=8080
popd
