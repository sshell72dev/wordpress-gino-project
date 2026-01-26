<?php
/**
 * Блок фильтров для объектов застройщика
 * Теперь использует модульную структуру
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Подключаем модуль фильтров застройщика
require_once get_template_directory() . '/template-nedv/filters/developer-filter/developer-filter.php';

// Подключаем шаблон фильтров
get_template_part('template-nedv/filters/developer-filter/template-filters');