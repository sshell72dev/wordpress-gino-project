<?php
/**
 * Система обработки форм
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

class NedvFormHandler
{

    private $nonce_action = 'nedv_form_nonce';
    private $nonce_field = 'nedv_form_nonce';

    public function __construct()
    {
        add_action('wp_ajax_nedv_submit_form', array($this, 'handle_form_submission'));
        add_action('wp_ajax_nopriv_nedv_submit_form', array($this, 'handle_form_submission'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    /**
     * Подключение скриптов и стилей
     */
    public function enqueue_scripts()
    {
        wp_enqueue_script(
            'nedv-forms',
            get_template_directory_uri() . '/template-nedv/forms/assets/js/forms.js',
            array('jquery'),
            '1.1.8',
            true
        );

        wp_localize_script('nedv-forms', 'nedv_forms', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce($this->nonce_action),
            'messages' => array(
                'success' => 'Спасибо! Ваша заявка отправлена.',
                'error' => 'Произошла ошибка. Попробуйте еще раз.',
                'validation_error' => 'Пожалуйста, заполните все обязательные поля.',
                'phone_error' => 'Введите корректный номер телефона.',
                'email_error' => 'Введите корректный email адрес.',
                'required_field' => 'Это поле обязательно для заполнения.'
            )
        ));
    }

    /**
     * Обработка отправки формы
     */
    public function handle_form_submission()
    {
        // Проверяем nonce
        if (!wp_verify_nonce($_POST['nonce'], $this->nonce_action)) {
            wp_send_json_error(array(
                'message' => 'Ошибка безопасности. Обновите страницу и попробуйте снова.'
            ));
        }

        // Получаем данные формы
        $form_data = $this->sanitize_form_data($_POST);

        // Валидация
        $validation_result = $this->validate_form_data($form_data);
        if (!$validation_result['valid']) {
            wp_send_json_error(array(
                'message' => $validation_result['message'],
                'errors' => $validation_result['errors']
            ));
        }


        // Обработка формы
        $result = $this->process_form($form_data);

        if ($result['success']) {
            wp_send_json_success(array(
                'message' => $result['message'],
                'recipient_email' => get_theme_mod('forms_recipient_email', get_option('admin_email')),
                'admin_email' => get_option('admin_email')
            ));
        } else {
            wp_send_json_error(array(
                'message' => $result['message']
            ));
        }
    }

    /**
     * Санитизация данных формы
     */
    private function sanitize_form_data($data)
    {
        $sanitized = array();

        foreach ($data as $key => $value) {
            if ($key === 'nonce')
                continue;

            if (is_array($value)) {
                $sanitized[$key] = array_map('sanitize_text_field', $value);
            } else {
                $sanitized[$key] = sanitize_text_field($value);
            }
        }

        return $sanitized;
    }

    /**
     * Валидация данных формы
     */
    private function validate_form_data($data)
    {
        $errors = array();

        // Проверка обязательных полей
        $required_fields = array('phone');

        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                $errors[$field] = 'Это поле обязательно для заполнения.';
            }
        }

        // Валидация телефона
        if (!empty($data['phone'])) {
            $phone = preg_replace('/[^\d+]/', '', $data['phone']);
            if (strlen($phone) < 10) {
                $errors['phone'] = 'Введите корректный номер телефона.';
            }
        }

        // Валидация email (если есть)
        if (!empty($data['email'])) {
            if (!is_email($data['email'])) {
                $errors['email'] = 'Введите корректный email адрес.';
            }
        }

        // Проверка согласия на обработку данных
        if (empty($data['privacy_agreement'])) {
            $errors['consent'] = 'Необходимо согласие на обработку персональных данных.';
        }

        if (!empty($errors)) {
            return array(
                'valid' => false,
                'message' => 'Пожалуйста, исправьте ошибки в форме.',
                'errors' => $errors
            );
        }

        return array('valid' => true);
    }

    /**
     * Обработка формы
     */
    private function process_form($data)
    {
        try {
            // Определяем тип формы
            $form_type = isset($data['form_type']) ? $data['form_type'] : 'consultation';

            // Подготавливаем данные для отправки
            $email_data = $this->prepare_email_data($data, $form_type);

            // Отправляем email
            $email_sent = $this->send_email($email_data);

            // Сохраняем в базу данных (опционально)
            $this->save_to_database($data, $form_type);

            if ($email_sent) {
                return array(
                    'success' => true,
                    'message' => 'Спасибо! Ваша заявка отправлена. Мы свяжемся с вами в ближайшее время.'
                );
            } else {
                return array(
                    'success' => false,
                    'message' => 'Произошла ошибка при отправке. Попробуйте еще раз.'
                );
            }

        } catch (Exception $e) {
            return array(
                'success' => false,
                'message' => 'Произошла ошибка. Попробуйте еще раз.'
            );
        }
    }

    /**
     * Подготовка данных для email
     */
    private function prepare_email_data($data, $form_type)
    {
        // Получаем email получателя из настроек темы или используем admin_email по умолчанию
        $recipient_email = get_theme_mod('forms_recipient_email', get_option('admin_email'));


        $email_data = array(
            'to' => $recipient_email,
            'subject' => $this->get_email_subject($form_type),
            'message' => $this->get_email_message($data, $form_type),
            'headers' => array(
                'Content-Type: text/html; charset=UTF-8',
                'From: WordPress <wordpress@nedv.sshllss.website>',
                'Reply-To: noreply@nedv.sshllss.website'
            )
        );

        return $email_data;
    }

    /**
     * Получение темы письма
     */
    private function get_email_subject($form_type)
    {
        $subjects = array(
            'consultation' => 'Новая заявка на консультацию',
            'callback' => 'Заказ обратного звонка',
            'property_inquiry' => 'Запрос по недвижимости',
            'contact' => 'Сообщение с сайта'
        );

        return isset($subjects[$form_type]) ? $subjects[$form_type] : 'Новая заявка с сайта';
    }

    /**
     * Получение текста письма
     */
    private function get_email_message($data, $form_type)
    {
        $message = '<html><body>';
        $message .= '<h2>Новая заявка с сайта</h2>';
        $message .= '<p><strong>Тип формы:</strong> ' . ucfirst($form_type) . '</p>';
        $message .= '<p><strong>Дата:</strong> ' . current_time('d.m.Y H:i') . '</p>';

        foreach ($data as $key => $value) {
            if ($key === 'form_type' || $key === 'privacy_agreement')
                continue;

            $field_name = $this->get_field_label($key);
            $message .= '<p><strong>' . $field_name . ':</strong> ' . esc_html($value) . '</p>';
        }

        $message .= '<p><strong>IP адрес:</strong> ' . $_SERVER['REMOTE_ADDR'] . '</p>';
        $message .= '<p><strong>User Agent:</strong> ' . $_SERVER['HTTP_USER_AGENT'] . '</p>';

        $message .= '</body></html>';

        error_log('NedvFormHandler: Содержимое письма: ' . $message);

        return $message;
    }

    /**
     * Получение названия поля
     */
    private function get_field_label($field)
    {
        $labels = array(
            'name' => 'Имя',
            'phone' => 'Телефон',
            'email' => 'Email',
            'message' => 'Сообщение',
            'property_id' => 'ID недвижимости',
            'property_title' => 'Название недвижимости'
        );

        return isset($labels[$field]) ? $labels[$field] : ucfirst($field);
    }

    /**
     * Отправка email
     */
    private function send_email($email_data)
    {
        error_log('NedvFormHandler: Отправка email');
        error_log('NedvFormHandler: Email данные: ' . print_r($email_data, true));

        // Проверяем настройки WordPress
        error_log('NedvFormHandler: WordPress настройки:');
        error_log('NedvFormHandler: - admin_email: ' . get_option('admin_email'));
        error_log('NedvFormHandler: - mail_from: ' . get_option('mail_from'));
        error_log('NedvFormHandler: - mail_from_name: ' . get_option('mail_from_name'));
        error_log('NedvFormHandler: - smtp_host: ' . get_option('smtp_host'));
        error_log('NedvFormHandler: - smtp_port: ' . get_option('smtp_port'));
        error_log('NedvFormHandler: - smtp_ssl: ' . get_option('smtp_ssl'));
        error_log('NedvFormHandler: - smtp_auth: ' . get_option('smtp_auth'));
        error_log('NedvFormHandler: - smtp_user: ' . get_option('smtp_user'));
        error_log('NedvFormHandler: - smtp_pass: ' . (get_option('smtp_pass') ? 'УСТАНОВЛЕН' : 'НЕ УСТАНОВЛЕН'));

        // Проверяем функцию wp_mail
        error_log('NedvFormHandler: Функция wp_mail доступна: ' . (function_exists('wp_mail') ? 'ДА' : 'НЕТ'));

        // Проверяем глобальную переменную $phpmailer
        global $phpmailer;
        error_log('NedvFormHandler: $phpmailer объект: ' . (isset($phpmailer) ? 'ДОСТУПЕН' : 'НЕ ДОСТУПЕН'));
        if (isset($phpmailer)) {
            error_log('NedvFormHandler: $phpmailer->Host: ' . (isset($phpmailer->Host) ? $phpmailer->Host : 'НЕ УСТАНОВЛЕН'));
            error_log('NedvFormHandler: $phpmailer->Port: ' . (isset($phpmailer->Port) ? $phpmailer->Port : 'НЕ УСТАНОВЛЕН'));
            error_log('NedvFormHandler: $phpmailer->SMTPAuth: ' . (isset($phpmailer->SMTPAuth) ? ($phpmailer->SMTPAuth ? 'ДА' : 'НЕТ') : 'НЕ УСТАНОВЛЕН'));
        }

        // Тестовая отправка простого email
        // $test_result = wp_mail(
        //     $email_data['to'],
        //     'Тест отправки email',
        //     'Это тестовое письмо для проверки работы wp_mail',
        //     array('Content-Type: text/plain; charset=UTF-8')
        // );

        error_log('NedvFormHandler: Результат тестовой отправки: ' . ($test_result ? 'true' : 'false'));

        // Попробуем использовать встроенную PHP функцию mail()
        error_log('NedvFormHandler: Пробуем встроенную PHP функцию mail()');
        $php_mail_result = mail(
            $email_data['to'],
            'Тест PHP mail()',
            'Это тестовое письмо через PHP mail()',
            'From: wordpress@nedv.sshllss.website'
        );
        error_log('NedvFormHandler: Результат PHP mail(): ' . ($php_mail_result ? 'true' : 'false'));

        // Основная отправка с HTML содержимым
        error_log('NedvFormHandler: Отправляем основное письмо...');
        error_log('NedvFormHandler: Тема письма: ' . $email_data['subject']);
        error_log('NedvFormHandler: Текст сообщения: ' . $email_data['message']);
        error_log('NedvFormHandler: Размер сообщения: ' . strlen($email_data['message']) . ' символов');

        // Попробуем отправить в простом текстовом формате
        $simple_message = strip_tags($email_data['message']);
        $simple_message = html_entity_decode($simple_message);

        error_log('NedvFormHandler: Простое текстовое сообщение: ' . $simple_message);

        // Отправляем основное письмо
        $result = wp_mail(
            $email_data['to'],
            $email_data['subject'],
            $simple_message,
            array('Content-Type: text/plain; charset=UTF-8')
        );

        // Также отправляем копию на admin email для тестирования
        $admin_email = get_option('admin_email');
        if ($admin_email && $admin_email !== $email_data['to']) {
            error_log('NedvFormHandler: Отправляем копию на admin email: ' . $admin_email);
            $admin_result = wp_mail(
                $admin_email,
                '[КОПИЯ] ' . $email_data['subject'],
                $simple_message,
                array('Content-Type: text/plain; charset=UTF-8')
            );
            error_log('NedvFormHandler: Результат отправки на admin email: ' . ($admin_result ? 'true' : 'false'));
        }

        // Попробуем отправить на внешний email для тестирования
        $test_external_email = 'sshell72@gmail.com'; // Замените на ваш Gmail
        error_log('NedvFormHandler: Отправляем тест на внешний email: ' . $test_external_email);
        $external_result = wp_mail(
            $test_external_email,
            '[ТЕСТ] ' . $email_data['subject'],
            $simple_message,
            array('Content-Type: text/plain; charset=UTF-8')
        );
        error_log('NedvFormHandler: Результат отправки на внешний email: ' . ($external_result ? 'true' : 'false'));

        // Если основное письмо не отправилось, попробуем с еще более простым содержимым
        if (!$result) {
            error_log('NedvFormHandler: Основное письмо не отправилось, пробуем упрощенную версию');

            $ultra_simple_message = "Новая заявка с сайта\n\n";
            $ultra_simple_message .= "Тип формы: " . ucfirst($form_type) . "\n";
            $ultra_simple_message .= "Дата: " . current_time('d.m.Y H:i') . "\n";
            $ultra_simple_message .= "Телефон: " . $data['phone'] . "\n";
            $ultra_simple_message .= "IP: " . $_SERVER['REMOTE_ADDR'] . "\n";

            error_log('NedvFormHandler: Ультра-простое сообщение: ' . $ultra_simple_message);

            $result = wp_mail(
                $email_data['to'],
                'Новая заявка с сайта',
                $ultra_simple_message,
                array('Content-Type: text/plain; charset=UTF-8')
            );

            error_log('NedvFormHandler: Результат ультра-простой отправки: ' . ($result ? 'true' : 'false'));
        }

        error_log('NedvFormHandler: Результат основной отправки: ' . ($result ? 'true' : 'false'));

        // Проверяем ошибки wp_mail
        if (!$result) {
            global $phpmailer;
            if (isset($phpmailer) && $phpmailer->ErrorInfo) {
                error_log('NedvFormHandler: Ошибка wp_mail: ' . $phpmailer->ErrorInfo);
            }
        }

        return $result;
    }

    /**
     * Сохранение в базу данных
     */
    private function save_to_database($data, $form_type)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'nedv_form_submissions';

        // Создаем таблицу если не существует
        $this->create_submissions_table();

        $wpdb->insert(
            $table_name,
            array(
                'form_type' => $form_type,
                'form_data' => json_encode($data),
                'ip_address' => $_SERVER['REMOTE_ADDR'],
                'user_agent' => $_SERVER['HTTP_USER_AGENT'],
                'created_at' => current_time('mysql')
            ),
            array('%s', '%s', '%s', '%s', '%s')
        );
    }

    /**
     * Создание таблицы для сохранения заявок
     */
    private function create_submissions_table()
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'nedv_form_submissions';

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            form_type varchar(50) NOT NULL,
            form_data longtext NOT NULL,
            ip_address varchar(45) NOT NULL,
            user_agent text NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
}
