@inject('ui', 'App\Support\UiTypography')

@push('custom-styles')
    <link href="{{ asset('assets-dashboard/css/app-register.css') }}" rel="stylesheet">
    <link href="{{ asset('assets-dashboard/css/furniture-request.css') }}" rel="stylesheet">
@endpush

@push('custom-scripts')
    <script type="module" src="{{ asset('assets-dashboard/js/furniture-request.js') }}"></script>
@endpush

@component('layouts.master')
    <x-slot name="title">{{ $ui->label('Furniture request') }}</x-slot>

    <div class="app-register furniture-request">
        <x-page-header
            :title="$ui->label('Furniture request')"
            :description="__('Prepare a furniture requisition for your user unit.')"
            :breadcrumbs="[['label' => $ui->label('Dashboard'), 'href' => route('dashboard')]]"
        />

        <div class="furniture-request__notice">
            <i class="fas fa-info-circle" aria-hidden="true"></i>
            <div>
                <strong>{{ $ui->label('Form preview') }}</strong>
                <p>{{ __('The requisition is not saved or submitted. Complete Part I and select a supplier quote file for each quotation. Fields marked * are required.') }}</p>
            </div>
        </div>

        <form id="furniture-request" aria-labelledby="furniture-requester-title"
              data-check-message="{{ __('The required fields passed the browser check. No request or attachments were submitted.') }}">
            <h2 id="furniture-requester-title">{{ $ui->label('Part I: Requesting user unit') }}</h2>

            <section class="app-register__surface furniture-request__section" aria-labelledby="furniture-unit">
                <h3 id="furniture-unit">{{ $ui->label('A. Requesting user unit details') }}</h3>
                @include('furniture-requests.fields', ['fields' => [
                    'request-date' => ['Request date', 'date', false, true],
                    'division' => ['Division', 'text'],
                    'department' => ['Department / user unit', 'text'],
                    'officer' => ['Requesting officer', 'text'],
                    'designation' => ['Designation', 'text'],
                    'telephone' => ['Telephone number', 'tel'],
                    'email' => ['Email address', 'email'],
                    'station' => ['Town / station', 'text'],
                    'building' => ['Building / structure name', 'text'],
                    'room' => ['Intended room / area', 'text'],
                    'address' => ['Delivery address', 'textarea'],
                ], 'values' => $requestingUnitValues])
            </section>

            <section class="app-register__surface furniture-request__section" aria-labelledby="furniture-budget">
                <h3 id="furniture-budget">{{ $ui->label('B. Budget information') }}</h3>
                <div class="furniture-request__budget-lookup" data-budget-lookup
                     data-url="{{ route('furniture-requests.budget-lookup') }}"
                     data-required="{{ __('Look up the budget code before checking the form.') }}"
                     data-loading="{{ __('Looking up budget code…') }}"
                     data-loaded="{{ __('Budget details filled in.') }}"
                     data-choose="{{ __('Multiple budgets match this code. Select one row to fill in the budget details.') }}"
                     data-row-label="{{ __('Select budget row :number') }}"
                     data-no-id="{{ __('No budget ID') }}"
                     data-error="{{ __('Budget lookup failed. Please try again.') }}">
                    <label for="furniture-budget-code">{{ $ui->label('Budget code') }} <span aria-hidden="true">*</span></label>
                    <div class="furniture-request__budget-controls">
                        <input type="text" class="form-control" id="furniture-budget-code" maxlength="100"
                               autocomplete="off" spellcheck="false" required
                               aria-describedby="furniture-budget-feedback">
                        <button class="btn app-register__button" type="button" data-budget-button disabled>
                            <i class="fas fa-search mr-1" aria-hidden="true"></i>{{ $ui->label('Look up budget') }}
                        </button>
                    </div>
{{--                    <small class="furniture-request__hint"--}}
{{--                           id="furniture-budget-hint">{{ __('Enter the full code for the current or previous budget year. The estimated request value uses the total from the budget system.') }}</small>--}}
                    <div id="furniture-budget-feedback" role="status"></div>
                    <div class="table-responsive furniture-request__table-scroll mt-2" data-budget-matches hidden
                         role="region" aria-labelledby="furniture-budget-matches-title" tabindex="0">
                        <table class="table table-hover mb-0 app-register__table">
                            <caption class="sr-only" id="furniture-budget-matches-title">{{ $ui->label('Matching budget records') }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">{{ $ui->label('Select') }}</th>
                                    <th scope="col">{{ $ui->label('Budget code') }}</th>
                                    <th scope="col">{{ $ui->label('Budget year') }}</th>
                                    <th scope="col">{{ $ui->label('Budget ID') }}</th>
                                    <th scope="col">{{ $ui->label('Account code') }}</th>
                                    <th scope="col">{{ $ui->label('Budget description') }}</th>
                                    <th scope="col">{{ $ui->label('Source') }}</th>
                                    <th scope="col">{{ $ui->label('Total (ZMW)') }}</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                @include('furniture-requests.fields', ['fields' => [
                    'budget-description' => ['Budget description (if available)', 'text', false, true],
                    'matched-budget-code' => ['Matched budget code', 'text', false, true],
                    'budget-year' => ['Budget year', 'text', false, true],
                    'estimated-value' => ['Estimated request value (ZMW)', 'text', false, true],
                ]])
            </section>

            <section class="app-register__surface furniture-request__section" aria-labelledby="furniture-quotations">
                <h3 id="furniture-quotations">{{ $ui->label('C. Furniture requirements and quotations') }}</h3>
{{--                <p class="furniture-request__hint" id="furniture-specification-hint">--}}
{{--                    {{ __('Add each supplier quotation separately with its own items and files. If a furniture type is not listed, choose Other and name it in Detailed specifications. Include dimensions, material, finish and colour where applicable.') }}--}}
{{--                </p>--}}
                <div data-furniture-quotations>
                    @include('furniture-requests.quotation', ['quotation' => 1])
                </div>
                <template data-quotation-template>
                    @include('furniture-requests.quotation', ['quotation' => '__quote__'])
                </template>
                <template data-furniture-template>
                    @include('furniture-requests.item', ['quotation' => '__quote__', 'item' => '__item__'])
                </template>
                @if ($supplierType)
                    <template data-attachment-template>
                        @include('furniture-requests.attachment', ['quotation' => '__quote__', 'attachment' => '__attachment__'])
                    </template>
                @endif
                <button class="btn app-register__button" type="button" data-quotation-add disabled>
                    <i class="fas fa-plus mr-1" aria-hidden="true"></i>{{ $ui->label('Add Another quotation') }}
                </button>
                <p class="furniture-request__hint mt-3 mb-0">{{ __('Quotations are for costing only. They do not select a supplier or commit ZESCO to a purchase.') }}</p>
            </section>

            <div class="furniture-request__actions">
                <button class="btn app-register__button app-register__button--primary" type="submit" disabled
                        data-furniture-check>
                    <i class="fas fa-check mr-1" aria-hidden="true"></i>{{ $ui->label('Check form') }}
                </button>
                <span data-furniture-feedback role="status"></span>
                <noscript>{{ __('Enable JavaScript to add quotations and items, calculate totals and check the form.') }}</noscript>
            </div>
        </form>

        @include('furniture-requests.approval-workflow')

        <details class="app-register__surface furniture-request__section furniture-request__processing">
            <summary><strong>{{ $ui->label('Part II: For Real Estate use only') }}</strong></summary>
            <p class="furniture-request__hint">{{ __('Read-only reference. Real Estate verifies the request and records the SPMS purchase requisition (PR). The user unit follows up with Procurement once it receives the PR number.') }}</p>

            <fieldset disabled>
                <legend>{{ $ui->label('E. Requisition processing') }}</legend>
                @include('furniture-requests.fields', ['fields' => [
                    'processing-reference' => ['Requisition reference', 'text'],
                    'received-date' => ['Date received', 'date'],
                ]])

                <h4>{{ $ui->label('Submission verification') }}</h4>
                <div class="furniture-request__grid">
                    @foreach ([
                        'verify-quantity' => ['Furniture quantities', 'Provided', 'Outstanding'],
                        'verify-specifications' => ['Furniture specifications', 'Adequate', 'Clarification required'],
                        'verify-budget' => ['Budget ID', 'Provided', 'Outstanding'],
                        'verify-quotation' => ['Supporting quotation', 'Attached', 'Outstanding'],
                        'processing-status' => ['Processing status', 'Ready for SPMS entry', 'Returned for clarification', 'PR raised'],
                    ] as $id => $choices)
                        <div>
                            <label for="furniture-{{ $id }}">{{ $ui->label($choices[0]) }}</label>
                            <select class="custom-select" id="furniture-{{ $id }}">
                                <option>{{ $ui->label('Not recorded') }}</option>
                                @foreach (array_slice($choices, 1) as $option)
                                    <option>{{ $ui->label($option) }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>
                @include('furniture-requests.fields', ['fields' => [
                    'pr-number' => ['SPMS PR number', 'text'],
                    'pr-date' => ['PR date', 'date'],
                    'pr-value' => ['PR value (ZMW)', 'number'],
                    'processing-officer' => ['Real Estate processing officer', 'text'],
                    'communicated-date' => ['Date PR communicated to user unit', 'date'],
                    'pr-recipient' => ['Recipient of PR number', 'text'],
                    'remarks' => ['Remarks', 'textarea'],
                ]])
            </fieldset>
        </details>
    </div>
@endcomponent
