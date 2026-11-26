import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import '../css/app.css';

import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

function initSidebar() {
    const sidebar = document.querySelector('[data-lr-sidebar]');
    const backdrop = document.querySelector('[data-lr-backdrop]');
    const toggle = document.querySelector('[data-lr-sidebar-toggle]');
    const closeButtons = document.querySelectorAll('[data-lr-sidebar-close]');

    if (!sidebar || !toggle) {
        return;
    }

    const open = () => {
        sidebar.classList.add('is-open');
        backdrop?.classList.add('is-visible');
        document.body.classList.add('lr-nav-open');
        toggle.setAttribute('aria-expanded', 'true');
    };

    const close = () => {
        sidebar.classList.remove('is-open');
        backdrop?.classList.remove('is-visible');
        document.body.classList.remove('lr-nav-open');
        toggle.setAttribute('aria-expanded', 'false');
    };

    toggle.addEventListener('click', () => {
        if (sidebar.classList.contains('is-open')) {
            close();
        } else {
            open();
        }
    });

    backdrop?.addEventListener('click', close);
    closeButtons.forEach((button) => button.addEventListener('click', close));

    window.addEventListener('resize', () => {
        if (window.innerWidth > 991.98) {
            close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });
}

function initPasswordToggles() {
    document.querySelectorAll('[data-lr-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = document.getElementById(button.dataset.lrPasswordToggle);

            if (!target) {
                return;
            }

            const isPassword = target.getAttribute('type') === 'password';
            target.setAttribute('type', isPassword ? 'text' : 'password');
            button.setAttribute('aria-label', isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
            button.innerHTML = isPassword
                ? '<i class="bi bi-eye-slash"></i>'
                : '<i class="bi bi-eye"></i>';
        });
    });
}

function initAutoDismissAlerts() {
    document.querySelectorAll('[data-lr-auto-dismiss]').forEach((alert) => {
        window.setTimeout(() => {
            alert.style.transition = 'opacity .25s ease, transform .25s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-6px)';

            window.setTimeout(() => alert.remove(), 260);
        }, 6000);
    });
}

function initTooltips() {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
        new bootstrap.Tooltip(element);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initPasswordToggles();
    initAutoDismissAlerts();
    initTooltips();
});

document.addEventListener('livewire:navigated', () => {
    initPasswordToggles();
    initTooltips();
});
