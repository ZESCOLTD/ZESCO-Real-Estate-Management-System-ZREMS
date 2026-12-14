@inject('ui', 'App\Support\UiTypography')

@push('custom-styles')
    <link href="{{ asset('assets-dashboard/css/app-register.css') }}" rel="stylesheet">
@endpush

@component('layouts.master')
    <x-slot name="title">{{ $ui->label('Appearance') }}</x-slot>

    <div class="app-register">
        <x-page-header
            :title="$ui->label('Appearance')"
            :description="__('Choose how labels and record text appear across the dashboard.')"
            :breadcrumbs="[['label' => $ui->label('Dashboard'), 'href' => route('dashboard')]]"
        />

        @if (session('appearance_saved'))
            <div class="alert alert-success" role="status">{{ __('Appearance settings saved.') }}</div>
        @endif

        <section class="card app-register__surface" aria-labelledby="appearance-label-case">
            <form class="card-body" method="POST" action="{{ route('configurations.appearance.update') }}">
                @csrf
                @method('PATCH')

                <fieldset aria-describedby="appearance-label-case-help @error('label_case') appearance-label-case-error @enderror">
                    <legend id="appearance-label-case" class="h5">{{ $ui->label('Interface capitalization') }}</legend>
                    <p id="appearance-label-case-help" class="text-muted">{{ __('This changes how text such as names, job titles, and descriptions is displayed for all users. Stored values, edit fields, identifiers, and exports are not changed.') }}</p>

                    @foreach ([
                        'sentence' => ['Sentence case', 'User management'],
                        'title' => ['Title case', 'User Management'],
                        'lowercase' => ['Lowercase', 'user management'],
                        'uppercase' => ['Uppercase', 'USER MANAGEMENT'],
                    ] as $value => [$label, $example])
                        <div class="custom-control custom-radio mb-2">
                            <input type="radio" class="custom-control-input @error('label_case') is-invalid @enderror"
                                   id="label-case-{{ $value }}" name="label_case" value="{{ $value }}"
                                   @checked(old('label_case', $mode) === $value) required>
                            <label class="custom-control-label" for="label-case-{{ $value }}">
                                {{ __($label) }} <span class="text-muted" data-display-case-exact>({{ __($example) }})</span>
                            </label>
                        </div>
                    @endforeach

                    @error('label_case')
                        <div class="invalid-feedback d-block" id="appearance-label-case-error">{{ $message }}</div>
                    @enderror
                </fieldset>

                <button type="submit" class="btn app-register__button app-register__button--primary mt-3">
                    {{ $ui->label('Save changes') }}
                </button>
            </form>
        </section>
    </div>
@endcomponent
