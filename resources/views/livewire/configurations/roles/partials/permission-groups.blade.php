@forelse ($permissionGroups as $module => $group)
    <fieldset class="roles-workspace__permission-group">
        <legend>{{ \Illuminate\Support\Str::headline($module) }}</legend>
        <div class="roles-workspace__permission-grid">
            @foreach ($group as $permission)
                <label class="roles-workspace__permission">
                    <input type="checkbox" value="{{ $permission->name }}"
                           @if ($editable)
                               wire:model="selectedPermissions"
                           @else
                               disabled @checked($grantedPermissions->has($permission->name))
                           @endif>
                    {{ \Illuminate\Support\Str::headline(str_replace('.', ' ', \Illuminate\Support\Str::after($permission->name, '.'))) }}
                </label>
            @endforeach
        </div>
    </fieldset>
@empty
    <p class="text-muted mb-0">No permissions are available.</p>
@endforelse
