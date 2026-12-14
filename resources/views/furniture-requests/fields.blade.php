<div class="furniture-request__grid">
    @foreach ($fields as $id => $field)
        @php
            [$label, $type] = $field;
            $required = $field[2] ?? false;
            $readOnly = $field[3] ?? false;
        @endphp
        <div @class(['furniture-request__wide' => $type === 'textarea'])>
            <label for="furniture-{{ $id }}">
                {{ $ui->label($label) }}
                @if ($required)
                    <span aria-hidden="true">*</span>
                @endif
            </label>
            @if ($type === 'textarea')
                <textarea class="form-control" id="furniture-{{ $id }}" rows="2"></textarea>
            @else
                <input class="form-control" id="furniture-{{ $id }}" type="{{ $type }}"
                       @if (isset($values[$id])) value="{{ $values[$id] }}" @endif
                       @required($required) @readonly($readOnly)
                       @if ($type === 'number') min="0" step="0.01" @endif>
            @endif
        </div>
    @endforeach
</div>
