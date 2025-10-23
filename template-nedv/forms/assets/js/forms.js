/**
 * Система обработки форм - JavaScript
 * 
 * @package nedv
 */

(function($) {
    'use strict';
    
    // Основной объект для работы с формами
    window.NedvForms = {
        
        // Инициализация
        init: function() {
            this.bindEvents();
            this.initPhoneMask();
            this.initValidation();
        },
        
        // Привязка событий
        bindEvents: function() {
            var self = this;
            
            // Обработка отправки форм
            $(document).on('submit', '.needs-validation', function(e) {
                e.preventDefault();
                self.handleFormSubmit($(this));
            });
            
            // Обработка клика по кнопке отправки
            $(document).on('click', '.btn[type="submit"]', function(e) {
                var form = $(this).closest('form');
                if (form.length) {
                    e.preventDefault();
                    self.handleFormSubmit(form);
                }
            });
            
            // Валидация в реальном времени
            $(document).on('blur', '.needs-validation input, .needs-validation textarea', function() {
                self.validateField($(this));
            });
            
            // Очистка ошибок при вводе
            $(document).on('input', '.needs-validation input, .needs-validation textarea', function() {
                self.clearFieldError($(this));
            });
        },
        
        // Инициализация маски телефона
        initPhoneMask: function() {
            $('.phone').each(function() {
                $(this).on('input', function() {
                    NedvForms.applyPhoneMask(this);
                });
            });
        },
        
        // Применение маски телефона
        applyPhoneMask: function(input) {
            let value = input.value.replace(/\D/g, '');
            let formattedValue = '';

            if (value.length > 0) {
                formattedValue = '+' + value.substring(0, 1);
            }
            if (value.length > 1) {
                formattedValue += ' (' + value.substring(1, 4);
            }
            if (value.length > 4) {
                formattedValue += ') ' + value.substring(4, 7);
            }
            if (value.length > 7) {
                formattedValue += '-' + value.substring(7, 9);
            }
            if (value.length > 9) {
                formattedValue += '-' + value.substring(9, 11);
            }

            input.value = formattedValue;
        },
        
        // Инициализация валидации
        initValidation: function() {
            // Добавляем атрибуты валидации к полям
            $('.needs-validation input[required]').attr('required', 'required');
            $('.needs-validation textarea[required]').attr('required', 'required');
        },
        
        // Обработка отправки формы
        handleFormSubmit: function(form) {
            var self = this;
            
            console.log('Начинаем обработку формы:', form);
            
            // Проверяем валидность формы
            if (!self.validateForm(form)) {
                console.log('Форма не прошла валидацию');
                return false;
            }
            
            console.log('Форма прошла валидацию');
            
            // Блокируем кнопку отправки
            var submitBtn = form.find('button[type="submit"], input[type="submit"]');
            var originalText = submitBtn.text() || submitBtn.val();
            submitBtn.prop('disabled', true).text('Отправка...');
            
            // Подготавливаем данные
            var formData = self.prepareFormData(form);
            console.log('Данные формы:', formData);
            
            // Отправляем AJAX запрос
            $.ajax({
                url: nedv_forms.ajax_url,
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    console.log('Ответ сервера:', response);
                    if (response.success) {
                        self.showSuccess(form, response.data.message);
                        self.resetForm(form);
                    } else {
                        self.showError(form, response.data.message, response.data.errors);
                    }
                },
                error: function(xhr, status, error) {
                    console.log('Ошибка AJAX:', xhr, status, error);
                    self.showError(form, 'Произошла ошибка. Попробуйте еще раз.');
                },
                complete: function() {
                    // Разблокируем кнопку
                    submitBtn.prop('disabled', false).text(originalText);
                }
            });
        },
        
        // Подготовка данных формы
        prepareFormData: function(form) {
            var formData = {
                action: 'nedv_submit_form',
                nonce: nedv_forms.nonce
            };
            
            // Определяем тип формы
            var formType = form.data('form-type') || 'consultation';
            formData.form_type = formType;
            
            // Собираем данные полей
            form.find('input, textarea, select').each(function() {
                var field = $(this);
                var name = field.attr('name');
                var type = field.attr('type');
                
                if (!name) return;
                
                if (type === 'checkbox') {
                    if (field.is(':checked')) {
                        formData[name] = field.val();
                    }
                } else if (type === 'radio') {
                    if (field.is(':checked')) {
                        formData[name] = field.val();
                    }
                } else {
                    formData[name] = field.val();
                }
            });
            
            return formData;
        },
        
        // Валидация формы
        validateForm: function(form) {
            var self = this;
            var isValid = true;
            var firstErrorField = null;
            
            // Очищаем предыдущие ошибки
            form.find('.is-invalid').removeClass('is-invalid');
            form.find('.invalid-feedback').remove();
            
            // Проверяем каждое поле
            form.find('input[required], textarea[required], select[required]').each(function() {
                var field = $(this);
                if (!self.validateField(field)) {
                    isValid = false;
                    if (!firstErrorField) {
                        firstErrorField = field;
                    }
                }
            });
            
            // Проверяем согласие на обработку данных
            var consentField = form.find('input[name="privacy_agreement"], input[name="consent"], input[name="checkbox-test"]');
            if (consentField.length && !consentField.is(':checked')) {
                self.showFieldError(consentField, 'Необходимо согласие на обработку персональных данных');
                isValid = false;
                if (!firstErrorField) {
                    firstErrorField = consentField;
                }
            }
            
            // Фокусируемся на первом поле с ошибкой
            if (firstErrorField) {
                firstErrorField.focus();
            }
            
            return isValid;
        },
        
        // Валидация отдельного поля
        validateField: function(field) {
            var self = this;
            var value = field.val().trim();
            var isValid = true;
            var errorMessage = '';
            
            // Проверка обязательности
            if (field.attr('required') && !value) {
                isValid = false;
                errorMessage = nedv_forms.messages.required_field;
            }
            
            // Специфичная валидация по типу поля
            if (value && isValid) {
                var fieldType = field.attr('type');
                var fieldName = field.attr('name');
                
                if (fieldType === 'email' || fieldName === 'email') {
                    if (!self.isValidEmail(value)) {
                        isValid = false;
                        errorMessage = nedv_forms.messages.email_error;
                    }
                } else if (fieldType === 'tel' || fieldName === 'phone' || field.hasClass('phone')) {
                    if (!self.isValidPhone(value)) {
                        isValid = false;
                        errorMessage = nedv_forms.messages.phone_error;
                    }
                }
            }
            
            if (!isValid) {
                this.showFieldError(field, errorMessage);
            } else {
                this.clearFieldError(field);
            }
            
            return isValid;
        },
        
        // Проверка email
        isValidEmail: function(email) {
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        },
        
        // Проверка телефона
        isValidPhone: function(phone) {
            var phoneDigits = phone.replace(/\D/g, '');
            return phoneDigits.length >= 10;
        },
        
        // Показать ошибку поля
        showFieldError: function(field, message) {
            field.addClass('is-invalid');
            
            // Удаляем предыдущее сообщение об ошибке
            field.siblings('.invalid-feedback').remove();
            
            // Добавляем новое сообщение
            field.after('<div class="invalid-feedback">' + message + '</div>');
        },
        
        // Очистить ошибку поля
        clearFieldError: function(field) {
            field.removeClass('is-invalid');
            field.siblings('.invalid-feedback').remove();
        },
        
        // Показать успешное сообщение
        showSuccess: function(form, message) {
            // Закрываем модальное окно если форма в нем
            var modal = form.closest('.modal');
            if (modal.length) {
                this.closeModal(modal);
            }
            
            // Показываем модальное окно успеха
            this.showSuccessModal(message);
            
            // Показываем уведомление
            this.showNotification(message, 'success');
        },
        
        // Показать ошибку
        showError: function(form, message, errors) {
            // Показываем общую ошибку
            this.showNotification(message, 'error');
            
            // Показываем ошибки полей
            if (errors && typeof errors === 'object') {
                var self = this;
                $.each(errors, function(fieldName, errorMessage) {
                    var field = form.find('[name="' + fieldName + '"]');
                    if (field.length) {
                        self.showFieldError(field, errorMessage);
                    }
                });
            }
        },
        
        // Показать модальное окно успеха
        showSuccessModal: function(message) {
            var modal = $('#sent-modal');
            if (modal.length) {
                modal.find('.modal-title').text('Спасибо!');
                modal.find('p').text(message);
                this.openModal(modal);
            }
        },
        
        // Открыть модальное окно
        openModal: function(modal) {
            modal.removeClass('hidden');
            $('body').addClass('lock');
        },
        
        // Закрыть модальное окно
        closeModal: function(modal) {
            modal.addClass('hidden');
            $('body').removeClass('lock');
        },
        
        // Показать уведомление
        showNotification: function(message, type) {
            var notification = $('<div class="nedv-notification nedv-notification-' + type + '">' + message + '</div>');
            
            $('body').append(notification);
            
            // Анимация появления
            setTimeout(function() {
                notification.addClass('show');
            }, 100);
            
            // Автоматическое скрытие
            setTimeout(function() {
                notification.removeClass('show');
                setTimeout(function() {
                    notification.remove();
                }, 300);
            }, 5000);
        },
        
        // Сброс формы
        resetForm: function(form) {
            form[0].reset();
            form.find('.is-invalid').removeClass('is-invalid');
            form.find('.invalid-feedback').remove();
            form.removeClass('was-validated');
        }
    };
    
    // Инициализация при загрузке DOM
    $(document).ready(function() {
        NedvForms.init();
    });
    
    // Обработка клика по кнопкам закрытия модальных окон
    $(document).on('click', '.close-modal', function() {
        var modal = $(this).closest('.modal');
        NedvForms.closeModal(modal);
    });
    
    // Обработка клика по фону модального окна
    $(document).on('click', '.modal', function(e) {
        if (e.target === this) {
            NedvForms.closeModal($(this));
        }
    });
    
    // Обработка клавиши Escape
    $(document).on('keydown', function(e) {
        if (e.keyCode === 27) { // Escape
            $('.modal:not(.hidden)').each(function() {
                NedvForms.closeModal($(this));
            });
        }
    });
    
    // Инициализация при загрузке DOM
    $(document).ready(function() {
        NedvForms.init();
    });
    
})(jQuery);
