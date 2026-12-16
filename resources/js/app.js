for (const menu of document.querySelectorAll('[data-site-menu]')) {
    menu.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            menu.open = false;
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (!menu.contains(event.target)) {
            menu.open = false;
        }
    });
}

document.querySelector('[data-form-feedback]')?.focus();

const contactForm = document.querySelector('[data-contact-form]');
if (contactForm) {
    contactForm.addEventListener('submit', () => {
        const button = contactForm.querySelector('button[type="submit"]');
        button.disabled = true;
        button.querySelector('[data-submit-label]').textContent = 'Gönderiliyor…';
    });
    window.addEventListener('pageshow', () => {
        const label = contactForm.querySelector('[data-submit-label]');
        if (label.textContent === 'Gönderiliyor…') {
            label.textContent = 'Mesajı gönder';
            label.closest('button').disabled = false;
        }
    });
}
