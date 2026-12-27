document.addEventListener('DOMContentLoaded', function () {

    // Şifre göster / gizle
    document.querySelectorAll('input[type="password"]').forEach(function (input) {

        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = 'Göster';
        button.className = 'password-toggle';

        button.style.marginTop = '8px';
        button.style.padding = '8px 14px';
        button.style.cursor = 'pointer';

        input.insertAdjacentElement('afterend', button);

        button.addEventListener('click', function () {

            if (input.type === 'password') {
                input.type = 'text';
                button.textContent = 'Gizle';
            } else {
                input.type = 'password';
                button.textContent = 'Göster';
            }

        });

    });

    // Form gönderilirken butonu kilitle
document.querySelectorAll('form').forEach(function (form) {

    // Chatbot formunu genel kilitleme işleminden hariç tut.
    if (form.id === 'chatbot-form') {
        return;
    }

    form.addEventListener('submit', function () {

        if (!form.checkValidity()) {
            return;
        }

        const button = form.querySelector(
            'button[type="submit"]'
        );

        if (button) {
            button.disabled = true;
            button.textContent = 'Gönderiliyor...';
        }

    });

});

});
// Açık / Koyu Tema
document.addEventListener('DOMContentLoaded', function () {

    const themeButton = document.createElement('button');

    themeButton.type = 'button';
    themeButton.className = 'theme-toggle';
    themeButton.setAttribute('aria-label', 'Temayı değiştir');

    const themeArea =
    document.querySelector('.nav-inner') ||
    document.querySelector('.navbar');

themeArea?.appendChild(themeButton);

    // Önceki tema tercihini yükle
    let savedTheme = localStorage.getItem('mezunnet-theme');

    if (savedTheme === 'dark') {
        document.body.classList.add('dark-mode');
    }

    function updateThemeButton() {
        if (document.body.classList.contains('dark-mode')) {
            themeButton.textContent = '☀️ Açık Tema';
        } else {
            themeButton.textContent = '🌙 Koyu Tema';
        }
    }

    updateThemeButton();

    themeButton.addEventListener('click', function () {

        document.body.classList.toggle('dark-mode');

        const currentTheme = document.body.classList.contains('dark-mode')
            ? 'dark'
            : 'light';

        localStorage.setItem('mezunnet-theme', currentTheme);

        updateThemeButton();
    });

});