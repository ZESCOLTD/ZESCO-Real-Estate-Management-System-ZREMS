@inject('ui', 'App\Support\UiTypography')

@push('custom-styles')
    <link href="{{ asset('assets-dashboard/css/app-register.css') }}" rel="stylesheet">
@endpush

    <div class="app-register">
        <x-slot name="title">{{ $ui->label('Workflow lookup') }}</x-slot>
        <x-page-header
            :title="$ui->label('Workflow lookup')"
            :description="__('Find who holds each workflow role configured for an employee in PHRIS.')"
            :breadcrumbs="[['label' => $ui->label('Dashboard'), 'href' => route('dashboard')]]"
        />

        <section class="card app-register__surface" aria-labelledby="workflow-lookup-search">
            <div class="card-header app-register__toolbar">
                <h2 id="workflow-lookup-search">{{ $ui->label('Find an employee') }}</h2>
            </div>
            <form id="workflow-lookup-form" class="card-body" wire:submit="search">
                <label for="workflow-man-no">{{ $ui->label('Man number') }}</label>
                <div class="app-register__filters">
                    <div>
                        <input id="workflow-man-no" class="form-control @error('man_no') is-invalid @enderror"
                               type="text" wire:model="man_no"
                               maxlength="30" autocomplete="off" required
                               @error('man_no') aria-invalid="true" aria-describedby="workflow-man-no-error" @enderror>
                        <div class="invalid-feedback" id="workflow-man-no-error">{{ $errors->first('man_no') }}</div>
                    </div>
                    <button type="submit" class="btn app-register__button app-register__button--primary">
                        <span wire:loading.remove wire:target="search"><i class="fas fa-search mr-1" aria-hidden="true"></i> {{ $ui->label('Look up roles') }}</span>
                        <span wire:loading wire:target="search" role="status"><span class="spinner-border spinner-border-sm mr-1" aria-hidden="true"></span>{{ __('Looking up roles…') }}</span>
                    </button>
                    @if ($manNumber !== '' || $errors->has('man_no'))
                        <button type="button" wire:click="clear" class="btn app-register__button">{{ $ui->label('Clear') }}</button>
                    @endif
                </div>
            </form>
        </section>

        <div id="workflow-lookup-output" tabindex="-1" aria-label="{{ $ui->label('Lookup results') }}">
        @if ($employee)
            <section class="card app-register__surface" aria-labelledby="workflow-lookup-results">
                <div class="card-header app-register__toolbar">
                    <div>
                        <h2 id="workflow-lookup-results">{{ $employee['name'] }} <span class="text-muted" data-display-case-exact>({{ $manNumber }})</span></h2>
                        <p class="small text-muted mb-0">{{ collect([$employee['job_title'], $employee['functional_section']])->filter()->join(' · ') }}</p>
                    </div>
                </div>
                @if ($notice)
                    <p class="card-body text-muted mb-0" role="status">{{ $notice }}</p>
                @elseif ($assignments === [])
                    <p class="card-body text-muted mb-0" role="status">{{ __('No workflow roles are configured for this position.') }}</p>
                @else
                    <p class="card-body small text-muted mb-0">{{ __('A role can have multiple holders. This lookup does not select an approver or change any workflow.') }}</p>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 app-register__table">
                            <caption class="sr-only">{{ $ui->label('Configured workflow roles') }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">{{ $ui->label('Workflow role') }}</th>
                                    <th scope="col">{{ $ui->label('Position ID') }}</th>
                                    <th scope="col">{{ $ui->label('Active holder') }}</th>
                                    <th scope="col">{{ $ui->label('Job title') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($assignments as $assignment)
                                    <tr>
                                        <th scope="row">{{ $assignment['role_name'] }}</th>
                                        <td data-display-case-exact>{{ $assignment['position_id'] ?? '—' }}</td>
                                        <td>{{ $assignment['has_holder'] ? ($assignment['holder_name'] ?? __('Name not recorded')) : __('No active holder found') }}</td>
                                        <td>{{ $assignment['holder_job_title'] ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @elseif ($notice)
            <div class="alert alert-warning" role="status">{{ $notice }}</div>
        @endif
        </div>
    </div>
