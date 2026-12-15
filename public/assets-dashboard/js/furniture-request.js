const form = document.querySelector('#furniture-request');
const quotations = form.querySelector('[data-furniture-quotations]');
const quotationTemplate = form.querySelector('[data-quotation-template]');
const itemTemplate = form.querySelector('[data-furniture-template]');
const attachmentTemplate = form.querySelector('[data-attachment-template]');
const addQuotation = form.querySelector('[data-quotation-add]');
const checkButton = form.querySelector('[data-furniture-check]');
const feedback = form.querySelector('[data-furniture-feedback]');
const currency = new Intl.NumberFormat('en-ZM', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});
let nextQuotationId = 2;
const enhancedSelects = new WeakMap();
const quotationSelects = '[data-furniture-type], [data-attachment-type]';

function clearSelectError(field) {
    if (!field.validity.valid) return;

    field.parentElement.querySelector('[data-select-error]').hidden = true;
    if (enhancedSelects.has(field)) {
        field.nextElementSibling.querySelector('.select2-selection').removeAttribute('aria-invalid');
    }
}

function enhanceSelect(field, onChange) {
    const $ = window.jQuery;
    if (!$?.fn.select2) return;

    const $field = $(field).select2({
        theme: 'bootstrap4',
        width: '100%',
        minimumResultsForSearch: 0,
        placeholder: field.options[0].textContent.trim(),
        dropdownParent: $(field.closest('.modal') ?? document.body),
    });
    const control = field.nextElementSibling.querySelector('.select2-selection');
    const error = field.parentElement.querySelector('[data-select-error]');
    const valueLabel = control.getAttribute('aria-labelledby');
    control.setAttribute('aria-labelledby', `${field.getAttribute('aria-labelledby')} ${valueLabel}`.trim());
    control.setAttribute('aria-describedby', field.getAttribute('aria-describedby'));
    control.setAttribute('aria-required', String(field.required));

    field.addEventListener('focus', () => control.focus());
    field.addEventListener('invalid', () => {
        error.textContent = field.validationMessage;
        error.hidden = false;
        control.setAttribute('aria-invalid', 'true');
    });
    $field.on('change.furnitureRequest', () => {
        feedback.textContent = '';
        onChange?.();
        clearSelectError(field);
    });

    enhancedSelects.set(field, $field);
}

function destroySelect(field) {
    enhancedSelects.get(field)?.off('.furnitureRequest').select2('destroy');
    enhancedSelects.delete(field);
}

function updateTotals(quotation) {
    let totalInNgwee = 0;

    for (const item of quotation.querySelector('[data-furniture-items]').children) {
        const quantity = item.querySelector('[data-furniture-quantity]');
        const price = item.querySelector('[data-furniture-price]');
        const amount = item.querySelector('[data-furniture-amount]');
        const lineIsPriced = quantity.validity.valid && price.validity.valid && price.value !== '';
        const lineTotal = lineIsPriced ? quantity.valueAsNumber * Math.round(price.valueAsNumber * 100) : 0;

        amount.value = lineIsPriced ? currency.format(lineTotal / 100) : '';
        totalInNgwee += lineTotal;
    }

    const formattedTotal = currency.format(totalInNgwee / 100);
    quotation.querySelector('[data-furniture-total]').value = formattedTotal;
    quotation.querySelector('[data-quotation-total]').value = formattedTotal;
}

function updateItemNumbers(items) {
    Array.from(items.children).forEach((item, index) => {
        item.querySelector('[data-furniture-number]').textContent = index + 1;
        item.querySelector('[data-furniture-remove]').hidden = items.children.length === 1;
    });
}

function cloneTemplate(template, replacements) {
    const fragment = template.content.cloneNode(true);

    for (const attribute of ['id', 'for', 'aria-labelledby', 'aria-describedby', 'data-quotation-key']) {
        for (const element of fragment.querySelectorAll(`[${attribute}]`)) {
            let value = element.getAttribute(attribute);
            for (const [token, replacement] of Object.entries(replacements)) {
                value = value.replaceAll(token, replacement);
            }
            element.setAttribute(attribute, value);
        }
    }

    return fragment;
}

