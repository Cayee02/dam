import '../css/app.css';

import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

/* --------------------------------------------------------------------------
   Sonido de alerta / notificación (Web Audio API, sin archivos externos)
   -------------------------------------------------------------------------- */

let lrAudioCtx = null;

function lrGetAudioContext() {
    const Ctx = window.AudioContext || window.webkitAudioContext;

    if (!Ctx) {
        return null;
    }

    if (!lrAudioCtx) {
        lrAudioCtx = new Ctx();
    }

    if (lrAudioCtx.state === 'suspended') {
        lrAudioCtx.resume().catch(() => {
            // El navegador bloquea audio hasta una interacción del usuario.
        });
    }

    return lrAudioCtx;
}

// Desbloquear audio tras la primera interacción (política de autoplay).
document.addEventListener('pointerdown', () => {
    lrGetAudioContext();
}, { once: true });

window.lrPlayAlertSound = function lrPlayAlertSound() {
    try {
        const ctx = lrGetAudioContext();

        if (!ctx) {
            return;
        }

        const now = ctx.currentTime;
        const tones = [880, 1175]; // dos tonos tipo notificación

        tones.forEach((frequency, index) => {
            const oscillator = ctx.createOscillator();
            const gain = ctx.createGain();
            const start = now + index * 0.18;

            oscillator.type = 'sine';
            oscillator.frequency.value = frequency;

            gain.gain.setValueAtTime(0.0001, start);
            gain.gain.exponentialRampToValueAtTime(0.25, start + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.16);

            oscillator.connect(gain).connect(ctx.destination);
            oscillator.start(start);
            oscillator.stop(start + 0.18);
        });
    } catch (error) {
        // Sin audio disponible: la alerta visual sigue funcionando.
    }
};

let attentionSoundBound = false;

function initAttentionSound() {
    if (attentionSoundBound || typeof Livewire === 'undefined') {
        return;
    }

    Livewire.on('attention-new', () => {
        window.lrPlayAlertSound();
    });

    attentionSoundBound = true;
}

initAttentionSound();
document.addEventListener('livewire:init', initAttentionSound);
document.addEventListener('DOMContentLoaded', initAttentionSound);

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

const TOAST_ICONS = {
    success: 'bi-check-circle-fill',
    danger: 'bi-x-circle-fill',
    warning: 'bi-exclamation-triangle-fill',
    info: 'bi-info-circle-fill',
};

window.lrToast = function lrToast(message, type = 'success') {
    const stack = document.getElementById('lr-toast-stack');

    if (!stack || stack.dataset.enabled !== '1' || !message) {
        return;
    }

    const resolvedType = TOAST_ICONS[type] ? type : 'success';
    const dedupeKey = `${resolvedType}|${message}`;
    const now = Date.now();

    if (window.__lrLastToastKey === dedupeKey && now - (window.__lrLastToastAt || 0) < 5000) {
        return;
    }

    window.__lrLastToastKey = dedupeKey;
    window.__lrLastToastAt = now;
    const toast = document.createElement('div');
    toast.className = `lr-toast lr-toast--${resolvedType}`;
    toast.setAttribute('role', 'status');

    const icon = document.createElement('i');
    icon.className = `bi ${TOAST_ICONS[resolvedType]}`;

    const text = document.createElement('span');
    text.textContent = message;

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'lr-toast__close';
    close.setAttribute('aria-label', 'Cerrar notificación');
    close.innerHTML = '<i class="bi bi-x-lg"></i>';

    const remove = () => {
        if (!toast.isConnected) {
            return;
        }
        toast.classList.add('is-leaving');
        window.setTimeout(() => toast.remove(), 220);
    };

    close.addEventListener('click', remove);

    toast.append(icon, text, close);
    stack.appendChild(toast);

    const duration = Number.parseInt(stack.dataset.duration || '4000', 10);
    window.setTimeout(remove, Number.isFinite(duration) ? duration : 4000);
};

let toastListenerBound = false;

function bindToastListener() {
    if (toastListenerBound || typeof Livewire === 'undefined') {
        return;
    }

    Livewire.on('toast', (payload) => {
        window.lrToast(payload?.message, payload?.type || 'success');
    });

    toastListenerBound = true;
}

function initToastEvents() {
    bindToastListener();
    document.addEventListener('livewire:init', bindToastListener);
    document.addEventListener('livewire:navigated', bindToastListener);

    // Confirmación inmediata en el POS: la respuesta del servidor llega después.
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-quick-add]');

        if (button) {
            window.lrToast(button.dataset.quickAdd, 'success');
        }
    });
}

