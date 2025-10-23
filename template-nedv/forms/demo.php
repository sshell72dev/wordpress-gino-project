<?php
/**
 * Демонстрация системы форм
 * 
 * Этот файл показывает различные способы использования системы форм
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Подключаем систему форм
require_once get_template_directory() . '/template-nedv/forms/forms.php';
require_once get_template_directory() . '/template-nedv/forms/inc/forms-integration.php';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Демонстрация системы форм</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/template-nedv/forms/assets/css/forms.css">
</head>
<body>
    <div style="max-width: 1200px; margin: 0 auto; padding: 20px;">
        
        <h1>Демонстрация системы форм</h1>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 30px; margin-top: 30px;">
            
            <!-- Форма консультации -->
            <div style="border: 1px solid #ddd; padding: 20px; border-radius: 10px;">
                <h2>Форма консультации</h2>
                <?php echo nedv_consultation_form(); ?>
            </div>
            
            <!-- Форма обратного звонка -->
            <div style="border: 1px solid #ddd; padding: 20px; border-radius: 10px;">
                <h2>Форма обратного звонка</h2>
                <?php echo nedv_callback_form(); ?>
            </div>
            
            <!-- Форма запроса по недвижимости -->
            <div style="border: 1px solid #ddd; padding: 20px; border-radius: 10px;">
                <h2>Форма запроса по недвижимости</h2>
                <?php echo nedv_property_inquiry_form('12345', '3-комнатная квартира в центре'); ?>
            </div>
            
            <!-- Форма бронирования просмотра -->
            <div style="border: 1px solid #ddd; padding: 20px; border-radius: 10px;">
                <h2>Форма бронирования просмотра</h2>
                <?php echo nedv_viewing_booking_form('67890', 'Пентхаус с видом на город'); ?>
            </div>
            
            <!-- Форма подписки на новости -->
            <div style="border: 1px solid #ddd; padding: 20px; border-radius: 10px;">
                <h2>Форма подписки на новости</h2>
                <?php echo nedv_newsletter_form(); ?>
            </div>
            
            <!-- Кастомная форма -->
            <div style="border: 1px solid #ddd; padding: 20px; border-radius: 10px;">
                <h2>Кастомная форма</h2>
                <?php
                $custom_fields = array(
                    array(
                        'type' => 'text',
                        'name' => 'company',
                        'placeholder' => 'Название компании',
                        'required' => true,
                        'id' => 'custom-company'
                    ),
                    array(
                        'type' => 'text',
                        'name' => 'contact_person',
                        'placeholder' => 'Контактное лицо',
                        'required' => true,
                        'id' => 'custom-person'
                    ),
                    array(
                        'type' => 'tel',
                        'name' => 'phone',
                        'placeholder' => 'Телефон',
                        'required' => true,
                        'class' => 'phone',
                        'id' => 'custom-phone'
                    ),
                    array(
                        'type' => 'email',
                        'name' => 'email',
                        'placeholder' => 'Email',
                        'required' => true,
                        'id' => 'custom-email'
                    ),
                    array(
                        'type' => 'select',
                        'name' => 'budget',
                        'placeholder' => 'Бюджет',
                        'required' => false,
                        'id' => 'custom-budget',
                        'options' => array(
                            '' => 'Выберите бюджет',
                            'under_5m' => 'До 5 млн ₽',
                            '5_10m' => '5-10 млн ₽',
                            '10_20m' => '10-20 млн ₽',
                            '20_50m' => '20-50 млн ₽',
                            'over_50m' => 'Свыше 50 млн ₽'
                        )
                    ),
                    array(
                        'type' => 'textarea',
                        'name' => 'requirements',
                        'placeholder' => 'Особые требования',
                        'required' => false,
                        'id' => 'custom-requirements'
                    ),
                    array(
                        'type' => 'checkbox',
                        'name' => 'consent',
                        'label' => 'Я даю согласие на обработку моих <a href="#">персональных данных</a>',
                        'required' => true,
                        'value' => '1',
                        'id' => 'custom-consent'
                    )
                );
                
                echo nedv_create_form(array(
                    'form_type' => 'corporate_inquiry',
                    'form_id' => 'custom-form',
                    'fields' => $custom_fields,
                    'submit_text' => 'Отправить заявку',
                    'submit_class' => 'btn btn-blue'
                ));
                ?>
            </div>
            
        </div>
        
        <div style="margin-top: 50px; padding: 20px; background: #f8f9fa; border-radius: 10px;">
            <h2>Инструкции по использованию</h2>
            <ol>
                <li><strong>Подключение:</strong> Добавьте <code>require_once get_template_directory() . '/template-nedv/forms/forms.php';</code> в ваш файл</li>
                <li><strong>Готовые формы:</strong> Используйте функции <code>nedv_consultation_form()</code>, <code>nedv_callback_form()</code> и др.</li>
                <li><strong>Кастомные формы:</strong> Используйте <code>nedv_create_form()</code> с массивом полей</li>
                <li><strong>HTML формы:</strong> Добавьте класс <code>needs-validation</code> к форме и <code>phone</code> к полям телефона</li>
                <li><strong>Валидация:</strong> Добавьте атрибут <code>required</code> к обязательным полям</li>
                <li><strong>Согласие:</strong> Обязательно добавьте чекбокс согласия на обработку данных</li>
            </ol>
            
            <h3>Пример HTML формы:</h3>
            <pre><code>&lt;form class="forms needs-validation" data-form-type="contact"&gt;
    &lt;div class="form-group"&gt;
        &lt;input type="text" name="name" placeholder="Ваше имя" required&gt;
    &lt;/div&gt;
    &lt;div class="form-group"&gt;
        &lt;input type="tel" name="phone" class="phone" placeholder="Телефон" required&gt;
    &lt;/div&gt;
    &lt;label class="checks"&gt;
        &lt;input type="checkbox" name="consent" required&gt;
        &lt;span class="checkbox-custom"&gt;&lt;/span&gt;
        &lt;span class="label"&gt;Согласие на обработку данных&lt;/span&gt;
    &lt;/label&gt;
    &lt;button type="submit" class="btn btn-green"&gt;Отправить&lt;/button&gt;
&lt;/form&gt;</code></pre>
        </div>
        
    </div>
    
    <!-- Подключаем jQuery и скрипты -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Имитируем объект nedv_forms для демонстрации
        window.nedv_forms = {
            ajax_url: '<?php echo admin_url('admin-ajax.php'); ?>',
            nonce: '<?php echo wp_create_nonce('nedv_form_nonce'); ?>',
            messages: {
                success: 'Спасибо! Ваша заявка отправлена.',
                error: 'Произошла ошибка. Попробуйте еще раз.',
                validation_error: 'Пожалуйста, заполните все обязательные поля.',
                phone_error: 'Введите корректный номер телефона.',
                email_error: 'Введите корректный email адрес.',
                required_field: 'Это поле обязательно для заполнения.'
            }
        };
    </script>
    <script src="<?php echo get_template_directory_uri(); ?>/template-nedv/forms/assets/js/forms.js"></script>
</body>
</html>