function setupQuotation(quotation) {
    const items = quotation.querySelector('[data-furniture-items]');
    const addRow = quotation.querySelector('[data-furniture-add]');
    let nextItemId = 2;

    addRow.addEventListener('click', () => {
        const fragment = cloneTemplate(itemTemplate, {
            __quote__: quotation.dataset.quotationKey,
            __item__: nextItemId++,
        });
        const field = fragment.querySelector('[data-furniture-type]');
        items.append(fragment);
        enhanceSelect(field);
        updateItemNumbers(items);
        feedback.textContent = '';
        field.focus();
    });

    items.addEventListener('click', (event) => {
        const button = event.target.closest('[data-furniture-remove]');

        if (!button || items.children.length === 1) return;

        const item = button.closest('[data-furniture-item]');
        const neighbour = item.nextElementSibling || item.previousElementSibling;
        destroySelect(item.querySelector('[data-furniture-type]'));
        item.remove();
        updateItemNumbers(items);
        updateTotals(quotation);
        feedback.textContent = '';
        neighbour.querySelector('[data-furniture-type]').focus();
    });

    items.querySelectorAll('[data-furniture-type]').forEach(field => enhanceSelect(field));
    updateItemNumbers(items);
    updateTotals(quotation);
    addRow.disabled = false;
    setupAttachments(quotation);
}

function setupAttachments(quotation) {
    const rows = quotation.querySelector('[data-quotation-attachments]');
    if (!rows) return;

    const add = quotation.querySelector('[data-attachment-add]');
    let nextAttachmentId = 2;

    function validateSupplierType() {
        const fields = Array.from(rows.querySelectorAll('[data-attachment-type]'));
        const hasSupplier = fields.some(field => field.value === rows.dataset.supplierType);
        fields[0].setCustomValidity(hasSupplier ? '' : rows.dataset.requiredMessage);
        clearSelectError(fields[0]);
    }

    function updateAttachmentActions() {
        rows.querySelectorAll('[data-attachment-remove]').forEach(button => {
            button.hidden = rows.children.length === 1;
        });
        const lastActions = rows.lastElementChild.querySelector('[data-attachment-actions]');
        if (add.parentElement !== lastActions) lastActions.append(add);
    }

    add.addEventListener('click', () => {
        const fragment = cloneTemplate(attachmentTemplate, {
            __quote__: quotation.dataset.quotationKey,
            __attachment__: nextAttachmentId++,
        });
        const field = fragment.querySelector('[data-attachment-type]');
        rows.append(fragment);
        enhanceSelect(field, validateSupplierType);
        updateAttachmentActions();
        feedback.textContent = '';
        field.focus();
    });

    rows.addEventListener('change', validateSupplierType);
    rows.addEventListener('click', event => {
        const button = event.target.closest('[data-attachment-remove]');
        if (!button || rows.children.length === 1) return;

        const row = button.closest('[data-attachment-row]');
        const neighbour = row.nextElementSibling || row.previousElementSibling;
        destroySelect(row.querySelector('[data-attachment-type]'));
        row.remove();
        updateAttachmentActions();
        validateSupplierType();
        feedback.textContent = '';
        neighbour.querySelector('[data-attachment-type]').focus();
    });

    rows.querySelectorAll('[data-attachment-type]').forEach(field => enhanceSelect(field, validateSupplierType));
    validateSupplierType();
    add.disabled = false;
}

function updateQuotationNumbers() {
    Array.from(quotations.children).forEach((quotation, index) => {
        quotation.querySelector('[data-quotation-number]').textContent = index + 1;
        quotation.querySelector('[data-quotation-remove]').hidden = quotations.children.length === 1;
    });
}

addQuotation.addEventListener('click', () => {
    const fragment = cloneTemplate(quotationTemplate, { __quote__: nextQuotationId++ });
    const quotation = fragment.querySelector('[data-furniture-quotation]');
    quotations.append(fragment);
    setupQuotation(quotation);
    updateQuotationNumbers();
    feedback.textContent = '';
    quotation.querySelector('input').focus();
});

quotations.addEventListener('click', (event) => {
    const button = event.target.closest('[data-quotation-remove]');
    if (!button || quotations.children.length === 1) return;

    const quotation = button.closest('[data-furniture-quotation]');
    const neighbour = quotation.nextElementSibling || quotation.previousElementSibling;
    quotation.querySelectorAll(quotationSelects).forEach(destroySelect);
    quotation.remove();
    updateQuotationNumbers();
    feedback.textContent = '';
    neighbour.querySelector('input').focus();
});