function initTooltips() {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
        new bootstrap.Tooltip(element);
    });
}

window.lrConfirm = function lrConfirm(message, title) {
    return new Promise((resolve) => {
        document.querySelectorAll('.lr-confirm-overlay').forEach((node) => node.remove());

        const overlay = document.createElement('div');
        overlay.className = 'lr-confirm-overlay';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');

        const card = document.createElement('div');
        card.className = 'lr-confirm-card';

        const icon = document.createElement('div');
        icon.className = 'lr-confirm-icon';
        icon.innerHTML = '<i class="bi bi-question-circle"></i>';

        const heading = document.createElement('h3');
        heading.textContent = title || document.body.dataset.confirmTitle || 'Confirmar';

        const text = document.createElement('p');
        text.textContent = message || '';

        const actions = document.createElement('div');
        actions.className = 'lr-confirm-actions';

        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'btn btn-soft btn-lg';
        cancel.textContent = document.body.dataset.confirmCancel || 'Cancelar';

        const confirm = document.createElement('button');
        confirm.type = 'button';
        confirm.className = 'btn btn-primary btn-lg';
        confirm.textContent = document.body.dataset.confirmOk || 'Confirmar';

        actions.append(cancel, confirm);
        card.append(icon, heading, text, actions);
        overlay.appendChild(card);
        document.body.appendChild(overlay);

        const finish = (value) => {
            document.removeEventListener('keydown', onKey);
            overlay.remove();
            resolve(value);
        };

        const onKey = (event) => {
            if (event.key === 'Escape') {
                finish(false);
            }
        };

        cancel.addEventListener('click', () => finish(false));
        confirm.addEventListener('click', () => finish(true));
        overlay.addEventListener('click', (event) => {
            if (event.target === overlay) {
                finish(false);
            }
        });
        document.addEventListener('keydown', onKey);
        confirm.focus();
    });
};

function initConfirmDirective() {
    document.addEventListener('livewire:init', () => {
        if (typeof Livewire === 'undefined') {
            return;
        }

        Livewire.directive('confirm', ({ el, directive, cleanup }) => {
            const message = directive.expression;

            const onClick = async (event) => {
                if (el.dataset.lrConfirmAllowed === '1') {
                    delete el.dataset.lrConfirmAllowed;
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();

                const confirmed = await window.lrConfirm(message);

                if (confirmed) {
                    el.dataset.lrConfirmAllowed = '1';
                    el.click();
                }
            };

            el.addEventListener('click', onClick, { capture: true });
            cleanup(() => el.removeEventListener('click', onClick, { capture: true }));
        });
    });
}

function initConnectionIndicator() {
    const elements = document.querySelectorAll('[data-lr-connection]');

    const update = () => {
        const online = navigator.onLine;

        elements.forEach((element) => {
            element.classList.toggle('lr-badge--active', online);
            element.classList.toggle('lr-badge--inactive', !online);
            const label = online ? element.dataset.onlineLabel : element.dataset.offlineLabel;
            element.innerHTML = `<i class="bi ${online ? 'bi-wifi' : 'bi-wifi-off'}"></i> ${label || ''}`;
        });
    };

    window.addEventListener('online', update);
    window.addEventListener('offline', update);
    update();
}

const OFFLINE_DB = 'leo-restaurant-offline';
const OFFLINE_STORE = 'drafts';

function lrOpenDb() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(OFFLINE_DB, 1);

        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains(OFFLINE_STORE)) {
                db.createObjectStore(OFFLINE_STORE, { keyPath: 'id' });
            }
        };

        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

window.lrListDrafts = async function lrListDrafts() {
    try {
        const db = await lrOpenDb();
        return await new Promise((resolve) => {
            const request = db.transaction(OFFLINE_STORE, 'readonly').objectStore(OFFLINE_STORE).getAll();
            request.onsuccess = () => resolve(request.result || []);
            request.onerror = () => resolve([]);
        });
    } catch (error) {
        return [];
    }
};

