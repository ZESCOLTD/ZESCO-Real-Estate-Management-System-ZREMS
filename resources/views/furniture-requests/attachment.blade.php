@php($row = "$quotation-$attachment")
<div class="furniture-request__attachment" data-attachment-row>
    <div>
        <label id="attachment-type-label-{{ $row }}" for="attachment-type-{{ $row }}">
            {{ $ui->label('Document type') }} <span aria-hidden="true">*</span>
        </label>
        <select id="attachment-type-{{ $row }}" class="custom-select" required data-attachment-type
                aria-labelledby="attachment-type-label-{{ $row }}"
                aria-describedby="attachment-hint-{{ $quotation }} attachment-error-{{ $row }}">
            <option value="">{{ $ui->label('Select document type') }}</option>
            @foreach ($documentTypes as $type)
                <option value="{{ $type->id }}" @selected($attachment === 1 && $type->id === $supplierType->id)>{{ $type->name }}</option>
            @endforeach
        </select>
        <small id="attachment-error-{{ $row }}" class="text-danger" data-select-error hidden></small>
    </div>
    <div>
        <label for="attachment-file-{{ $row }}">{{ $ui->label('File') }} <span aria-hidden="true">*</span></label>
        <input id="attachment-file-{{ $row }}" class="form-control-file" type="file" required>
    </div>
    <div class="furniture-request__attachment-actions" data-attachment-actions>
        <button type="button" class="btn app-register__button" data-attachment-remove hidden>
            <i class="fas fa-times mr-1" aria-hidden="true"></i>{{ $ui->label('Remove file') }}
        </button>
        @if ($attachment === 1)
            <button type="button" class="btn app-register__button" data-attachment-add disabled>
                <i class="fas fa-plus mr-1" aria-hidden="true"></i>{{ $ui->label('Add attachment') }}
            </button>
        @endif
    </div>
</div>
