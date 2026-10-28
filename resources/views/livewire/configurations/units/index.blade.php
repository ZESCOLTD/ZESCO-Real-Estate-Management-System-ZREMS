<div>
    <x-slot name="title">Units of Measure</x-slot>
    <x-slot name="pageHeader">Units of Measure</x-slot>

    <div class="container-fluid">
        <div class="mb-4">
            <h5 class="mb-0 font-weight-bold">Unit Configuration</h5>
            <small class="text-muted">Manage the units available for itemised project cost estimates.</small>
        </div>

        @if(session()->has('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        <div class="row">
            @canany(['configuration_units.create', 'configuration_units.update'])
                @if($editingId !== null || auth()->user()?->can('configuration_units.create'))
                    <div class="col-lg-4 mb-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white"><strong>{{ $editingId ? 'Edit Unit' : 'Add Unit' }}</strong></div>
                            <div class="card-body">
                                <form wire:submit.prevent="save">
                                    <div class="form-group">
                                        <label for="cost-unit-name">Unit name</label>
                                        <input id="cost-unit-name" type="text" class="form-control" wire:model="name" placeholder="e.g. m², day, lump sum">
                                        @error('name') <small class="text-danger">{{ $message }}</small> @enderror
                                    </div>
                                    <div class="form-group">
                                        <label for="cost-unit-description">Description (optional)</label>
                                        <input id="cost-unit-description" type="text" class="form-control" wire:model="description" placeholder="What this unit measures">
                                        @error('description') <small class="text-danger">{{ $message }}</small> @enderror
                                    </div>
                                    <div class="form-check mb-3">
                                        <input id="cost-unit-active" type="checkbox" class="form-check-input" wire:model="isActive">
                                        <label for="cost-unit-active" class="form-check-label">Available for new estimates</label>
                                    </div>
                                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">{{ $editingId ? 'Update Unit' : 'Add Unit' }}</button>
                                    @if($editingId)
                                        <button type="button" class="btn btn-outline-secondary" wire:click="resetForm">Cancel</button>
                                    @endif
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            @endcanany

            <div class="{{ auth()->user()?->can('configuration_units.create') || auth()->user()?->can('configuration_units.update') ? 'col-lg-8' : 'col-12' }} mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white"><strong>Units</strong></div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light"><tr><th>Name</th><th>Description</th><th>Availability</th>@can('configuration_units.update')<th>Action</th>@endcan</tr></thead>
                            <tbody>
                                @forelse($units as $unit)
                                    <tr wire:key="cost-unit-{{ $unit->id }}">
                                        <td>{{ $unit->name }}</td>
                                        <td>{{ $unit->description ?: '—' }}</td>
                                        <td><span class="badge {{ $unit->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $unit->is_active ? 'Available' : 'Inactive' }}</span></td>
                                        @can('configuration_units.update')<td><button type="button" class="btn btn-sm btn-warning" wire:click="edit({{ $unit->id }})">Edit</button></td>@endcan
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">No units configured yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
