@echo off
pushd "%~dp0\.."
echo === Starting Finex Local Development Services ===
echo Web URL: https://finex.test (via envkit Apache)
start "Finex Vite" cmd /k "%~dp0start-vite.cmd"
start "Finex Queue" cmd /k "%~dp0start-queue.cmd"
start "Finex Reverb" cmd /k "%~dp0start-reverb.cmd"
start "Finex Scheduler" cmd /k "%~dp0start-scheduler.cmd"
popd
