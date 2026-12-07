(() => {
    const getBounds = (input) => {
        const min = input.min === '' ? 1 : Number(input.min);
        const parsedMax = input.max === '' ? Number.POSITIVE_INFINITY : Number(input.max);
        const max = Number.isFinite(parsedMax) ? Math.max(min, parsedMax) : Number.POSITIVE_INFINITY;
        const parsedStep = Number(input.step);
        const step = Number.isFinite(parsedStep) && parsedStep > 0 ? parsedStep : 1;

        return { min, max, step };
    };

    const updateControl = (control) => {
        const input = control.querySelector('.quantity-input');
        if (!input) {
            return;
        }

        const { min, max } = getBounds(input);
        const parsedValue = Number(input.value);
        const value = Number.isFinite(parsedValue) ? parsedValue : min;
        input.value = String(Math.min(max, Math.max(min, value)));

        control.querySelectorAll('[data-quantity-step]').forEach((button) => {
            const direction = Number(button.dataset.quantityStep);
            button.disabled = direction < 0
                ? Number(input.value) <= min
                : Number(input.value) >= max;
        });
    };

    document.querySelectorAll('.quantity-control').forEach(updateControl);

    document.addEventListener('click', (event) => {
        const button = event.target instanceof Element
            ? event.target.closest('[data-quantity-step]')
            : null;
        if (!button) {
            return;
        }

        const control = button.closest('.quantity-control');
        const input = control?.querySelector('.quantity-input');
        if (!control || !input) {
            return;
        }

        const { min, max, step } = getBounds(input);
        const current = Number(input.value);
        const direction = Number(button.dataset.quantityStep);
        input.value = String(Math.min(max, Math.max(min, current + direction * step)));
        updateControl(control);
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    document.addEventListener('change', (event) => {
        if (!(event.target instanceof HTMLInputElement) || !event.target.matches('.quantity-input')) {
            return;
        }

        const control = event.target.closest('.quantity-control');
        if (control) {
            updateControl(control);
        }
    });
})();
