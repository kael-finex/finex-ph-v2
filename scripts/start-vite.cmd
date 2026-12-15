@echo off
pushd "%~dp0\.."
call npm.cmd run dev
popd
