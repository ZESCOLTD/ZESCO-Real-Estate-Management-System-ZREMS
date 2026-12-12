const form = document.getElementById('workflow-lookup-form');
const output = document.getElementById('workflow-lookup-output');

if (form && output) {
    const input = form.elements.man_no;
    const button = form.querySelector('button[type="submit"]');
    const idle = form.querySelector('[data-lookup-idle]');
    const loading = form.querySelector('[data-lookup-loading]');
    const progress = form.querySelector('[data-lookup-progress]');
    const clear = form.querySelector('[data-lookup-clear]');
    const validation = document.getElementById('workflow-man-no-error');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.disabled) return;

        const body = new FormData(form);
        button.disabled = true;
        input.readOnly = true;
        idle.hidden = true;
        loading.hidden = false;
        progress.textContent = loading.textContent.trim();
        clear.hidden = true;
        input.classList.remove('is-invalid');
        input.removeAttribute('aria-invalid');
        input.removeAttribute('aria-describedby');
        validation.textContent = '';
        output.replaceChildren();
        output.setAttribute('aria-busy', 'true');

        let focusTarget = output;
        try {
            const response = await fetch(form.action, {
                method: form.method,
                headers: { Accept: 'application/json' },
                body,
                redirect: 'error',
            });
            const data = await response.json();

            if (response.status === 422 && data.errors?.man_no?.[0]) {
                validation.textContent = data.errors.man_no[0];
                input.classList.add('is-invalid');
                input.setAttribute('aria-invalid', 'true');
                input.setAttribute('aria-describedby', validation.id);
                focusTarget = input;
            } else if ((response.ok || response.status === 503) && typeof data.html === 'string') {
                output.innerHTML = data.html;
            } else {
                throw new Error('Unexpected workflow lookup response');
            }
        } catch {
            const alert = document.createElement('div');
            alert.className = 'alert alert-warning';
            alert.textContent = form.dataset.requestError;
            output.replaceChildren(alert);
        } finally {
            button.disabled = false;
            input.readOnly = false;
            idle.hidden = false;
            loading.hidden = true;
            progress.textContent = '';
            clear.hidden = false;
            output.removeAttribute('aria-busy');
            focusTarget.focus();
        }
    });
}