window.lrSaveDraft = async function lrSaveDraft(draft) {
    if (!draft || !draft.id) {
        return;
    }

    try {
        const db = await lrOpenDb();
        await new Promise((resolve, reject) => {
            const transaction = db.transaction(OFFLINE_STORE, 'readwrite');
            transaction.objectStore(OFFLINE_STORE).put(draft);
            transaction.oncomplete = resolve;
            transaction.onerror = () => reject(transaction.error);
        });
    } catch (error) {
        // El borrador no pudo guardarse; la interfaz lo indicará al usuario.
    }
};

window.lrClearDrafts = async function lrClearDrafts() {
    try {
        const db = await lrOpenDb();
        await new Promise((resolve) => {
            const transaction = db.transaction(OFFLINE_STORE, 'readwrite');
            transaction.objectStore(OFFLINE_STORE).clear();
            transaction.oncomplete = resolve;
        });
    } catch (error) {
        // Nada que limpiar.
    }
};

async function refreshDraftBadges() {
    const drafts = await window.lrListDrafts();

    document.querySelectorAll('[data-lr-draft-count]').forEach((element) => {
        element.textContent = String(drafts.length);
    });
}

function initDraftEvents() {
    document.addEventListener('livewire:init', () => {
        if (typeof Livewire === 'undefined') {
            return;
        }

        Livewire.on('lr-save-draft', async (payload) => {
            await window.lrSaveDraft(payload?.draft);
            await refreshDraftBadges();
        });

        Livewire.on('lr-clear-drafts', async () => {
            await window.lrClearDrafts();
            await refreshDraftBadges();
        });
    });

    refreshDraftBadges();
}

function initRequestProgress() {
    document.addEventListener('livewire:init', () => {
        if (typeof Livewire === 'undefined' || typeof Livewire.interceptRequest !== 'function') {
            return;
        }

        Livewire.interceptRequest(({ onSend, onFinish }) => {
            onSend(() => document.body.classList.add('lr-requesting'));
            onFinish(() => document.body.classList.remove('lr-requesting'));
        });
    });
}

function initPreloader() {
    const preloader = document.querySelector('[data-lr-preloader]');

    if (!preloader) {
        return;
    }

    const key = 'leo-preloader-seen';

    try {
        if (sessionStorage.getItem(key) === '1') {
            preloader.remove();
            return;
        }
    } catch (error) {
        // Sin sessionStorage: se muestra igual, pero se ocultará solo.
    }

    let hidden = false;

    const hide = () => {
        if (hidden) {
            return;
        }
        hidden = true;
        preloader.classList.add('is-hidden');
        window.setTimeout(() => preloader.remove(), 260);

        try {
            sessionStorage.setItem(key, '1');
        } catch (error) {
            // Nada que persistir.
        }
    };

    const duration = Number.parseInt(preloader.dataset.duration || '1100', 10);

    window.setTimeout(hide, Number.isFinite(duration) ? duration : 1100);
    preloader.addEventListener('click', hide);
}

function initServiceWorker() {
    if (!('serviceWorker' in navigator)) {
        return;
    }

    const script = document.body.classList.contains('lr-portal') ? '/sw-portal.js' : '/sw.js';

    window.addEventListener('load', () => {
        navigator.serviceWorker.register(script).catch(() => {
            // La PWA es opcional; la aplicación sigue funcionando sin service worker.
        });
    });
}

function initPortalInstallPrompt() {
    if (! document.body.classList.contains('lr-portal') || window.lrInstallPromptBound) {
        return;
    }

    const button = document.querySelector('[data-lr-install]');

    if (! button) {
        return;
    }

    window.lrInstallPromptBound = true;
    let deferred = null;

    window.addEventListener('beforeinstallprompt', (event) => {
        // No instalamos automáticamente: el cliente decide cuándo hacerlo.
        event.preventDefault();
        deferred = event;
        button.hidden = false;
    });

    window.addEventListener('appinstalled', () => {
        deferred = null;
        button.hidden = true;
    });

    button.addEventListener('click', async () => {
        if (! deferred) {
            return;
        }

        deferred.prompt();
        await deferred.userChoice;
        deferred = null;
        button.hidden = true;
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initPasswordToggles();
    initToastEvents();
    initConfirmDirective();
    initTooltips();
    initConnectionIndicator();
    initDraftEvents();
    initRequestProgress();
    initPreloader();
    initServiceWorker();
    initPortalInstallPrompt();
});

document.addEventListener('livewire:navigated', () => {
    initPasswordToggles();
    initTooltips();
    initConnectionIndicator();
    initPreloader();
    refreshDraftBadges();
    initPortalInstallPrompt();
});
