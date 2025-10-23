#!/bin/bash
# Скрипт для проверки статуса файлов на сервере

echo "========================================"
echo "Проверка статуса файлов на сервере"
echo "========================================"

# Проверяем подключение
echo "Проверяем подключение к серверу..."
if ! ping -c 1 nedv.sshllss.website > /dev/null 2>&1; then
    echo "❌ ОШИБКА: Не удается подключиться к серверу!"
    exit 1
fi
echo "✅ Подключение к серверу успешно!"

echo ""
echo "Проверяем критические файлы..."

# Проверяем forms.js
echo "📄 Проверяем forms.js..."
if ssh username@nedv.sshllss.website "test -f /path/to/wp-content/themes/nedv/template-nedv/forms/assets/js/forms.js"; then
    echo "✅ forms.js существует на сервере"
    ssh username@nedv.sshllss.website "ls -la /path/to/wp-content/themes/nedv/template-nedv/forms/assets/js/forms.js"
else
    echo "❌ forms.js НЕ НАЙДЕН на сервере!"
fi

# Проверяем forms.php
echo "📄 Проверяем forms.php..."
if ssh username@nedv.sshllss.website "test -f /path/to/wp-content/themes/nedv/template-nedv/forms/forms.php"; then
    echo "✅ forms.php существует на сервере"
    ssh username@nedv.sshllss.website "ls -la /path/to/wp-content/themes/nedv/template-nedv/forms/forms.php"
else
    echo "❌ forms.php НЕ НАЙДЕН на сервере!"
fi

# Проверяем consultation.php
echo "📄 Проверяем consultation.php..."
if ssh username@nedv.sshllss.website "test -f /path/to/wp-content/themes/nedv/template-nedv/blocks/consultation.php"; then
    echo "✅ consultation.php существует на сервере"
    ssh username@nedv.sshllss.website "ls -la /path/to/wp-content/themes/nedv/template-nedv/blocks/consultation.php"
else
    echo "❌ consultation.php НЕ НАЙДЕН на сервере!"
fi

echo ""
echo "========================================"
echo "Проверка завершена!"
echo "========================================"
