// Получаем все элементы
const propertySlider = document.getElementById('property-slider');
const rateSlider = document.getElementById('rate-slider');
const initialSlider = document.getElementById('initial-slider');
const termSlider = document.getElementById('term-slider');

const propertyValue = document.getElementById('property-value');
const rateValue = document.getElementById('rate-value');
const initialValue = document.getElementById('initial-value');
const initialPercent = document.getElementById('initial-percent');
const termValue = document.getElementById('term-value');

const propertyTrack = document.getElementById('property-track');
const rateTrack = document.getElementById('rate-track');
const initialTrack = document.getElementById('initial-track');
const termTrack = document.getElementById('term-track');

const monthlyPayment = document.getElementById('monthly-payment');
const requiredIncome = document.getElementById('required-income');

// Функция для форматирования чисел
function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}

// Функция для обновления визуального трека ползунка
function updateSliderTrack(rangeInput, track) {
    const percentage = ((rangeInput.value - rangeInput.min) / (rangeInput.max - rangeInput.min)) * 100;
    track.style.width = percentage + '%';
}

// Функция для расчета ипотеки
function calculateMortgage() {
    const propertyPrice = parseInt(propertySlider.value);
    const rate = parseFloat(rateSlider.value);
    const initialPercentValue = parseInt(initialSlider.value);
    const termYears = parseInt(termSlider.value);

    // Расчет суммы кредита
    const initialAmount = propertyPrice * (initialPercentValue / 100);
    const loanAmount = propertyPrice - initialAmount;

    // Расчет ежемесячного платежа
    const monthlyRate = rate / 100 / 12;
    const termMonths = termYears * 12;
    
    let monthlyPaymentAmount;
    if (monthlyRate === 0) {
        monthlyPaymentAmount = loanAmount / termMonths;
    } else {
        monthlyPaymentAmount = loanAmount * (monthlyRate * Math.pow(1 + monthlyRate, termMonths)) / (Math.pow(1 + monthlyRate, termMonths) - 1);
    }

    // Расчет необходимого дохода (обычно платеж не должен превышать 40% дохода)
    const requiredIncomeAmount = monthlyPaymentAmount / 0.4;

    // Обновляем значения в интерфейсе (только числа, символы остаются в отдельных span)
    if (propertyValue) propertyValue.textContent = formatNumber(propertyPrice);
    if (rateValue) rateValue.textContent = rate.toString().replace('.', ',');
    if (initialValue) initialValue.textContent = formatNumber(Math.round(initialAmount));
    if (initialPercent) initialPercent.textContent = initialPercentValue;
    if (termValue) termValue.textContent = termYears;
    if (monthlyPayment) monthlyPayment.textContent = formatNumber(Math.round(monthlyPaymentAmount));
    if (requiredIncome) requiredIncome.textContent = formatNumber(Math.round(requiredIncomeAmount));

    // Заполняем скрытые поля форм, если они есть на странице
    try {
        const setAll = (name, value) => {
            document.querySelectorAll('input[name="' + name + '"]').forEach(function (el) {
                el.value = value;
            });
        };
        setAll('mortgage_property_price', propertyPrice);
        setAll('mortgage_rate', rate);
        setAll('mortgage_initial_percent', initialPercentValue);
        setAll('mortgage_initial_amount', Math.round(initialAmount));
        setAll('mortgage_term_years', termYears);
        setAll('mortgage_monthly_payment', Math.round(monthlyPaymentAmount));
        setAll('mortgage_required_income', Math.round(requiredIncomeAmount));
    } catch (e) {
        // no-op
    }
}

// Обработчики событий для всех слайдеров
if (propertySlider) {
    propertySlider.addEventListener('input', function() {
        updateSliderTrack(this, propertyTrack);
        calculateMortgage();
    });
}

if (rateSlider) {
    rateSlider.addEventListener('input', function() {
        updateSliderTrack(this, rateTrack);
        calculateMortgage();
    });
}

if (initialSlider) {
    initialSlider.addEventListener('input', function() {
        updateSliderTrack(this, initialTrack);
        calculateMortgage();
    });
}

if (termSlider) {
    termSlider.addEventListener('input', function() {
        updateSliderTrack(this, termTrack);
        calculateMortgage();
    });
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    if (propertySlider && propertyTrack) updateSliderTrack(propertySlider, propertyTrack);
    if (rateSlider && rateTrack) updateSliderTrack(rateSlider, rateTrack);
    if (initialSlider && initialTrack) updateSliderTrack(initialSlider, initialTrack);
    if (termSlider && termTrack) updateSliderTrack(termSlider, termTrack);
    calculateMortgage();
});