form.addEventListener('input', (event) => {
    feedback.textContent = '';

    if (event.target.matches('[data-furniture-quantity], [data-furniture-price]')) {
        updateTotals(event.target.closest('[data-furniture-quotation]'));
    }
});

form.addEventListener('change', () => {
    feedback.textContent = '';
});

form.addEventListener('submit', (event) => {
    event.preventDefault();
    feedback.textContent = form.dataset.checkMessage;
});

function setupBudgetLookup() {
    const lookup = form.querySelector('[data-budget-lookup]');
    const code = lookup.querySelector('#furniture-budget-code');
    const button = lookup.querySelector('[data-budget-button]');
    const status = lookup.querySelector('#furniture-budget-feedback');
    const matches = lookup.querySelector('[data-budget-matches]');
    const matchesBody = matches.querySelector('tbody');
    const description = form.querySelector('#furniture-budget-description');
    const matchedCode = form.querySelector('#furniture-matched-budget-code');
    const year = form.querySelector('#furniture-budget-year');
    const estimatedValue = form.querySelector('#furniture-estimated-value');
    let activeRequest;

    function clearBudget() {
        description.value = '';
        matchedCode.value = '';
        year.value = '';
        estimatedValue.value = '';
        matches.hidden = true;
        matchesBody.replaceChildren();
        status.textContent = '';
        code.setCustomValidity(code.value.trim() ? lookup.dataset.required : '');
    }

    function applyBudget(budget) {
        description.value = budget.budget_description ?? '';
        matchedCode.value = budget.budget_code;
        year.value = budget.budget_year;
        estimatedValue.value = budget.budget_total ?? '';
        code.setCustomValidity('');
        status.textContent = lookup.dataset.loaded;
    }

    function showMatches(budgets) {
        budgets.forEach((budget, index) => {
            const row = matchesBody.insertRow();
            const selectCell = row.insertCell();
            const radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'furniture-budget-match';
            radio.disabled = budget.budget_id === null;
            radio.setAttribute('aria-label', lookup.dataset.rowLabel.replace(':number', index + 1));
            radio.addEventListener('change', () => applyBudget(budget));
            selectCell.append(radio);

            for (const [value, exact] of [
                [budget.budget_code, true],
                [budget.budget_year, true],
                [budget.budget_id ?? lookup.dataset.noId, budget.budget_id !== null],
                [budget.account_code, true],
                [budget.budget_description, false],
                [budget.source, true],
                [budget.budget_total, true],
            ]) {
                const cell = row.insertCell();
                if (exact) cell.setAttribute('data-display-case-exact', '');
                cell.textContent = value ?? '';
            }
        });

        matches.hidden = false;
        const message = budgets.some(budget => budget.budget_id !== null) ? lookup.dataset.choose : lookup.dataset.noId;
        code.setCustomValidity(message);
        status.textContent = message;
    }

    code.addEventListener('input', () => {
        activeRequest?.abort();
        activeRequest = undefined;
        button.disabled = false;
        clearBudget();
    });

    async function lookUpBudget() {
        if (button.disabled) return;

        code.value = code.value.trim();
        code.setCustomValidity('');
        if (!code.reportValidity()) return;

        clearBudget();
        feedback.textContent = '';
        status.textContent = lookup.dataset.loading;
        button.disabled = true;
        const request = new AbortController();
        activeRequest = request;

        try {
            const url = new URL(lookup.dataset.url, window.location.href);
            url.searchParams.set('code', code.value);
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: request.signal });
            const result = await response.json();

            if (activeRequest !== request) return;
            if (!response.ok) {
                status.textContent = [404, 422, 503].includes(response.status)
                    ? result.message || lookup.dataset.error
                    : lookup.dataset.error;
                return;
            }

            if (Array.isArray(result.matches)) {
                showMatches(result.matches);
            } else {
                applyBudget(result);
            }
        } catch {
            if (activeRequest === request) status.textContent = lookup.dataset.error;
        } finally {
            if (activeRequest === request) {
                activeRequest = undefined;
                button.disabled = false;
            }
        }
    }

    button.addEventListener('click', lookUpBudget);
    code.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.isComposing) {
            event.preventDefault();
            lookUpBudget();
        }
    });

    clearBudget();
    button.disabled = false;
}

setupBudgetLookup();
Array.from(quotations.children).forEach(setupQuotation);
updateQuotationNumbers();
addQuotation.disabled = false;
checkButton.disabled = !attachmentTemplate;
