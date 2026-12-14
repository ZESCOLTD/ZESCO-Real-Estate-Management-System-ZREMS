@props(['model'])

<div wire:ignore x-data="{
    control: null,
    init() {
        const $ = window.jQuery;
        if (!$?.fn.select2) return;

        const select = this.$refs.select;
        this.control = $(select).select2({
            theme: 'bootstrap4',
            width: '100%',
            minimumResultsForSearch: 0,
            placeholder: select.options[0]?.textContent.trim(),
            allowClear: !select.required,
            dropdownParent: $(select.closest('.modal') ?? document.body),
        });

        const selection = select.nextElementSibling.querySelector('.select2-selection');
        const label = select.labels[0];
        if (label) {
            label.id ||= `${select.id}-label`;
            selection.setAttribute('aria-labelledby', `${label.id} ${selection.getAttribute('aria-labelledby')}`);
        }
        selection.setAttribute('aria-required', String(select.required));
        if (select.getAttribute('aria-describedby')) {
            selection.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));
        }

        this.control.on('change.zremsLivewire', () => $wire.$set(@js($model), select.value, false));
        const sync = (value) => this.control?.val(value ?? '').trigger('change.select2');
        $wire.$watch(@js($model), sync);
        sync($wire.$get(@js($model)));
    },
    destroy() {
        this.control?.off('.zremsLivewire').select2('destroy');
        this.control = null;
    },
}">
    <select x-ref="select" wire:model="{{ $model }}" {{ $attributes->class('custom-select') }}>
        {{ $slot }}
    </select>
</div>
