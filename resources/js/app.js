import { initTicketQr } from './ticket-qr';
import { initScanner } from './scanner';
import { initTransfer } from './transfer';
import { initCreateEvent } from './create-event';

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.dataset.passwordToggle);
    const label = button.getAttribute('aria-label').replace(/^Show /, '');
    button.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.textContent = visible ? 'Hide' : 'Show';
        button.setAttribute('aria-pressed', String(visible));
        button.setAttribute('aria-label', (visible ? 'Hide ' : 'Show ') + label);
    });
});

const createEvent = document.querySelector('[data-create-event]');

if (createEvent) {
    initCreateEvent(createEvent);
}

const transfer = document.querySelector('[data-transfer]');

if (transfer) {
    initTransfer(transfer);
}

const transferWatch = document.querySelector('[data-transfer-watch]');

if (transferWatch) {
    const timer = setInterval(async () => {
        try {
            const response = await fetch(transferWatch.dataset.transferWatch, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            if (response.ok && (await response.json()).status !== 'pending') {
                clearInterval(timer);
                window.location.reload();
            }
        } catch {
            // Try again on the next interval.
        }
    }, 3000);
}

const scanner = document.querySelector('[data-scanner]');

if (scanner) {
    initScanner(scanner);
}

const ticketQr = document.querySelector('[data-ticket-qr]');

if (ticketQr) {
    initTicketQr(ticketQr);
}

const menuToggle = document.querySelector('[data-menu-toggle]');
const claimForm = document.querySelector('[data-claim-form]');

if (claimForm) {
    const claimButton = claimForm.querySelector('button[type="submit"]');

    claimForm.addEventListener('submit', (event) => {
        if (claimButton.disabled) {
            event.preventDefault();
            return;
        }

        claimButton.disabled = true;
        claimButton.setAttribute('aria-busy', 'true');
        claimButton.textContent = 'Claiming…';
    });

    window.addEventListener('pageshow', () => {
        claimButton.disabled = false;
        claimButton.removeAttribute('aria-busy');
        claimButton.textContent = 'Claim Tickets';
    });
}

if (menuToggle) {
    const menu = document.getElementById(menuToggle.getAttribute('aria-controls'));

    function setMenuOpen(open) {
        menuToggle.setAttribute('aria-expanded', String(open));
        menuToggle.setAttribute('aria-label', open ? 'Close menu' : 'Menu');
        menuToggle.querySelector('[data-menu-icon-open]').classList.toggle('hidden', open);
        menuToggle.querySelector('[data-menu-icon-close]').classList.toggle('hidden', !open);
        menu.classList.toggle('hidden', !open);
        menu.classList.toggle('flex', open);
    }

    menuToggle.addEventListener('click', () => {
        setMenuOpen(menuToggle.getAttribute('aria-expanded') === 'false');
    });

    menu.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            setMenuOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
            setMenuOpen(false);
            menuToggle.focus();
        }
    });
}
