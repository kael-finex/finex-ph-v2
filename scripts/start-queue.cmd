@echo off
pushd "%~dp0\.."
php artisan queue:work redis --queue=high,notifications,default --tries=3 --backoff=30 --timeout=90
popd
