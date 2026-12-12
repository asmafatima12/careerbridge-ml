@echo off
cd /d %~dp0
echo Starting CareerBridge ML API on http://127.0.0.1:3000 ...
node src\server.js
pause
