<?php

namespace App\Livewire\Configurations\Roles;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    /*
    |--------------------------------------------------------------------------
    | Filters
    |--------------------------------------------------------------------------
    */

    public $search = '';

    public $perPage = 10;

    #[Locked]
    public ?int $activeRoleId = null;

    #[Locked]
    public ?int $membersRoleId = null;

    /*
    |--------------------------------------------------------------------------
    | Form
    |--------------------------------------------------------------------------
    */

    public $roleId;

    public $name;

    public $selectedPermissions = [];

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    protected function rules()
    {
        return [

            'name' => 'required|max:255|unique:roles,name,' . $this->roleId,

            'selectedPermissions' => 'array',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function selectRole(Role $role): void
    {
        $this->activeRoleId = $role->id;
    }

    public function showMembers(Role $role): void
    {
        Gate::authorize('configuration.manage');

        $this->membersRoleId = $role->id;
        $this->resetPage('membersPage');
        $this->dispatch('show-role-members');
    }

    public function closeMembers(): void
    {
        $this->membersRoleId = null;
        $this->resetPage('membersPage');
    }

    public function resetForm()
    {
        $this->resetValidation();

        $this->reset([
            'roleId',
            'name',
            'selectedPermissions',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $this->resetForm();

        $this->dispatch('show-create-modal');
    }
    public function selectAllPermissions()
    {
        $this->selectedPermissions = Permission::pluck('name')->toArray();
    }

    public function clearPermissions()
    {
        $this->selectedPermissions = [];
    }
    public function save()
    {
        $this->validate();

        $role = Role::create([

            'name' => $this->name,

            'guard_name' => 'web',

        ]);

        $role->syncPermissions($this->selectedPermissions);

        $this->activeRoleId = $role->id;
        $this->reset('search');
        $this->resetPage();

        $this->dispatch('close-modal');

        session()->flash(
            'success',
            'Role created successfully.'
        );

        $this->resetForm();
    }

    /*
    |--------------------------------------------------------------------------
    | Edit
    |--------------------------------------------------------------------------
    */

    public function edit(Role $role)
    {
        $this->resetForm();

        $this->roleId = $role->id;

        $this->name = $role->name;

        $this->selectedPermissions = $role
            ->permissions
            ->pluck('name')
            ->toArray();

        $this->dispatch('show-edit-modal');
    }

    public function update()
    {
        $this->validate();

        $role = Role::findOrFail($this->roleId);

        $role->update([

            'name' => $this->name,

        ]);

        $role->syncPermissions($this->selectedPermissions);

        $this->dispatch('close-modal');

        session()->flash(
            'success',
            'Role updated successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Delete
    |--------------------------------------------------------------------------
    */

    public function delete($id)
    {
        Role::findOrFail($id)->delete();

        session()->flash(
            'success',
            'Role deleted successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Render
    |--------------------------------------------------------------------------
    */

    public function render()
    {
        $permissions = Permission::all();
        $roles = Role::withCount('users')
            ->when(filled($this->search), fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
            ->latest()
            ->orderByDesc('id')
            ->paginate($this->perPage);
        $activeRole = $roles->getCollection()->firstWhere('id', $this->activeRoleId) ?? $roles->first();
        $membersRole = $this->membersRoleId !== null && Gate::allows('configuration.manage')
            ? Role::find($this->membersRoleId)
            : null;
        $members = $membersRole?->users()
            ->orderBy('users.name')
            ->orderBy('users.id')
            ->paginate(15, ['users.id', 'users.name', 'users.email'], 'membersPage');

        return view('livewire.configurations.roles.index', [

            'roles' => $roles,
            'activeRole' => $activeRole,
            'grantedPermissions' => $activeRole?->permissions()->pluck('name')->flip() ?? collect(),
            'membersRole' => $membersRole,
            'members' => $members,
            'permissions' => $permissions,
            'totalRoles' => Role::count(),
            'assignedUsersCount' => User::has('roles')->count(),

            'permissionGroups' => $permissions
                ->groupBy(function ($permission) {

                    return explode('.', $permission->name)[0];

                }),

        ])->layout('layouts.master');
    }
}
