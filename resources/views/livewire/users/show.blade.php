@inject('ui', 'App\Support\UiTypography')

<div class="app-register user-details">
    <x-slot name="title">{{ $user->name }} | {{ $ui->label('User management') }}</x-slot>

    @push('custom-styles')
        <link href="{{ asset('assets-dashboard/css/app-register.css') }}" rel="stylesheet">
        <link href="{{ asset('assets-dashboard/css/user-details.css') }}" rel="stylesheet">
    @endpush

    @php
        $lastSeen = $user->lastSeen();
        $now = now();
        $presence = match (true) {
            $lastSeen?->gt($now->copy()->subMinutes(5)) => 'Online',
            $lastSeen?->gte($now->copy()->subMinutes(10)) => 'Idle',
            default => 'Offline',
        };
        $roleNames = $user->roles->pluck('name')->join(', ');
        $status = $user->is_banned ? 'Banned' : 'Active';
        $tabs = [
            'overview' => ['Overview', 'fa-user', [
                'Full name' => $user->name,
                'Email' => $user->email,
                'Man number' => $user->man_no,
                'Phone' => $user->mobile_no,
            ]],
            'work' => ['Work info', 'fa-briefcase', [
                'Directorate' => $user->directorate,
                'Job title' => $user->job_title,
                'Department' => $user->department,
                'Station' => $user->station,
            ]],
            'activity' => ['Activity', 'fa-clock', [
                'Last seen' => $lastSeen?->format('d M Y H:i') ?? 'Never',
                'Account created' => $user->created_at?->format('d M Y H:i'),
                'Account status' => $status,
            ]],
        ];
    @endphp

    <x-page-header
        :title="$user->name"
        description="Review this user's account, work information, and activity."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'href' => route('dashboard')],
            ['label' => $ui->label('User management'), 'href' => route('users.index')],
        ]"
    >
        <x-slot name="actions">
            <a href="{{ route('users.index') }}" class="btn app-register__button">
                <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> {{ $ui->label('Back to users') }}
            </a>
            <a href="{{ route('users.edit', $user) }}" class="btn app-register__button app-register__button--primary">
                <i class="fas fa-pencil-alt mr-1" aria-hidden="true"></i> {{ $ui->label('Edit user') }}
            </a>
        </x-slot>
    </x-page-header>

    <section class="card app-register__surface user-details__identity" aria-label="Profile">
        <div class="position-relative">
            @if ($user->avatar)
                <img src="{{ asset('storage/'.$user->avatar) }}" class="app-register__avatar user-details__avatar" alt="">
            @else
                <div class="app-register__avatar user-details__avatar" aria-hidden="true">
                    {{ Str::upper(Str::substr($user->name, 0, 2)) }}
                </div>
            @endif
            <span class="user-status-dot {{ strtolower($presence) }}" aria-hidden="true"></span>
        </div>
        <div class="user-details__identity-copy">
            <span class="user-details__eyebrow">{{ $ui->label('User profile') }}</span>
            <h2 class="user-details__profile-name">{{ $user->name }}</h2>
            @if ($user->job_title || $user->directorate)
                <div>{{ collect([$user->job_title, $user->directorate])->filter()->join(' · ') }}</div>
            @endif
            <div class="text-muted" @if ($user->email) data-display-case-exact @endif>{{ $user->email ?: 'No email on record' }}</div>
            <div class="user-details__badges">
                <span class="app-register__status @if ($user->is_banned) app-register__status--banned @endif">{{ $status }}</span>
                <span class="small text-muted">{{ $presence }}</span>
            </div>
        </div>
    </section>

    <dl class="app-register__metrics user-details__metrics">
        @foreach ([
            ['Joined', $user->created_at?->format('d M Y') ?? 'Not recorded', 'fa-calendar-alt'],
            ['Last seen', $lastSeen?->diffForHumans() ?? 'Never', 'fa-clock'],
        ] as [$label, $value, $icon])
            <div class="app-register__metric user-details__metric">
                <dt>{{ $ui->label($label) }} <i class="fas {{ $icon }} app-register__metric-icon" aria-hidden="true"></i></dt>
                <dd>{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="user-details__layout">
    <section class="card app-register__surface user-details__access" aria-labelledby="user-access-title">
        <div class="card-header app-register__toolbar">
            <h2 id="user-access-title"><i class="fas fa-user-shield mr-1" aria-hidden="true"></i> {{ $ui->label('Access roles') }}</h2>
        </div>
        <div class="card-body">
            @if (session()->has('role-assigned'))
                <p class="alert alert-success py-2" role="status">{{ session('role-assigned') }}</p>
            @endif

            @if ($roleNames)
                <ul class="user-details__roles list-unstyled" aria-label="Assigned roles">
                    @foreach ($user->roles->sortBy('name') as $role)
                        <li>{{ $role->name }}</li>
                    @endforeach
                </ul>
            @else
                <p class="text-muted mb-0">{{ $user->role?->name ?? 'No role assigned' }}</p>
            @endif

            @if ($canAssignRoles)
                @if ($assignableRoles->isNotEmpty())
                    <form wire:submit="assignRole" class="mt-3">
                        <label for="user-role-to-assign">{{ $ui->label('Add a role') }}</label>
                        <select id="user-role-to-assign" class="custom-select @error('roleToAssign') is-invalid @enderror"
                                wire:model="roleToAssign" required
                                aria-describedby="user-role-hint @error('roleToAssign') user-role-error @enderror">
                            <option value="">{{ $ui->label('Select a role') }}</option>
                            @foreach ($assignableRoles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                        @error('roleToAssign')
                            <p id="user-role-error" class="invalid-feedback" role="alert">{{ $message }}</p>
                        @enderror
                        <p id="user-role-hint" class="small text-muted mt-2 mb-2">Existing roles will be kept.</p>
                        <button type="submit" class="btn btn-sm app-register__button app-register__button--primary">
                            <i class="fas fa-plus mr-1" aria-hidden="true"></i> {{ $ui->label('Assign role') }}
                        </button>
                    </form>
                @else
                    <p class="small text-muted mt-3 mb-0">No additional roles are available to assign.</p>
                @endif
            @endif
        </div>
    </section>

    <section class="card app-register__surface" aria-label="User information">
        <ul class="nav user-details__tabs" role="tablist" aria-label="User detail sections">
            @foreach ($tabs as $key => [$label, $icon])
                <li role="presentation">
                    <button type="button" class="user-details__tab @if ($loop->first) active @endif"
                            data-toggle="tab" data-target="#user-{{ $key }}" role="tab"
                            id="user-tab-{{ $key }}" aria-controls="user-{{ $key }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                        <i class="fas {{ $icon }} mr-1" aria-hidden="true"></i> {{ $ui->label($label) }}
                    </button>
                </li>
            @endforeach
        </ul>
        <div class="card-body tab-content">
            @foreach ($tabs as $key => [$label, $icon, $fields])
                <section class="tab-pane fade @if ($loop->first) show active @endif" id="user-{{ $key }}"
                         role="tabpanel" aria-labelledby="user-tab-{{ $key }}">
                    <dl class="user-details__fields">
                        @foreach ($fields as $field => $value)
                            <div>
                                <dt>{{ $ui->label($field) }}</dt>
                                <dd @if (filled($value) && in_array($field, ['Email', 'Man number', 'Phone', 'Last seen', 'Account created'], true)) data-display-case-exact @endif>{{ filled($value) ? $value : 'Not recorded' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </div>
    </section>
    </div>
</div>
