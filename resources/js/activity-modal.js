export function initializeActivityModals(Modal) {
    document.querySelectorAll('[data-activity-modal]').forEach((element) => {
        const form = element.querySelector('form');
        const submit = form.querySelector('[data-activity-submit]');
        let submitting = false;

        element.addEventListener('shown.bs.modal', () => {
            (form.querySelector('.is-invalid') ?? form.querySelector('select, input:not([type="hidden"]), textarea'))?.focus();
        });

        element.addEventListener('hide.bs.modal', (event) => {
            if (submitting) event.preventDefault();
        });

        element.addEventListener('hidden.bs.modal', () => {
            form.reset();
            form.querySelectorAll('input:not([type="hidden"]), textarea, select').forEach((field) => {
                field.value = '';
                field.classList.remove('is-invalid');
                field.removeAttribute('aria-invalid');
                field.removeAttribute('aria-describedby');
            });
            form.querySelectorAll('.invalid-feedback, .alert-danger').forEach((error) => error.remove());
        });

        form.addEventListener('submit', (event) => {
            if (submitting) {
                event.preventDefault();
                return;
            }
            submitting = true;
            submit.disabled = true;
            submit.textContent = 'Guardando…';
        });

        if (element.dataset.reopen === 'true') Modal.getOrCreateInstance(element).show();
    });
}
