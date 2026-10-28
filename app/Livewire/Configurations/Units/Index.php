<?php

namespace App\Livewire\Configurations\Units;

use App\Models\Unit;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Index extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public bool $isActive = true;

    public function mount(): void
    {
        $this->authorize('configuration_units.view');
    }

    public function edit(int $id): void
    {
        $this->authorize('configuration_units.update');
        $unit = Unit::query()->findOrFail($id);

        $this->editingId = $unit->id;
        $this->name = $unit->name;
        $this->description = $unit->description ?? '';
        $this->isActive = $unit->is_active;
        $this->resetValidation();
    }

    public function resetForm(): void
    {
        $this->authorize('configuration_units.view');
        $this->editingId = null;
        $this->name = '';
        $this->description = '';
        $this->isActive = true;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorize($this->editingId === null
            ? 'configuration_units.create'
            : 'configuration_units.update');

        $this->name = trim($this->name);
        $this->description = trim($this->description);
        $this->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('units', 'name')->ignore($this->editingId),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'isActive' => ['boolean'],
        ]);

        $attributes = [
            'name' => $this->name,
            'description' => $this->description ?: null,
            'is_active' => $this->isActive,
        ];

        if ($this->editingId === null) {
            Unit::query()->create($attributes);
        } else {
            Unit::query()->findOrFail($this->editingId)->update($attributes);
        }

        session()->flash('success', 'Unit saved.');
        $this->resetForm();
    }

    public function render()
    {
        return view('livewire.configurations.units.index', [
            'units' => Unit::query()->orderBy('name')->get(),
        ])->layout('layouts.master', ['title' => 'Units of Measure']);
    }
}
