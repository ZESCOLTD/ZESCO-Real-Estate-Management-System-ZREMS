<fieldset class="furniture-request__quotation" data-furniture-quotation data-quotation-key="{{ $quotation }}">
    <legend id="quotation-title-{{ $quotation }}">
        {{ $ui->label('Quotation') }} <span data-quotation-number data-display-case-exact>{{ $quotation }}</span>
    </legend>
    <button class="btn app-register__button furniture-request__quotation-remove" type="button" data-quotation-remove hidden
            aria-labelledby="quotation-remove-{{ $quotation }} quotation-title-{{ $quotation }}">
        <i class="fas fa-times mr-1" aria-hidden="true"></i><span id="quotation-remove-{{ $quotation }}">{{ $ui->label('Remove quotation') }}</span>
    </button>

    @include('furniture-requests.fields', ['fields' => [
        "supplier-$quotation" => ['Supplier name', 'text', true],
        "quote-reference-$quotation" => ['Quotation reference', 'text'],
        "quote-date-$quotation" => ['Quotation date', 'date'],
    ]])

    <div class="table-responsive furniture-request__table-scroll mt-3" role="region" aria-labelledby="quotation-title-{{ $quotation }} quotation-items-{{ $quotation }}" tabindex="0">
        <table class="furniture-request__table" aria-labelledby="quotation-title-{{ $quotation }} quotation-items-{{ $quotation }}" aria-describedby="furniture-specification-hint">
            <caption class="sr-only" id="quotation-items-{{ $quotation }}">{{ $ui->label('Furniture items') }}</caption>
            <thead>
                <tr>
                    <th scope="col">{{ $ui->label('No.') }}</th>
                    <th scope="col" class="furniture-request__column-type" id="furniture-column-type-{{ $quotation }}">{{ $ui->label('Furniture type') }} <span aria-hidden="true">*</span></th>
                    <th scope="col" class="furniture-request__column-specification" id="furniture-column-specification-{{ $quotation }}">{{ $ui->label('Detailed specifications') }} <span aria-hidden="true">*</span></th>
                    <th scope="col" id="furniture-column-quantity-{{ $quotation }}">{{ $ui->label('Quantity') }} <span aria-hidden="true">*</span></th>
                    <th scope="col" id="furniture-column-price-{{ $quotation }}">{{ $ui->label('Unit price (ZMW)') }}</th>
                    <th scope="col" id="furniture-column-amount-{{ $quotation }}">{{ $ui->label('Amount (ZMW)') }}</th>
                    <th scope="col"><span class="sr-only">{{ $ui->label('Actions') }}</span></th>
                </tr>
            </thead>
            <tbody data-furniture-items>
                @include('furniture-requests.item', ['item' => 1])
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" class="furniture-request__add-row">
                        <button class="btn app-register__button" type="button" data-furniture-add disabled>
                            <i class="fas fa-plus mr-1" aria-hidden="true"></i>{{ $ui->label('Add row') }}
                        </button>
                    </td>
                    <th scope="row" colspan="3">{{ $ui->label('Items subtotal (ZMW)') }}</th>
                    <td><output data-furniture-total data-display-case-exact>0.00</output></td>
                    <td></td>
                </tr>
                <tr>
                    <th scope="row" colspan="5">{{ $ui->label('Supplier’s quoted total (ZMW)') }}</th>
                    <td><output data-quotation-total data-display-case-exact aria-live="off">0.00</output></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <section class="furniture-request__attachments" aria-labelledby="attachments-title-{{ $quotation }}">
        <h4 id="attachments-title-{{ $quotation }}">{{ $ui->label('Attachments') }}</h4>
        @if ($supplierType)
{{--            <p class="furniture-request__hint mb-0" id="attachment-hint-{{ $quotation }}">--}}
{{--                {{ __('Add one row per file. Select Supplier quotation for at least one file. You can use the same document type on more than one row. Selected files are not uploaded.') }}--}}
{{--            </p>--}}
            <div data-quotation-attachments data-supplier-type="{{ $supplierType->id }}"
                 data-required-message="{{ __('Select Supplier quotation on at least one attachment row.') }}">
                @include('furniture-requests.attachment', ['attachment' => 1])
            </div>
        @else
            <p class="text-danger mb-0">{{ __('Attachments are unavailable because the Supplier quotation document type is not active. Contact your administrator.') }}</p>
        @endif
    </section>
</fieldset>
