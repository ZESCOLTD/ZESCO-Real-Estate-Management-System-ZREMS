@inject('ui', 'App\Support\UiTypography')

@push('custom-styles')
    <link href="{{ asset('assets-dashboard/css/app-register.css') }}" rel="stylesheet">
@endpush

    <div class="app-register">
        <x-slot name="title">{{ $ui->label('Workflow test') }}</x-slot>
        <x-page-header
            :title="$ui->label('Workflow test')"
            :description="__('Run a simulation to see who would approve each step for an applicant.')"
            :breadcrumbs="[['label' => $ui->label('Dashboard'), 'href' => route('dashboard')]]"
        />

        <section class="card app-register__surface" aria-labelledby="workflow-test-title">
            <div class="card-header app-register__toolbar">
                <h2 id="workflow-test-title">{{ $ui->label('Test a workflow') }}</h2>
            </div>
            <form class="card-body" wire:submit="run">
                <p class="text-muted">{{ __('This is a dry run. It does not create a request, assign approvers, or send notifications.') }}</p>
                @if (! $available)
                    <p class="alert alert-warning" role="status">{{ __('Apply the workflow definition roles migration to enable testing.') }}</p>
                @endif
                <div class="form-row">
                    <div class="form-group col-md-7">
                        <label for="workflow-test-definition">{{ $ui->label('Workflow definition') }}</label>
                        <x-searchable-livewire-select id="workflow-test-definition" model="workflow_id" required aria-describedby="workflow-test-definition-error">
                            <option value="">{{ $ui->label('Select a workflow') }}</option>
                            @foreach ($workflows as $definition)
                                <option value="{{ $definition->id }}">
                                    {{ $definition->name }} ({{ $definition->module }})@unless ($definition->is_active) — {{ $ui->label('Inactive') }}@endunless
                                </option>
                            @endforeach
                        </x-searchable-livewire-select>
                        <div class="small text-danger" id="workflow-test-definition-error" aria-live="polite">{{ $errors->first('workflow_id') }}</div>
                    </div>
                    <div class="form-group col-md-5">
                        <label for="workflow-test-applicant">{{ $ui->label('Applicant Man Number') }}</label>
                        <input id="workflow-test-applicant" type="text" wire:model="man_no" class="form-control @error('man_no') is-invalid @enderror"
                               maxlength="30" autocomplete="off" required
                               @error('man_no') aria-invalid="true" aria-describedby="workflow-test-applicant-error" @enderror>
                        @error('man_no')<div class="invalid-feedback" id="workflow-test-applicant-error">{{ $message }}</div>@enderror
                    </div>
                </div>
                <button type="submit" class="btn app-register__button app-register__button--primary" @disabled(! $available || $workflows->isEmpty())>
                    <span wire:loading.remove wire:target="run">{{ $ui->label('Run test') }}</span>
                    <span wire:loading wire:target="run" role="status">{{ __('Running test…') }}</span>
                </button>
            </form>
        </section>

        @if ($workflowName !== null)
            <section class="card app-register__surface" aria-labelledby="workflow-test-results">
                <div class="card-header app-register__toolbar">
                    <div>
                        <h2 id="workflow-test-results">{{ $workflowName }}</h2>
                        <p class="small text-muted mb-0">{{ __('Test log reference: :reference', ['reference' => $reference]) }}</p>
                    </div>
                </div>
                @if ($steps === [])
                    <p class="card-body text-muted mb-0">{{ __('This definition has no active steps to test.') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table app-register__table mb-0" aria-labelledby="workflow-test-results">
                            <thead>
                                <tr>
                                    @foreach (['Order', 'Step', 'Approver source', 'Candidates', 'Result'] as $heading)
                                        <th scope="col">{{ $ui->label($heading) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($steps as $step)
                                    <tr>
                                        <td>{{ $step['order'] }}</td>
                                        <th scope="row">{{ $step['step'] }}</th>
                                        <td>{{ $step['source'] }}</td>
                                        <td>
                                            @forelse ($step['candidates'] as $candidate)
                                                <div>{{ $candidate['name'] }}
                                                    @if ($candidate['note'])<small class="text-muted d-block">{{ $candidate['note'] }}</small>@endif
                                                </div>
                                            @empty
                                                {{ __('None') }}
                                            @endforelse
                                        </td>
                                        <td>{{ $step['status'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </div>
