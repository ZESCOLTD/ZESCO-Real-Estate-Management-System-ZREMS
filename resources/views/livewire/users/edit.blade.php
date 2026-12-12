@inject('ui', 'App\Support\UiTypography')

<div class="app-register user-details user-edit">
    <x-slot name="title">{{ $ui->label('Edit user') }} | {{ $ui->label('User management') }}</x-slot>

    @push('custom-styles')
        <link href="{{ asset('assets-dashboard/css/app-register.css') }}" rel="stylesheet">
        <link href="{{ asset('assets-dashboard/css/user-details.css') }}" rel="stylesheet">
    @endpush

    <x-page-header
        :title="$ui->label('Edit user')"
        :description="'Update the profile, work information, and account settings for '.$user->name.'.'"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'href' => route('dashboard')],
            ['label' => $ui->label('User management'), 'href' => route('users.index')],
            ['label' => $user->name, 'href' => route('users.show', $user)],
        ]"
    >
        <x-slot name="actions">
            <a href="{{ route('users.show', $user) }}" class="btn app-register__button">
                <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> {{ $ui->label('Back to profile') }}
            </a>
        </x-slot>
    </x-page-header>

    <section class="card app-register__surface user-details__identity" aria-label="Profile summary">
        @if ($user->avatar)
            <img src="{{ asset('storage/'.$user->avatar) }}" class="app-register__avatar user-details__avatar" alt="">
        @else
            <div class="app-register__avatar user-details__avatar" aria-hidden="true">
                {{ Str::upper(Str::substr($user->name, 0, 2)) }}
            </div>
        @endif
        <div class="user-details__identity-copy">
            <span class="user-details__eyebrow">{{ $ui->label('User profile') }}</span>
            <h2 class="user-details__profile-name">{{ $user->name }}</h2>
            <div class="user-details__badges">
                <span class="app-register__status @if ($user->is_banned) app-register__status--banned @endif">
                    {{ $user->is_banned ? 'Banned' : 'Active' }}
                </span>
            </div>
        </div>
    </section>

    <form wire:submit="update">
        @if ($errors->any())
            <p class="alert alert-danger" role="alert">Review the highlighted fields before saving.</p>
        @endif

        @foreach ([
            'profile' => ['Personal information', 'fa-user', [
                'name' => ['Full name', 'text', 'name', true],
                'email' => ['Email', 'email', 'email', true],
                'mobile_no' => ['Phone', 'tel', 'tel', false],
                'man_no' => ['Man number', 'text', 'off', false],
            ]],
            'work' => ['Work information', 'fa-briefcase', [
                'directorate' => ['Directorate', 'text', 'off', false],
                'job_title' => ['Job title', 'text', 'organization-title', false],
                'section' => ['Functional section', 'text', 'off', false],
                'station' => ['Station', 'text', 'off', false],
            ]],
        ] as $sectionKey => [$heading, $icon, $fields])
            <section class="card app-register__surface" aria-labelledby="edit-user-{{ $sectionKey }}">
                <div class="card-header app-register__toolbar">
                    <h2 id="edit-user-{{ $sectionKey }}"><i class="fas {{ $icon }} mr-1" aria-hidden="true"></i> {{ $ui->label($heading) }}</h2>
                </div>
                <div class="card-body user-details__fields">
                    @foreach ($fields as $field => [$label, $type, $autocomplete, $required])
                        <div>
                            <label for="edit-user-{{ $field }}">{{ $ui->label($label) }}</label>
                            <input id="edit-user-{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}"
                                   class="form-control @error($field) is-invalid @enderror" wire:model="{{ $field }}"
                                   @if ($required) required @endif
                                   @error($field) aria-invalid="true" aria-describedby="edit-user-error-{{ $field }}" @enderror>
                            @error($field)
                                <div class="invalid-feedback" id="edit-user-error-{{ $field }}">{{ $message }}</div>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <section class="card app-register__surface" aria-labelledby="edit-user-account">
            <div class="card-header app-register__toolbar">
                <h2 id="edit-user-account"><i class="fas fa-lock mr-1" aria-hidden="true"></i> {{ $ui->label('Account settings') }}</h2>
            </div>
            <div class="card-body user-details__fields">
                <div>
                    <label for="edit-user-role">Role</label>
                    <select id="edit-user-role" class="custom-select @error('role_id') is-invalid @enderror"
                            wire:model="role_id" aria-describedby="edit-user-role-hint @error('role_id') edit-user-role-error @enderror"
                            @error('role_id') aria-invalid="true" @enderror>
                        <option value="">{{ $ui->label('Leave roles unchanged') }}</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                    @error('role_id')
                        <div class="invalid-feedback" id="edit-user-role-error">{{ $message }}</div>
                    @enderror
                    <p class="small text-muted mt-2 mb-0" id="edit-user-role-hint">
                        Other assigned roles are kept. To add a role instead, use {{ $ui->label('Access roles') }} on the profile.
                    </p>
                </div>
                <div>
                    <label for="edit-user-password">{{ $ui->label('New password') }} <span class="text-muted font-weight-normal">(optional)</span></label>
                    <input id="edit-user-password" type="password" autocomplete="new-password"
                           class="form-control @error('password') is-invalid @enderror" wire:model="password"
                           aria-describedby="edit-user-password-hint @error('password') edit-user-password-error @enderror"
                           @error('password') aria-invalid="true" @enderror>
                    @error('password')
                        <div class="invalid-feedback" id="edit-user-password-error">{{ $message }}</div>
                    @enderror
                    <p class="small text-muted mt-2 mb-0" id="edit-user-password-hint">Leave blank to keep the current password.</p>
                </div>
            </div>
        </section>

        <div class="user-edit__actions app-register__filters">
            <a href="{{ route('users.show', $user) }}" class="btn app-register__button">Cancel</a>
            <button type="submit" class="btn app-register__button app-register__button--primary"
                    wire:loading.attr="disabled" wire:target="update">
                <span wire:loading.remove wire:target="update"><i class="fas fa-save mr-1" aria-hidden="true"></i> {{ $ui->label('Save changes') }}</span>
                <span wire:loading wire:target="update"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Saving...</span>
            </button>
        </div>
    </form>
</div>
