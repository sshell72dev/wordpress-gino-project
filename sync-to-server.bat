@echo off
echo ========================================
echo Синхронизация файлов с сервером
echo ========================================

REM Проверяем подключение к серверу
echo Проверяем подключение к серверу...
ping -n 1 nedv.sshllss.website >nul 2>&1
if %errorlevel% neq 0 (
    echo ОШИБКА: Не удается подключиться к серверу!
    pause
    exit /b 1
)

echo Подключение к серверу успешно!

REM Синхронизируем критические файлы
echo.
echo Синхронизируем критические файлы...

REM Синхронизируем forms.js
echo - Синхронизируем forms.js...
pscp -P 22 template-nedv/forms/assets/js/forms.js username@nedv.sshllss.website:/path/to/wp-content/themes/nedv/template-nedv/forms/assets/js/forms.js

REM Синхронизируем forms.php
echo - Синхронизируем forms.php...
pscp -P 22 template-nedv/forms/forms.php username@nedv.sshllss.website:/path/to/wp-content/themes/nedv/template-nedv/forms/forms.php

REM Синхронизируем form-handler.php
echo - Синхронизируем form-handler.php...
pscp -P 22 template-nedv/forms/inc/form-handler.php username@nedv.sshllss.website:/path/to/wp-content/themes/nedv/template-nedv/forms/inc/form-handler.php

REM Синхронизируем consultation.php
echo - Синхронизируем consultation.php...
pscp -P 22 template-nedv/blocks/consultation.php username@nedv.sshllss.website:/path/to/wp-content/themes/nedv/template-nedv/blocks/consultation.php

echo.
echo ========================================
echo Синхронизация завершена!
echo ========================================
pause
