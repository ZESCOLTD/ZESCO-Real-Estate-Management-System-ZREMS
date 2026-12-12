<div wire:ignore.self class="modal fade" id="workflow-workspace" tabindex="-1" role="dialog"
     aria-labelledby="workflow-workspace-title" data-open-on-load="{{ request()->routeIs('configurations.workflows.workflow_definitions.show') ? 'true' : 'false' }}">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 id="workflow-workspace-title" tabindex="-1" class="modal-title h5">
                        {{ $selectedWorkflow?->name ?? $ui->label('New workflow') }}
                    </h2>
                    <p class="small text-muted mb-0">{{ __('Manage the definition, approval steps, and role mappings in one place.') }}</p>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                @if ($notice !== '')
                    <p class="alert alert-success py-2" role="status">{{ $notice }}</p>
                @endif

                @if ($details !== [])
                    <section class="card app-register__surface" aria-labelledby="workflow-details-title">
                        <div class="card-header app-register__toolbar">
                            <h2 id="workflow-details-title">{{ $ui->label('Workflow details') }}</h2>
                        </div>
                        <form class="card-body" wire:submit="saveWorkflow">
                            <fieldset @disabled(! $this->canConfigure($selectedWorkflow ? 'update' : 'create'))>
                                <legend class="sr-only">{{ $ui->label('Workflow details') }}</legend>
                                <div class="form-row">
                                    @foreach (['name' => 'Workflow name', 'module' => 'Module', 'description' => 'Description'] as $field => $label)
                                        @php $key = 'details.'.$field; @endphp
                                        <div class="form-group {{ $field === 'description' ? 'col-12' : 'col-md-6' }}">
                                            <label for="workflow-details-{{ $field }}">{{ $ui->label($label) }}</label>
                                            @if ($field === 'description')
                                                <textarea id="workflow-details-{{ $field }}" rows="2" wire:model="{{ $key }}"
                                                          class="form-control @error($key) is-invalid @enderror"
                                                          @error($key) aria-invalid="true" aria-describedby="workflow-details-error-{{ $field }}" @enderror></textarea>
                                            @else
                                                <input id="workflow-details-{{ $field }}" type="text" wire:model="{{ $key }}"
                                                       class="form-control @error($key) is-invalid @enderror" maxlength="255" required
                                                       @error($key) aria-invalid="true" aria-describedby="workflow-details-error-{{ $field }}" @enderror>
                                            @endif
                                            @error($key)<div class="invalid-feedback" id="workflow-details-error-{{ $field }}">{{ $message }}</div>@enderror
                                        </div>
                                    @endforeach
                                </div>
                                <div class="app-register__filters">
                                    @foreach (['is_active' => 'Active workflow', 'is_default' => 'Default workflow'] as $field => $label)
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="workflow-details-{{ $field }}" wire:model="details.{{ $field }}">
                                            <label class="custom-control-label" for="workflow-details-{{ $field }}">{{ $ui->label($label) }}</label>
                                        </div>
                                    @endforeach
                                    @if ($this->canConfigure($selectedWorkflow ? 'update' : 'create'))
                                        <button type="submit" class="btn app-register__button app-register__button--primary ml-md-auto"
                                                wire:loading.attr="disabled" wire:target="saveWorkflow">
                                            {{ $ui->label($selectedWorkflow ? 'Save details' : 'Create workflow') }}
                                        </button>
                                    @endif
                                </div>
                            </fieldset>
                            @if ($selectedWorkflow)
                                <p class="small text-muted mb-0 mt-3">
                                    {{ $ui->label('Created by') }}: {{ $selectedWorkflow->creator?->name ?? __('System') }}
                                    &middot; {{ $selectedWorkflow->created_at?->format('d M Y') }}
                                </p>
                            @endif
                        </form>
                    </section>
                @endif

                @if ($selectedWorkflow)
                    <section class="card app-register__surface" aria-labelledby="workflow-steps-title">
                        <div class="card-header app-register__toolbar">
                            <h2 id="workflow-steps-title">{{ $ui->label('Approval steps') }}</h2>
                            @if ($this->canConfigure('update'))
                                <button type="button" class="btn app-register__button" wire:click="addStep"
                                        wire:loading.attr="disabled" wire:target="addStep, editStep, saveStep">
                                    <i class="fas fa-plus mr-1" aria-hidden="true"></i> {{ $ui->label('Add step') }}
                                </button>
                            @endif
                        </div>

                        @if ($editingStep && $this->canConfigure('update'))
                            @include('livewire.configurations.workflows.workflow-definitions.step-form')
                        @endif

                        <div class="table-responsive">
                            <table class="table app-register__table mb-0" aria-labelledby="workflow-steps-title">
                                <thead>
                                    <tr>
                                        @foreach (['Order', 'Step', 'Current approver setting', 'Status', 'Actions'] as $heading)
                                            <th scope="col">{{ $ui->label($heading) }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($selectedWorkflow->steps as $item)
                                        <tr wire:key="workflow-workspace-step-{{ $item->id }}">
                                            <td>{{ $item->step_order }}</td>
                                            <th scope="row">
                                                {{ $item->step_name }}
                                                @if ($item->step_code)<small class="d-block text-muted">{{ $item->step_code }}</small>@endif
                                            </th>
                                            <td>
                                                {{ isset($this::APPROVER_TYPES[$item->approver_type]) ? $ui->label($this::APPROVER_TYPES[$item->approver_type]) : $item->approver_type }}
                                                @if (filled($item->approver_value))<small class="d-block text-muted">{{ $item->approver_value }}</small>@endif
                                            </td>
                                            <td>
                                                <span class="app-register__status @unless ($item->is_active) app-register__status--banned @endunless">
                                                    {{ $ui->label($item->is_active ? 'Active' : 'Inactive') }}
                                                </span>
                                            </td>
                                            <td class="text-nowrap">
                                                @if ($this->canConfigure('update'))
                                                    <button type="button" class="btn btn-sm app-register__button" wire:click="editStep({{ $item->id }})"
                                                            wire:loading.attr="disabled" wire:target="editStep, saveStep, deleteStep"
                                                            aria-label="{{ __('Edit step: :name', ['name' => $item->step_name]) }}">{{ $ui->label('Edit') }}</button>
                                                    <button type="button" class="btn btn-sm app-register__button text-danger" wire:click="deleteStep({{ $item->id }})"
                                                            wire:loading.attr="disabled" wire:target="editStep, saveStep, deleteStep"
                                                            aria-label="{{ __('Delete step: :name', ['name' => $item->step_name]) }}"
                                                            wire:confirm="{{ __('Delete this step and its configured PHRIS role mapping?') }}">{{ $ui->label('Delete') }}</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center text-muted py-3">{{ __('No approval steps configured.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    @if ($this->canConfigure('update'))
                        <livewire:configurations.workflows.workflow-definition.definition-roles
                            :workflow="$selectedWorkflow"
                            :key="'definition-roles-'.$selectedWorkflow->id.'-'.hash('sha256', $selectedWorkflow->steps->toJson())" />
                    @endif
                @elseif ($details !== [])
                    <p class="text-muted mb-0">{{ __('Create the workflow to add approval steps and PHRIS roles here.') }}</p>
                @endif
            </div>

            <div class="modal-footer">
                @if ($selectedWorkflow && $this->canConfigure('delete'))
                    <button type="button" class="btn app-register__button text-danger mr-auto" wire:click="deleteWorkflow"
                            wire:loading.attr="disabled" wire:target="deleteWorkflow"
                            wire:confirm="{{ __('Delete this workflow definition?') }}">{{ $ui->label('Delete workflow') }}</button>
                @endif
                <button type="button" class="btn app-register__button" data-dismiss="modal">{{ $ui->label('Close') }}</button>
            </div>
        </div>
    </div>
</div>
