@php
    $editing = $roleId !== null;
    $submitAction = $editing ? 'update' : 'save';
@endphp

<div class="modal fade" id="role-editor" tabindex="-1" role="dialog"
     aria-labelledby="role-editor-title" aria-describedby="role-editor-description" wire:ignore.self>
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <form class="modal-content" wire:submit="{{ $submitAction }}">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title h5" id="role-editor-title">{{ $ui->label($editing ? 'Edit role' : 'New role') }}</h2>
                    <p class="small text-muted mb-0" id="role-editor-description">
                        {{ $editing ? 'Update the role name and permissions.' : 'Name the role and choose which permissions it grants.' }}
                    </p>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div class="form-group">
                    <label for="role-name">{{ $ui->label('Role name') }}</label>
                    <input type="text" id="role-name" class="form-control @error('name') is-invalid @enderror"
                           placeholder="e.g. Branch Manager" wire:model="name"
                           @error('name') aria-invalid="true" aria-describedby="role-name-error" @enderror>
                    @error('name')
                        <div class="invalid-feedback" id="role-name-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="app-register__filters justify-content-between mb-3">
                    <h3 class="h6 mb-0">Permissions</h3>
                    <div class="app-register__filters">
                        <button type="button" class="btn btn-sm app-register__button" wire:click="selectAllPermissions"
                                wire:loading.attr="disabled" wire:target="selectAllPermissions, clearPermissions, save, update">
                            {{ $ui->label('Select all') }}
                        </button>
                        <button type="button" class="btn btn-sm app-register__button" wire:click="clearPermissions"
                                wire:loading.attr="disabled" wire:target="selectAllPermissions, clearPermissions, save, update">
                            {{ $ui->label('Clear selection') }}
                        </button>
                    </div>
                </div>

                @include('livewire.configurations.roles.partials.permission-groups', ['editable' => true])

                @error('selectedPermissions')
                    <div class="text-danger" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <div class="modal-footer">
                <button type="button" class="btn app-register__button" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn app-register__button app-register__button--primary"
                        wire:loading.attr="disabled" wire:target="save, update, selectAllPermissions, clearPermissions">
                    <span wire:loading.remove wire:target="{{ $submitAction }}">{{ $ui->label($editing ? 'Update role' : 'Save role') }}</span>
                    <span wire:loading wire:target="{{ $submitAction }}">
                        <span class="spinner-border spinner-border-sm mr-1" aria-hidden="true"></span> Saving...
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>
