(function () {
    'use strict';

    const root = document.querySelector('.app-root');
    const sidebar = document.getElementById('accordionSidebar');
    const toggle = document.querySelector('[data-admin-sidebar-toggle]');
    const close = document.querySelector('[data-admin-sidebar-close]');
    const backdrop = document.querySelector('[data-admin-sidebar-backdrop]');
    const main = document.getElementById('content-wrapper');
    if (!root || !sidebar || !toggle || !close || !backdrop || !main) return;

    // Keep this breakpoint aligned with the drawer styles in admin-flow.css.
    const compactScreen = window.matchMedia('(max-width: 1199.98px)');
    let isOpen = false;

    function setOpen(open, restoreFocus = true) {
        isOpen = compactScreen.matches && open;
        root.classList.toggle('admin-navigation-open', isOpen);
        document.body.classList.toggle('admin-navigation-locked', isOpen);
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
        sidebar.inert = compactScreen.matches && !isOpen;
        main.inert = isOpen;

        if (isOpen) {
            sidebar.setAttribute('role', 'dialog');
            sidebar.setAttribute('aria-modal', 'true');
            close.focus({ preventScroll: true });
        } else {
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
            if (restoreFocus && compactScreen.matches) toggle.focus({ preventScroll: true });
        }
    }

    toggle.addEventListener('click', () => setOpen(!isOpen));
    close.addEventListener('click', () => setOpen(false));
    backdrop.addEventListener('click', () => setOpen(false));
    sidebar.addEventListener('click', (event) => {
        if (event.target.closest('a[href]') && isOpen) setOpen(false);
    });

    document.addEventListener('keydown', (event) => {
        if (!isOpen) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            setOpen(false);
        } else if (event.key === 'Tab') {
            const controls = Array.from(sidebar.querySelectorAll('a[href], button, [tabindex="0"]'))
                .filter((element) => !element.disabled && element.getClientRects().length);
            const first = controls[0];
            const last = controls[controls.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    compactScreen.addEventListener('change', () => {
        const focusWasInSidebar = sidebar.contains(document.activeElement);
        const focusWasOnToggle = document.activeElement === toggle;
        setOpen(false, focusWasInSidebar);
        if (!compactScreen.matches && (focusWasOnToggle || document.activeElement === close)) {
            sidebar.querySelector('a[href]').focus({ preventScroll: true });
        }
    });
    window.addEventListener('pageshow', () => setOpen(false, false));
    setOpen(false, false);
})();
