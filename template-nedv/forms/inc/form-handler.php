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
            '1.0.8',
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
        // Логируем начало обработки
        error_log('NedvFormHandler: Начало обработки формы');
        error_log('NedvFormHandler: POST данные: ' . print_r($_POST, true));

        // Проверяем nonce
        if (!wp_verify_nonce($_POST['nonce'], $this->nonce_action)) {
            error_log('NedvFormHandler: Ошибка nonce');
            wp_send_json_error(array(
                'message' => 'Ошибка безопасности. Обновите страницу и попробуйте снова.'
            ));
        }

        error_log('NedvFormHandler: Nonce проверен успешно');

        // Получаем данные формы
        $form_data = $this->sanitize_form_data($_POST);
        error_log('NedvFormHandler: Данные формы после санитизации: ' . print_r($form_data, true));

        // Валидация
        $validation_result = $this->validate_form_data($form_data);
        if (!$validation_result['valid']) {
            error_log('NedvFormHandler: Ошибка валидации: ' . print_r($validation_result, true));
            wp_send_json_error(array(
                'message' => $validation_result['message'],
                'errors' => $validation_result['errors']
            ));
        }

        error_log('NedvFormHandler: Валидация прошла успешно');

        // Обработка формы
        $result = $this->process_form($form_data);
        error_log('NedvFormHandler: Результат обработки: ' . print_r($result, true));

        if ($result['success']) {
            wp_send_json_success(array(
                'message' => $result['message']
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
            error_log('Form submission error: ' . $e->getMessage());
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
        
        error_log('NedvFormHandler: Email получатель: ' . $recipient_email);
        error_log('NedvFormHandler: Admin email: ' . get_option('admin_email'));
        error_log('NedvFormHandler: Theme mod forms_recipient_email: ' . get_theme_mod('forms_recipient_email'));

        $email_data = array(
            'to' => $recipient_email,
            'subject' => $this->get_email_subject($form_type),
            'message' => $this->get_email_message($data, $form_type),
            'headers' => array('Content-Type: text/html; charset=UTF-8')
        );
        
        error_log('NedvFormHandler: Подготовленные email данные: ' . print_r($email_data, true));
        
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
        
        $result = wp_mail(
            $email_data['to'],
            $email_data['subject'],
            $email_data['message'],
            $email_data['headers']
        );
        
        error_log('NedvFormHandler: Результат wp_mail: ' . ($result ? 'true' : 'false'));
        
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
