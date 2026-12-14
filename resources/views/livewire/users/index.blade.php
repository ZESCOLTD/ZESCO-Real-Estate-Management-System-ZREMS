@inject('ui', 'App\Support\UiTypography')

<div class="app-register">
    <x-slot name="title">{{ $ui->label('User management') }}</x-slot>
    @push('custom-styles')
        <link href="{{ asset('assets-dashboard/css/app-register.css') }}" rel="stylesheet">
    @endpush

    <x-page-header
        :title="$ui->label('User management')"
        description="Manage user access and synchronize staff records from PHRIS."
        :breadcrumbs="[['label' => 'Dashboard', 'href' => route('dashboard')]]"
    >
        <x-slot name="actions">
            <button type="button" class="btn app-register__button"
                    wire:click="startFullSync" wire:loading.attr="disabled" wire:target="startFullSync">
                <span wire:loading.remove wire:target="startFullSync">
                    <i class="fas fa-sync-alt mr-1" aria-hidden="true"></i> {{ $ui->label('Sync PHRIS users') }}
                </span>
                <span wire:loading wire:target="startFullSync">
                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Starting...
                </span>
            </button>

            <button type="button" class="btn app-register__button app-register__button--primary"
                    data-toggle="modal" data-target="#userModal">
                <i class="fas fa-plus mr-1" aria-hidden="true"></i> {{ $ui->label('New user') }}
            </button>
        </x-slot>
    </x-page-header>

    <dl class="app-register__metrics">
        @foreach ([
            ['Total users', $totalUsers, "+{$newUsersThisMonth} this month", 'fa-users'],
            ['Active users', $activeUsers, "{$activePercentage}%", 'fa-user-check'],
            ['Admins', $adminUsers, 'Privileged', 'fa-user-shield'],
            ['Banned', $bannedUsers, 'Restricted', 'fa-user-lock'],
        ] as [$label, $value, $detail, $icon])
            <div class="app-register__metric">
                <dt>{{ $ui->label($label) }} <i class="fas {{ $icon }} app-register__metric-icon" aria-hidden="true"></i></dt>
                <dd>{{ $value }} <small>{{ $detail }}</small></dd>
            </div>
        @endforeach
    </dl>

    <div>
        @if($syncRunning)

            <div wire:poll.2s="refreshSyncProgress"
                 class="card app-register__surface mb-3">

                <div class="card-body">

                    <div class="d-flex justify-content-between mb-2">

                        <strong>
                            <i class="fas fa-sync-alt fa-spin mr-1" aria-hidden="true"></i>
                            {{ __('Synchronizing users from PHRIS') }}
                        </strong>

                        <span>
                    {{ $syncedUsers }} / {{ $totalSyncUsers }}
                </span>

                    </div>

                    <div class="progress" style="height: 20px;">

                        <div class="progress-bar app-register__progress"
                             role="progressbar"
                             aria-label="Synchronizing users from PHRIS"
                             aria-valuenow="{{ $syncPercentage }}" aria-valuemin="0" aria-valuemax="100"
                             style="width: {{ $syncPercentage }}%">

                            {{ $syncPercentage }}%

                        </div>

                    </div>

                </div>

            </div>

        @endif
        <section class="card app-register__surface" aria-labelledby="users-register-title">
            <div class="card-header app-register__toolbar">
                <h2 id="users-register-title">{{ $ui->label('Users register') }}</h2>

                <div class="app-register__filters">
                    <label class="app-register__search mb-0">
                        <span class="sr-only">Search users</span>
                        <i class="fas fa-search" aria-hidden="true"></i>
                        <input id="users-search" type="search" class="form-control" placeholder="Search users..."
                               wire:model.live.debounce.300ms="search">
                    </label>

                    <label class="mb-0">
                        <span class="sr-only">Filter by status</span>
                        <select class="custom-select" wire:model.live="statusFilter">
                            <option value="">{{ $ui->label('All statuses') }}</option>
                            <option value="active">Active</option>
                            <option value="inactive">Banned</option>
                        </select>
                    </label>

                    <span wire:loading wire:target="search, statusFilter" role="status">
                        <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                        <span class="sr-only">Updating users</span>
                    </span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover mb-0 app-register__table" aria-labelledby="users-register-title">

                    <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">User</th>
                        <th scope="col">Contact</th>
                        <th scope="col">Job</th>
                        <th scope="col">Directorate</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-center">Actions</th>
                    </tr>
                    </thead>

                    <tbody>

                    @forelse($users as $index => $user)

                        <tr wire:key="user-{{ $user->id }}">

                            <td>{{ $users->firstItem() + $index }}</td>

                            {{-- USER --}}
                            <td>
                                <div class="d-flex align-items-center">

                                    @if($user->avatar)
                                        <img src="{{ asset('storage/'.$user->avatar) }}"
                                             class="app-register__avatar mr-2" alt="">
                                    @else
                                        <div class="app-register__avatar mr-2" aria-hidden="true">
                                            {{ strtoupper(substr($user->name,0,2)) }}
                                        </div>
                                    @endif

                                    <div>
                                        <div class="app-register__name">{{ $user->name }}</div>
                                        <small class="text-muted" data-display-case-exact>{{ $user->man_no ?? '—' }}</small>
                                    </div>

                                </div>
                            </td>

                            <td>
                                <div data-display-case-exact>{{ $user->email }}</div>
                                <small class="text-muted" data-display-case-exact>{{ $user->mobile_no }}</small>
                            </td>

                            <td>{{ $user->job_title }}</td>

                            <td>{{ $user->directorate }}</td>

                            <td>
                                <span class="app-register__status {{ $user->is_banned ? 'app-register__status--banned' : '' }}">
                                    {{ $user->is_banned ? 'Banned' : 'Active' }}
                                </span>
                            </td>

                            <td class="text-center">

                                <div class="dropdown">

                                    <button type="button" class="btn btn-sm app-register__button dropdown-toggle"
                                            aria-label="Actions for {{ $user->name }}" aria-expanded="false"
                                            data-toggle="dropdown" data-boundary="viewport">
                                        Actions
                                    </button>

                                    <div class="dropdown-menu dropdown-menu-right">

                                        <a class="dropdown-item" href="{{ route('users.show',$user->id) }}">
                                            <i class="far fa-eye" aria-hidden="true"></i> View
                                        </a>

                                        <a class="dropdown-item" href="{{ route('users.edit',$user->id) }}">
                                            <i class="fas fa-pencil-alt" aria-hidden="true"></i> Edit
                                        </a>

                                        <button type="button" class="dropdown-item"
                                                wire:click="syncSingleUser({{ $user->id }})">

                                            <i class="fas fa-sync-alt" aria-hidden="true"></i> {{ $ui->label('Sync from PHRIS') }}

                                        </button>

                                        <div class="dropdown-divider"></div>

                                        <button type="button" class="dropdown-item text-danger"
                                                onclick="confirmDelete({{ $user->id }})">
                                            <i class="far fa-trash-alt" aria-hidden="true"></i> Delete
                                        </button>

                                    </div>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-users d-block mb-2" aria-hidden="true"></i>
                                No users found{{ $search || $statusFilter ? ' for the current filters.' : '.' }}
                            </td>
                        </tr>

                    @endforelse

                    </tbody>

                </table>

            </div>

            <div class="card-footer app-register__footer">
                <small class="text-muted">
                    @if ($users->count())
                        Showing {{ $users->firstItem() }}&ndash;{{ $users->lastItem() }} of {{ $users->total() }} users
                    @else
                        {{ $users->total() }} users
                    @endif
                </small>

                @if ($users->hasPages())
                    {{ $users->links() }}
                @endif
            </div>

        </section>

    </div>
    <!-- USER CREATE MODAL -->
    <div wire:ignore.self class="modal fade" id="userModal" tabindex="-1" role="dialog" aria-labelledby="user-modal-title">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content border-0">

                {{-- HEADER --}}
                <div class="modal-header">
                    <h5 class="modal-title" id="user-modal-title">
                        <i class="fas fa-user-plus mr-2" aria-hidden="true"></i>
                        {{ $ui->label('Add new user') }}
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                {{-- BODY --}}
                <div class="modal-body">

                    {{-- ALERTS --}}
                    @if (session()->has('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if (session()->has('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    <div class="row">

                        {{-- MAN NUMBER --}}
                        <div class="col-md-6 mb-3">
                            <label>{{ $ui->label('Man number') }}</label>
                            <div class="input-group">
                                <input type="text"
                                       class="form-control"
                                       wire:model.defer="modal_man_no"
                                       placeholder="Enter man number">

                                <div class="input-group-append">
                                    <button type="button" class="btn app-register__button"
                                            wire:click="fetchUserFromPhcms"
                                            wire:loading.attr="disabled">

                                    <span wire:loading.remove wire:target="fetchUserFromPhcms">
                                        Fetch
                                    </span>

                                        <span wire:loading wire:target="fetchUserFromPhcms">
                                        <span class="spinner-border spinner-border-sm"></span>
                                    </span>

                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- EMAIL --}}
                        <div class="col-md-6 mb-3">
                            <label>Email</label>
                            <input type="email"
                                   class="form-control"
                                   wire:model.defer="modal_email"
                                   readonly>
                        </div>

                        {{-- NAME --}}
                        <div class="col-md-6 mb-3">
                            <label>{{ $ui->label('Full name') }}</label>
                            <input type="text"
                                   class="form-control"
                                   wire:model.defer="modal_name"
                                   readonly>
                        </div>

                        {{-- JOB TITLE --}}
                        <div class="col-md-6 mb-3">
                            <label>{{ $ui->label('Job title') }}</label>
                            <input type="text"
                                   class="form-control"
                                   wire:model.defer="modal_job_title"
                                   readonly>
                        </div>

                        {{-- DIRECTORATE --}}
                        <div class="col-md-6 mb-3">
                            <label>Directorate</label>
                            <input type="text"
                                   class="form-control"
                                   wire:model.defer="modal_directorate"
                                   readonly>
                        </div>

                        {{-- AVATAR --}}
                        <div class="col-md-6 mb-3">
                            <label>Avatar</label>
                            <input type="file"
                                   class="form-control"
                                   wire:model="avatar">

                            {{-- PREVIEW --}}
                            @if ($avatar)
                                <div class="mt-2">
                                    <img src="{{ $avatar->temporaryUrl() }}"
                                         class="rounded"
                                         style="width:80px;height:80px;">
                                </div>
                            @endif
                        </div>

                    </div>

                </div>

                {{-- FOOTER --}}
                <div class="modal-footer">

                    <button type="button"
                            class="btn app-register__button"
                            data-dismiss="modal">
                        Cancel
                    </button>

                    <button type="button"
                            class="btn app-register__button app-register__button--primary"
                            wire:click="saveFromModal"
                            wire:loading.attr="disabled">

                    <span wire:loading.remove wire:target="saveFromModal">
                        <i class="fas fa-save mr-1"></i> {{ $ui->label('Save user') }}
                    </span>

                        <span wire:loading wire:target="saveFromModal">
                        <span class="spinner-border spinner-border-sm"></span>
                    </span>

                    </button>

                </div>

            </div>
        </div>
    </div>
</div>
