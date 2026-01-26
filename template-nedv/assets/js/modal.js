document.addEventListener("DOMContentLoaded", function() {
    const closeButtons = document.querySelectorAll('.close-modal');

    function openModal(modalId) {
        const modal = document.querySelector(modalId);
        if (modal) {
            modal.classList.remove('hidden');
            document.body.classList.add('lock');
        }
    }

    function closeModal(modal) {
        if (modal) {
            modal.classList.add('hidden');
            document.body.classList.remove('lock');
        }
    }

    function closeAllModals() {
        document.querySelectorAll('.modal:not(.hidden)').forEach(modal => {
            closeModal(modal);
        });
    }

    // Функция для открытия модалки
    function handleModalOpen(event, button) {
        // preventDefault для кнопок
        if (button.tagName === 'BUTTON' || button.tagName === 'A') {
            event.preventDefault();
        }
        
        // Выполняем логику открытия модалки
        const modalId = button.getAttribute('data-modal');
        const title = button.getAttribute('data-title');
        if (modalId) {
            const modal = document.querySelector(modalId);
            if (modal) {
                closeAllModals(); // Закрываем все открытые модальные окна
                modal.classList.remove('hidden');
                document.body.classList.add('lock'); // Добавляем класс lock к body
                const modalTitle = modal.querySelector('.modal-title');
                if (title && modalTitle) {
                    modalTitle.textContent = title;
                }
                // Останавливаем всплытие ПОСЛЕ успешного открытия модалки
                event.stopPropagation();
                event.stopImmediatePropagation();
            }
        }
    }
    
    // Основной обработчик на capture phase для раннего перехвата
    // Это гарантирует обработку до Swiper
    document.addEventListener('click', function(event) {
        const button = event.target.closest('.btn-modal');
        if (button) {
            handleModalOpen(event, button);
        }
    }, true);
    
    // Дополнительный обработчик на bubble phase для случаев, когда capture phase не сработал
    document.body.addEventListener('click', function(event) {
        const button = event.target.closest('.btn-modal');
        if (button && !event.defaultPrevented) {
            handleModalOpen(event, button);
        }
    });

    // Закрытие модального окна
    closeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal');
            closeModal(modal);
        });
    });

    // Закрытие модального окна при клике вне его
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal') && !event.target.classList.contains('hidden')) {
            closeModal(event.target);
        }
    });
});