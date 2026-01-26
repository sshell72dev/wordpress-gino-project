<?php
/**
 * Блок объектов застройщика
 * Использует модульную структуру
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Подключаем модуль фильтров застройщика
require_once get_template_directory() . '/template-nedv/filters/developer-filter/developer-filter.php';

// Подключаем шаблон объектов
get_template_part('template-nedv/filters/developer-filter/template-objects');
