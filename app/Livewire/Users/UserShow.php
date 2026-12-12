<?php

namespace App\Livewire\Users;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

class UserShow extends Component
{
    public User $user;

    public ?int $roleToAssign = null;

    public function mount(User $user)
    {
        $this->user = $user;
    }

    public function assignRole(): void
    {
        $actor = auth()->user();
        abort_unless($this->canAssignRoles($actor), 403);

        $available = $this->assignableRoles($actor)->keyBy('id');
        $validated = $this->validate([
            'roleToAssign' => ['required', 'integer', Rule::in($available->keys()->all())],
        ], [], ['roleToAssign' => __('role')]);

        $this->user->assignRole($available->get($validated['roleToAssign']));
        $this->reset('roleToAssign');
        session()->flash('role-assigned', __('Role assigned successfully.'));
    }

    protected function canAssignRoles(?User $actor): bool
    {
        return $actor !== null && ! $actor->is($this->user)
            && Gate::forUser($actor)->check(['users.update', 'configuration.manage']);
    }

    protected function assignableRoles(User $actor): Collection
    {
        $isSuperAdmin = $actor->hasRole('Super Administrator');
        $permissions = $isSuperAdmin ? collect() : $actor->getAllPermissions()->modelKeys();
        $assigned = $this->user->roles()->pluck('roles.id')->all();

        return Role::query()
            ->where('guard_name', 'web')
            ->whereNotIn('id', $assigned)
            ->with('permissions')
            ->orderBy('name')
            ->get()
            ->filter(fn (Role $role) => $isSuperAdmin || (
                $role->name !== 'Super Administrator'
                && collect($role->permissions->modelKeys())->diff($permissions)->isEmpty()
            ));
    }

    public function render()
    {
        $actor = auth()->user();
        $canAssignRoles = $this->canAssignRoles($actor);

        return view('livewire.users.show', [
            'canAssignRoles' => $canAssignRoles,
            'assignableRoles' => $canAssignRoles ? $this->assignableRoles($actor) : collect(),
        ])->layout('layouts.master');
    }
}
