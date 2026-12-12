@inject('ui', 'App\Support\UiTypography')

<div class="app-register app-register--three-metrics roles-workspace">
    <x-slot name="title">{{ $ui->label('Roles & permissions') }}</x-slot>

    @push('custom-styles')
        <link href="{{ asset('assets-dashboard/css/app-register.css') }}" rel="stylesheet">
        <link href="{{ asset('assets-dashboard/css/roles-workspace.css') }}" rel="stylesheet">
    @endpush

    <x-page-header
        :title="$ui->label('Roles & permissions')"
        description="Manage system roles and the permissions they grant."
        :breadcrumbs="[['label' => 'Dashboard', 'href' => route('dashboard')]]"
    >
        <x-slot name="actions">
            <button type="button" class="btn app-register__button app-register__button--primary"
                    wire:click="create" wire:loading.attr="disabled" wire:target="create">
                <i class="fas fa-plus mr-1" aria-hidden="true"></i> {{ $ui->label('New role') }}
            </button>
        </x-slot>
    </x-page-header>

    @if (session()->has('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <dl class="app-register__metrics">
        @foreach ([
            ['Total roles', $totalRoles, 'fa-user-shield'],
            ['Permissions', $permissions->count(), 'fa-key'],
            ['Users assigned', $assignedUsersCount, 'fa-users'],
        ] as [$label, $count, $icon])
            <div class="app-register__metric">
                <dt>{{ $ui->label($label) }} <i class="fas {{ $icon }} app-register__metric-icon" aria-hidden="true"></i></dt>
                <dd>{{ $count }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="roles-workspace__layout">
        <section class="card app-register__surface" aria-labelledby="roles-register-title">
            <div class="card-header app-register__toolbar">
                <h2 id="roles-register-title">{{ $ui->label('Roles register') }}</h2>

                <div class="app-register__filters">
                    <label class="app-register__search mb-0">
                        <span class="sr-only">Search roles</span>
                        <i class="fas fa-search" aria-hidden="true"></i>
                        <input type="search" class="form-control" placeholder="Search roles..."
                               wire:model.live.debounce.500ms="search">
                    </label>

                    <label class="mb-0">
                        <span class="sr-only">Roles per page</span>
                        <select class="custom-select" wire:model.live="perPage">
                            @foreach ([10, 25, 50, 100] as $size)
                                <option value="{{ $size }}">{{ $size }} per page</option>
                            @endforeach
                        </select>
                    </label>

                    <span wire:loading wire:target="search, perPage, selectRole, showMembers" role="status">
                        <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                        <span class="sr-only">Updating roles</span>
                    </span>
                </div>
            </div>

            <ul class="roles-workspace__list list-unstyled mb-0">
                @forelse ($roles as $role)
                    <li class="roles-workspace__role {{ $activeRole?->is($role) ? 'is-selected' : '' }}"
                        wire:key="role-{{ $role->id }}">
                        <button type="button" class="roles-workspace__select"
                                wire:click="selectRole({{ $role->id }})"
                                aria-controls="role-permissions"
                                aria-pressed="{{ $activeRole?->is($role) ? 'true' : 'false' }}">
                            {{ $role->name }}
                        </button>
                        @can('configuration.manage')
                            <button type="button" class="roles-workspace__count"
                                    wire:click="showMembers({{ $role->id }})"
                                    data-members-role="{{ $role->id }}"
                                    wire:loading.attr="disabled" wire:target="showMembers"
                                    aria-haspopup="dialog" aria-controls="role-members"
                                    aria-label="View {{ $role->users_count }} users assigned to {{ $role->name }}">
                                ({{ $role->users_count }})
                            </button>
                        @else
                            <span class="roles-workspace__count">({{ $role->users_count }})</span>
                        @endcan
                    </li>
                @empty
                    <li class="text-muted px-3 py-4">
                        @if (filled($search))
                            No roles match your search.
                        @else
                            No roles yet. Select {{ $ui->label('New role') }} to get started.
                        @endif
                    </li>
                @endforelse
            </ul>

            <div class="card-footer app-register__footer">
                <small class="text-muted">
                    @if ($roles->count())
                        Showing {{ $roles->firstItem() }}&ndash;{{ $roles->lastItem() }} of {{ $roles->total() }} roles
                    @else
                        {{ $roles->total() }} roles
                    @endif
                </small>
                @if ($roles->hasPages())
                    {{ $roles->links('livewire::simple-bootstrap') }}
                @endif
            </div>
        </section>

        <section class="card app-register__surface" id="role-permissions" aria-labelledby="role-permissions-title">
            <div class="card-header app-register__toolbar">
                <div>
                    <h2 id="role-permissions-title" aria-live="polite">
                        {{ $activeRole ? 'Permissions for '.$activeRole->name : $ui->label('Role permissions') }}
                    </h2>
                    @if ($activeRole)
                        <p class="small text-muted mb-0">{{ $grantedPermissions->count() }} of {{ $permissions->count() }} permissions granted</p>
                    @endif
                </div>
                @if ($activeRole)
                    <div class="app-register__filters">
                        <button type="button" class="btn btn-sm app-register__button"
                                wire:click="edit({{ $activeRole->id }})">
                            <i class="fas fa-pencil-alt mr-1" aria-hidden="true"></i> {{ $ui->label('Edit role') }}
                        </button>
                        <button type="button" class="btn btn-sm app-register__button text-danger"
                                wire:click="delete({{ $activeRole->id }})"
                                wire:confirm="Delete this role?">
                            Delete
                        </button>
                    </div>
                @endif
            </div>

            <div class="card-body">
                @if ($activeRole)
                    <p class="small text-muted">Checked permissions are granted to this role. Select {{ $ui->label('Edit role') }} to make changes.</p>
                    <div wire:key="role-permission-preview-{{ $activeRole->id }}">
                        @include('livewire.configurations.roles.partials.permission-groups', ['editable' => false])
                    </div>
                @else
                    <p class="text-muted mb-0">Select a role to view its permissions.</p>
                @endif
            </div>
        </section>
    </div>

    @include('livewire.configurations.roles.partials.role-modal')
    @include('livewire.configurations.roles.partials.members-modal')
</div>

@script
<script>
    const modal = $($wire.$el.querySelector('#role-editor'));
    const membersModal = $($wire.$el.querySelector('#role-members'));

    $wire.on('show-create-modal', () => modal.modal('show'));
    $wire.on('show-edit-modal', () => modal.modal('show'));
    $wire.on('close-modal', () => modal.modal('hide'));
    $wire.on('show-role-members', () => membersModal.modal('show'));
    membersModal.on('hidden.bs.modal', () => {
        const trigger = $wire.$el.querySelector(`[data-members-role="${$wire.membersRoleId}"]`);
        trigger?.focus();
        $wire.closeMembers();
    });
</script>
@endscript
