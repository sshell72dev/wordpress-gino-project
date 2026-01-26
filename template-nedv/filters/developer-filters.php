<?php
/**
 * Основной файл фильтров застройщика
 * Подключает все необходимые компоненты
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Подключаем функции фильтров
require_once get_template_directory() . '/template-nedv/filters/developer-filters/functions.php';

// Подключаем шаблон фильтров
require_once get_template_directory() . '/template-nedv/filters/developer-filters/template.php';
