@echo off
chcp 65001 >nul
REM ============================================
REM  光·遇造型码解析 · 身高排行榜  启动脚本
REM  本地运行，图片不经过服务器
REM ============================================
cd /d "%~dp0web"

set PHP=%~dp0php\php.exe

if not exist "%PHP%" (
    echo [错误] 未找到便携 PHP：%PHP%
    echo 请将 PHP 8.x (NTS x64) 解压到 %~dp0php
    pause
    exit /b 1
)

echo ============================================
echo   光·遇造型码解析 · 身高排行榜
echo   地址: http://127.0.0.1:8080
echo   按 Ctrl+C 停止服务器
echo ============================================
"%PHP%" -S 127.0.0.1:8080 -t .
pause