export function initializeCongressFollowups(Popover) {
    let active = null;
    let backdrop = null;

    const close = (restoreFocus = false) => {
        if (!active) return;
        const { trigger, popover } = active;
        popover.hide();
        trigger.setAttribute('aria-expanded', 'false');
        backdrop?.remove();
        backdrop = null;
        active = null;
        if (restoreFocus) trigger.focus();
    };

    document.querySelectorAll('[data-congress-followup]').forEach((trigger) => {
        const content = document.getElementById(trigger.dataset.congressFollowup)?.firstElementChild;
        if (!content) return;

        const popover = new Popover(trigger, {
            container: 'body',
            placement: 'auto',
            trigger: 'manual',
            animation: false,
            html: true,
            title: 'Seguimiento del congreso',
            // Move the existing Blade content so forms, CSRF tokens and files are preserved.
            content: () => content,
            customClass: 'congress-followup-popover',
            template: '<div class="popover" role="dialog" aria-label="Seguimiento del congreso"><div class="popover-arrow"></div><h3 class="popover-header"></h3><div class="popover-body"></div></div>',
        });

        trigger.addEventListener('click', () => {
            if (active?.trigger === trigger) {
                close();
                return;
            }
            close();
            backdrop = document.createElement('div');
            backdrop.className = 'congress-followup-backdrop';
            backdrop.setAttribute('aria-hidden', 'true');
            document.body.append(backdrop);
            popover.show();
            trigger.setAttribute('aria-expanded', 'true');
            active = { trigger, popover };
        });
    });

    document.addEventListener('click', (event) => {
        if (!active) return;
        const panel = document.getElementById(active.trigger.getAttribute('aria-describedby'));
        if (!active.trigger.contains(event.target) && !panel?.contains(event.target)) close(event.target === backdrop);
    });

    document.addEventListener('show.bs.modal', () => close());

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && active) {
            event.preventDefault();
            close(true);
        }
        // Popovers live at the end of body. Keep keyboard navigation next to the trigger.
        if (event.key === 'Tab' && active) {
            const panel = document.getElementById(active.trigger.getAttribute('aria-describedby'));
            const controls = [...(panel?.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled])') ?? [])];
            if (!event.shiftKey && event.target === active.trigger && controls.length) {
                event.preventDefault();
                controls[0].focus();
            } else if (panel?.contains(event.target) && ((event.shiftKey && event.target === controls[0]) || (!event.shiftKey && event.target === controls.at(-1)))) {
                event.preventDefault();
                close(true);
            }
        }
    });
}
