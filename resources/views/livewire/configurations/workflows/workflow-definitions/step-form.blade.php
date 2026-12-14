<form class="card-body border-bottom" wire:submit="saveStep" aria-labelledby="workflow-step-editor-title">
    <h3 id="workflow-step-editor-title" tabindex="-1" class="h6">{{ $ui->label($stepId === null ? 'Add approval step' : 'Edit approval step') }}</h3>
    <div class="form-row">
        @foreach (['step_order' => 'Step order', 'step_name' => 'Step name', 'step_code' => 'Step code', 'approver_type' => 'Approver type', 'approver_value' => 'Approver value'] as $field => $label)
            @php
                $key = 'step.'.$field;
                $isRolePicker = $field === 'approver_value' && ($step['approver_type'] ?? null) === 'role';
            @endphp
            <div wire:key="workflow-step-field-{{ $field }}-{{ $isRolePicker ? 'role' : 'standard' }}"
                 class="form-group col-md-{{ in_array($field, ['approver_type', 'approver_value'], true) ? '6' : '4' }}">
                <label for="workflow-step-{{ $field }}">{{ $ui->label($isRolePicker ? 'ZREMS access role' : $label) }}</label>
                @if ($field === 'approver_type')
                    <select id="workflow-step-{{ $field }}" wire:model.live="{{ $key }}" class="custom-select @error($key) is-invalid @enderror" required
                            @error($key) aria-invalid="true" aria-describedby="workflow-step-error-{{ $field }}" @enderror>
                        <option value="">{{ $ui->label('Select an approver type') }}</option>
                        @if (filled($step['approver_type'] ?? null) && ! isset($this::APPROVER_TYPES[$step['approver_type']]))
                            <option value="{{ $step['approver_type'] }}">{{ $step['approver_type'] }}</option>
                        @endif
                        @foreach ($this::APPROVER_TYPES as $value => $type)
                            <option value="{{ $value }}">{{ $ui->label($type) }}</option>
                        @endforeach
                    </select>
                @elseif ($isRolePicker)
                    @php $selectedRole = $step['approver_value'] ?? null; @endphp
                    <label for="workflow-step-access-role-search" class="sr-only">{{ $ui->label('Search access roles') }}</label>
                    <input id="workflow-step-access-role-search" type="search" class="form-control mb-2" maxlength="255"
                           wire:model.live.debounce.250ms="accessRoleSearch" placeholder="{{ __('Search access roles...') }}"
                           aria-controls="workflow-step-approver_value">
                    <select id="workflow-step-{{ $field }}" wire:model="{{ $key }}" class="custom-select @error($key) is-invalid @enderror"
                            aria-describedby="workflow-step-role-status @error($key) workflow-step-error-{{ $field }} @enderror"
                            @error($key) aria-invalid="true" @enderror>
                        <option value="">{{ $ui->label('Select an access role') }}</option>
                        @if (filled($selectedRole) && ! $matchingAccessRoles->containsStrict($selectedRole))
                            <option value="{{ $selectedRole }}">
                                {{ $selectedRole }}@unless ($accessRoles->containsStrict($selectedRole)) ({{ __('Unavailable') }})@endunless
                            </option>
                        @endif
                        @foreach ($matchingAccessRoles as $role)
                            <option value="{{ $role }}">{{ $role }}</option>
                        @endforeach
                    </select>
                    <small id="workflow-step-role-status" class="form-text text-muted" role="status">
                        @if ($matchingAccessRoles->isEmpty())
                            {{ trim($accessRoleSearch) === '' ? __('No ZREMS access roles are available.') : __('No access roles match your search.') }}
                        @endif
                    </small>
                @else
                    <input id="workflow-step-{{ $field }}" type="{{ $field === 'step_order' ? 'number' : 'text' }}" wire:model="{{ $key }}"
                           class="form-control @error($key) is-invalid @enderror"
                           @if ($field === 'step_order') min="1" @else maxlength="255" @endif
                           @required(in_array($field, ['step_order', 'step_name'], true))
                           @error($key) aria-invalid="true" aria-describedby="workflow-step-error-{{ $field }}" @enderror>
                @endif
                @error($key)<div class="invalid-feedback" id="workflow-step-error-{{ $field }}">{{ $message }}</div>@enderror
            </div>
        @endforeach
    </div>
    <fieldset class="app-register__filters mb-3">
        <legend class="h6">{{ $ui->label('Step settings') }}</legend>
        @foreach (['allow_approve' => 'Allow approval', 'allow_reject' => 'Allow rejection', 'allow_revert' => 'Allow return', 'comment_required' => 'Require a comment', 'is_active' => 'Active step'] as $field => $label)
            <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="workflow-step-{{ $field }}" wire:model="step.{{ $field }}">
                <label class="custom-control-label" for="workflow-step-{{ $field }}">{{ $ui->label($label) }}</label>
            </div>
        @endforeach
    </fieldset>
    <div class="app-register__filters">
        <button type="submit" class="btn app-register__button app-register__button--primary" wire:loading.attr="disabled" wire:target="saveStep">{{ $ui->label('Save step') }}</button>
        <button type="button" class="btn app-register__button" wire:click="cancelStep" wire:loading.attr="disabled" wire:target="saveStep">{{ $ui->label('Cancel step edit') }}</button>
    </div>
</form>
