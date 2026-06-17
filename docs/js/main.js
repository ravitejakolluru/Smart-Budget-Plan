document.addEventListener('DOMContentLoaded', function() {
    initTheme();
    initSavingsSlider();
    initPasswordStrength();
    highlightActiveNav();
});

function initTheme() {
    const toggle = document.querySelector('[data-theme-toggle]');
    if (!toggle) return;

    const savedTheme = localStorage.getItem('site-theme') || 'light';
    document.documentElement.dataset.theme = savedTheme;

    toggle.addEventListener('click', () => {
        const theme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = theme;
        localStorage.setItem('site-theme', theme);
    });
}

function initSavingsSlider() {
    const slider = document.getElementById('savingSlider');
    const sliderVal = document.getElementById('sliderVal');
    const save1Y = document.getElementById('save1Y');
    const save5Y = document.getElementById('save5Y');
    const save10Y = document.getElementById('save10Y');
    if (!slider || !sliderVal) return;

    const update = () => {
        const value = Number(slider.value);
        sliderVal.textContent = '$' + value;
        if (save1Y) save1Y.textContent = '$' + (value * 365).toLocaleString();
        if (save5Y) save5Y.textContent = '$' + (value * 365 * 5).toLocaleString();
        if (save10Y) save10Y.textContent = '$' + (value * 365 * 10).toLocaleString();
    };

    slider.addEventListener('input', update);
    update();
}

function initPasswordStrength() {
    const password = document.getElementById('password');
    const indicator = document.getElementById('strength-indicator');
    const text = document.getElementById('strength-text');
    if (!password || !indicator || !text) return;

    password.addEventListener('input', () => {
        const value = password.value;
        let score = 0;
        if (value.length >= 6) score += 20;
        if (value.length >= 10) score += 20;
        if (/[A-Z]/.test(value)) score += 20;
        if (/[0-9]/.test(value)) score += 20;
        if (/[^A-Za-z0-9]/.test(value)) score += 20;
        indicator.style.width = score + '%';
        indicator.className = 'progress-bar ' + (score > 80 ? 'bg-success' : score > 40 ? 'bg-warning' : 'bg-danger');
        text.textContent = score > 80 ? 'Strong password' : score > 40 ? 'Moderate password' : 'Weak password';
    });
}

function highlightActiveNav() {
    const links = document.querySelectorAll('.navbar-nav .nav-link');
    const current = window.location.pathname.split('/').pop();
    links.forEach(link => {
        if (link.getAttribute('href') === current) {
            link.classList.add('active');
        }
    });
}
