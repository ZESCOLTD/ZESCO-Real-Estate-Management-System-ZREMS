@inject('ui', 'App\Support\UiTypography')

@push('custom-styles')
    <link href="{{ asset('assets-dashboard/css/app-register.css') }}" rel="stylesheet">
@endpush

<section class="app-register card app-register__surface" aria-labelledby="workflow-definition-roles-title">
    <div class="card-header app-register__toolbar">
        <div>
            <h2 id="workflow-definition-roles-title">{{ $ui->label('Workflow definition roles') }}</h2>
            <p class="small text-muted mb-0">{{ __('Plan PHRIS roles in the existing step order. These settings do not change who approves live requests.') }}</p>
        </div>
    </div>

    @if (! $this->storageAvailable)
        <p class="card-body text-muted mb-0" role="status">{{ __('Role configuration is unavailable until the workflow definition roles migration is applied.') }}</p>
    @elseif ($steps->isEmpty())
        <p class="card-body text-muted mb-0">{{ __('Add approval steps before configuring roles.') }}</p>
    @else
        @php $catalog = $this->catalog; @endphp
        @if ($catalog === null || $catalog->isEmpty())
            <p class="card-body text-muted mb-0" role="status">{{ __('No PHRIS roles can be selected right now.') }}</p>
        @endif

        <form class="card-body border-bottom" wire:submit="previewRoles">
            <label for="workflow-role-preview-applicant">{{ $ui->label('Applicant Man Number') }}</label>
            <div class="app-register__filters">
                <input id="workflow-role-preview-applicant" type="text" class="form-control w-auto @error('applicantManNumber') is-invalid @enderror"
                       wire:model.live.debounce.350ms="applicantManNumber" maxlength="30" autocomplete="off" required
                       aria-describedby="workflow-role-preview-help @error('applicantManNumber') workflow-role-preview-error @enderror"
                       @error('applicantManNumber') aria-invalid="true" @enderror>
                <button type="submit" class="btn app-register__button" wire:loading.attr="disabled" wire:target="previewRoles, saveRole">
                    <span wire:loading wire:target="previewRoles" class="spinner-border spinner-border-sm mr-1" aria-hidden="true"></span>
                    {{ $ui->label('Preview role holders') }}
                </button>
            </div>
            <p id="workflow-role-preview-help" class="small text-muted mb-0 mt-2">{{ __('The preview uses saved PHRIS roles only. A blank mapping leaves the current approver setting in place.') }}</p>
            @error('applicantManNumber')
                <p id="workflow-role-preview-error" class="small text-danger mb-0 mt-2" role="alert">{{ $message }}</p>
            @enderror
        </form>

        <div class="table-responsive">
            <table class="table app-register__table mb-0" aria-labelledby="workflow-definition-roles-title">
                <thead>
                    <tr>
                        <th scope="col">{{ $ui->label('Order') }}</th>
                        <th scope="col">{{ $ui->label('Step') }}</th>
                        <th scope="col">{{ $ui->label('PHRIS role') }}</th>
                        @if ($previewRows !== [])
                            <th scope="col">{{ $ui->label('Applicant preview') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($steps as $step)
                        @php
                            $field = 'selectedRoles.'.$step->id;
                            $currentRole = $selectedRoles[$step->id] ?? null;
                        @endphp
                        <tr wire:key="definition-role-step-{{ $step->id }}">
                            <td>{{ $step->step_order }}</td>
                            <th scope="row">{{ $step->step_name }}</th>
                            <td>
                                <form wire:submit="saveRole({{ $step->id }})">
                                    <label class="sr-only" for="definition-role-{{ $step->id }}">{{ __('PHRIS role for :step', ['step' => $step->step_name]) }}</label>
                                    <div class="app-register__filters">
                                        <select id="definition-role-{{ $step->id }}" class="custom-select w-auto @error($field) is-invalid @enderror"
                                                wire:model="{{ $field }}"
                                                @error($field) aria-invalid="true" aria-describedby="definition-role-error-{{ $step->id }}" @enderror>
                                            <option value="">{{ $ui->label('No role') }}</option>
                                            @if ($currentRole && ! $catalog?->contains(fn ($role) => (string) $role->id === $currentRole))
                                                <option value="{{ $currentRole }}" disabled>{{ __('Unavailable role (ID: :id)', ['id' => $currentRole]) }}</option>
                                            @endif
                                            @foreach ($catalog ?? [] as $role)
                                                <option value="{{ $role->id }}">{{ $role->name }} ({{ $role->id }})</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn app-register__button app-register__button--primary"
                                                wire:loading.attr="disabled" wire:target="saveRole, previewRoles">
                                            {{ $ui->label('Save role') }}
                                        </button>
                                    </div>
                                    @error($field)
                                        <p class="text-danger small mb-0" id="definition-role-error-{{ $step->id }}" role="alert">{{ $message }}</p>
                                    @enderror
                                    @if ($savedStep === (int) $step->id)
                                        <p class="text-success small mb-0" role="status">{{ __('Role configuration saved.') }}</p>
                                    @endif
                                </form>
                            </td>
                            @if ($previewRows !== [])
                                @php $preview = $previewRows[$step->id] ?? null; @endphp
                                <td>
                                    @if (! $preview || $preview['role_id'] === null)
                                        <span class="text-muted">{{ __('No saved PHRIS role; uses the current approver setting.') }}</span>
                                    @elseif ($preview['holders'] === [])
                                        <span class="text-muted">{{ __('No active holder found for this applicant.') }}</span>
                                    @else
                                        <ul class="pl-3 mb-0">
                                            @foreach ($preview['holders'] as $holder)
                                                <li>{{ $holder }}</li>
                                            @endforeach
                                        </ul>
                                        @if (count($preview['holders']) > 1)
                                            <small class="text-muted">{{ __('Multiple holders found; none selected.') }}</small>
                                        @endif
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
