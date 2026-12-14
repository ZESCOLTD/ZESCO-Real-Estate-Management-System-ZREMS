<?php

namespace App\Livewire\Configurations\Workflows\WorkflowDefinition;

use App\Models\WorkflowDefinition;
use App\Services\WorkflowRoleLookup;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use PDOException;

class DefinitionRoles extends Component
{
    public WorkflowDefinition $workflow;

    public array $selectedRoles = [];

    public ?int $savedStep = null;

    public string $applicantManNumber = '';

    #[Locked]
    public array $previewRows = [];

    public function mount(): void
    {
        $this->authorizeManagement();

        if ($this->storageAvailable) {
            $this->selectedRoles = $this->savedRoles()->all();
        }
    }

    #[Computed]
    public function storageAvailable(): bool
    {
        return Schema::hasTable('workflow_definition_roles');
    }

    #[Computed]
    public function catalog(): ?Collection
    {
        try {
            return app(WorkflowRoleLookup::class)->roleCatalog();
        } catch (PDOException $exception) {
            Log::warning('Workflow definition role configuration could not read the PHRIS catalog.', ['code' => $exception->getCode()]);

            return null;
        }
    }

    public function saveRole(int $stepId): void
    {
        $this->authorizeManagement();
        abort_unless($this->storageAvailable, 503);
        abort_unless($this->workflow->steps()->whereKey($stepId)->exists(), 404);
        $this->savedStep = null;
        $field = "selectedRoles.{$stepId}";
        $validated = $this->validate([$field => ['nullable', 'string', 'max:60']], [], [$field => __('PHRIS role')]);
        $roleId = data_get($validated, $field);

        if (filled($roleId)) {
            $catalog = $this->catalog;
            if ($catalog === null || ! $catalog->contains(fn (object $role): bool => (string) $role->id === $roleId)) {
                throw ValidationException::withMessages([
                    $field => $catalog === null ? __('The PHRIS role list is unavailable. Try again later.') : __('Select a valid PHRIS role.'),
                ]);
            }

            DB::table('workflow_definition_roles')->upsert([
                ['workflow_step_id' => $stepId, 'phris_role_id' => $roleId],
            ], ['workflow_step_id'], ['phris_role_id']);
        } else {
            DB::table('workflow_definition_roles')->where('workflow_step_id', $stepId)->delete();
        }

        $this->savedStep = $stepId;
        $this->reset('previewRows');
    }

    public function updatedApplicantManNumber(): void
    {
        $this->reset('previewRows');
        $this->resetValidation('applicantManNumber');
    }

    public function previewRoles(WorkflowRoleLookup $lookup): void
    {
        $this->authorizeManagement();
        abort_unless($this->storageAvailable, 503);
        $this->reset('previewRows');
        $this->applicantManNumber = trim($this->applicantManNumber);
        $this->validate([
            'applicantManNumber' => ['required', 'string', 'max:30', 'regex:/\A[a-z0-9-]+\z/i'],
        ], [], ['applicantManNumber' => __('applicant Man Number')]);

        $roles = $this->savedRoles();
        $assignments = collect();

        if ($roles->isNotEmpty()) {
            try {
                $employees = $lookup->employees(strtoupper($this->applicantManNumber));
                $position = $employees->count() === 1 ? $employees->first()->fsp_id : null;

                if ($position === null) {
                    throw ValidationException::withMessages([
                        'applicantManNumber' => __('This Man Number must match exactly one active employee with a recorded position.'),
                    ]);
                }

                $assignments = $lookup->assignments((string) $position, $roles->unique()->values()->all())->groupBy('role_id');
            } catch (PDOException $exception) {
                Log::warning('Workflow role preview could not read the HR reporting source.', ['code' => $exception->getCode()]);

                throw ValidationException::withMessages([
                    'applicantManNumber' => __('The PHRIS preview is unavailable. Try again later.'),
                ]);
            }
        }

        $this->previewRows = $this->workflow->steps()->pluck('id')->mapWithKeys(function ($stepId) use ($roles, $assignments): array {
            $roleId = $roles->get($stepId);
            $holders = $assignments->get($roleId, collect())->whereNotNull('holder_number')->unique('holder_number');

            return [$stepId => [
                'role_id' => $roleId,
                'holders' => $holders->map(fn (object $holder): string => $holder->holder_name ?? __('Name not recorded'))->values()->all(),
            ]];
        })->all();
    }

    private function savedRoles(): Collection
    {
        return DB::table('workflow_definition_roles')
            ->whereIn('workflow_step_id', $this->workflow->steps()->reorder()->select('id'))
            ->pluck('phris_role_id', 'workflow_step_id');
    }

    public function render(): View
    {
        $this->authorizeManagement();

        return view('livewire.configurations.workflows.workflow-definitions.definition-roles', [
            'steps' => $this->storageAvailable ? $this->workflow->steps()->get() : collect(),
        ]);
    }

    private function authorizeManagement(): void
    {
        abort_unless(Gate::any([
            'configuration.manage', 'configuration_workflow_definitions.manage', 'configuration_workflow_definitions.update',
        ]), 403);
    }
}
