<?php

namespace App\Livewire\Configurations\Workflows\WorkflowDefinition;

use App\Models\Role;
use App\Models\WorkflowDefinition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public const APPROVER_TYPES = [
        'user' => 'User',
        'role' => 'Access role',
        'job_title' => 'Job title',
        'department_head' => 'Department head',
        'reporting_manager' => 'Reporting manager',
    ];

    public string $search = '';

    #[Locked]
    public ?int $workflowId = null;

    #[Locked]
    public ?int $stepId = null;

    #[Locked]
    public bool $editingStep = false;

    public array $details = [];

    public array $step = [];

    public string $accessRoleSearch = '';

    public string $notice = '';

    public function mount(?int $id = null): void
    {
        if ($id !== null) {
            $this->loadWorkflow($id);
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function createWorkflow(): void
    {
        $this->authorizeConfiguration('create');
        $this->clearWorkspace();
        $this->details = ['name' => '', 'module' => '', 'description' => '', 'is_active' => true, 'is_default' => false];
        $this->dispatch('workflow-workspace-open');
    }

    public function openWorkflow(int $id): void
    {
        $this->loadWorkflow($id);
        $this->dispatch('workflow-workspace-open');
    }

    private function loadWorkflow(int $id): void
    {
        $workflow = WorkflowDefinition::findOrFail($id);
        $this->clearWorkspace();
        $this->workflowId = $id;
        $this->details = $workflow->only(['name', 'module', 'description', 'is_active', 'is_default']);
    }

    public function saveWorkflow(): void
    {
        $creating = $this->workflowId === null;
        $this->authorizeConfiguration($creating ? 'create' : 'update');
        $validated = $this->validate([
            'details.name' => ['required', 'string', 'max:255'],
            'details.module' => ['required', 'string', 'max:255'],
            'details.description' => ['nullable', 'string'],
            'details.is_active' => ['required', 'boolean'],
            'details.is_default' => ['required', 'boolean'],
        ]);

        if ($creating) {
            $workflow = WorkflowDefinition::create($validated['details'] + ['created_by' => auth()->id()]);
            $this->workflowId = (int) $workflow->id;
            $this->resetPage();
        } else {
            $this->workflow()->update($validated['details']);
        }

        $this->notice = __('Workflow details saved.');
    }

    public function deleteWorkflow(): void
    {
        $this->authorizeConfiguration('delete');
        $this->workflow()->delete();
        $this->clearWorkspace();
        $this->resetPage();
        session()->flash('success', __('Workflow deleted.'));
        $this->dispatch('workflow-workspace-close');
    }

    public function addStep(): void
    {
        $this->authorizeConfiguration('update');
        $this->cancelStep();
        $this->editingStep = true;
        $this->step = [
            'step_order' => ((int) $this->workflow()->steps()->max('step_order')) + 1,
            'step_name' => '', 'step_code' => '', 'approver_type' => '', 'approver_value' => '',
            'allow_approve' => true, 'allow_reject' => true, 'allow_revert' => true,
            'comment_required' => true, 'is_active' => true,
        ];
        $this->dispatch('workflow-step-editor-open');
    }

    public function editStep(int $id): void
    {
        $this->authorizeConfiguration('update');
        $step = $this->workflow()->steps()->findOrFail($id);
        $this->cancelStep();
        $this->stepId = $id;
        $this->editingStep = true;
        $this->step = $step->only([
            'step_order', 'step_name', 'step_code', 'approver_type', 'approver_value',
            'allow_approve', 'allow_reject', 'allow_revert', 'comment_required', 'is_active',
        ]);
        $this->dispatch('workflow-step-editor-open');
    }

    public function updatedStep(mixed $value, string $key): void
    {
        if ($key === 'approver_type') {
            $this->step['approver_value'] = '';
            $this->reset('accessRoleSearch');
            $this->resetValidation('step.approver_value');
        }
    }

    public function saveStep(): void
    {
        $this->authorizeConfiguration('update');
        abort_unless($this->editingStep, 404);
        $workflow = $this->workflow();
        $existing = $this->stepId === null ? null : $workflow->steps()->findOrFail($this->stepId);
        $order = Rule::unique('workflow_steps', 'step_order')->where('workflow_definition_id', $workflow->id);
        if ($existing) {
            $order->ignore($existing->id);
        }
        $types = array_keys(self::APPROVER_TYPES);
        if ($existing?->approver_type !== null) {
            $types[] = $existing->approver_type;
        }
        $accessRole = ($this->step['approver_type'] ?? null) === 'role';
        $unchangedAccessRole = $existing?->approver_type === 'role'
            && $existing->approver_value === ($this->step['approver_value'] ?? null);

        $validated = $this->validate([
            'step.step_order' => ['required', 'integer', 'min:1', $order],
            'step.step_name' => ['required', 'string', 'max:255'],
            'step.step_code' => ['nullable', 'string', 'max:255'],
            'step.approver_type' => ['required', 'string', Rule::in($types)],
            'step.approver_value' => $accessRole && ! $unchangedAccessRole
                ? ['required', 'string', 'max:255', Rule::exists(Role::class, 'name')->where('guard_name', 'web')]
                : ['nullable', 'string', 'max:255'],
            'step.allow_approve' => ['required', 'boolean'],
            'step.allow_reject' => ['required', 'boolean'],
            'step.allow_revert' => ['required', 'boolean'],
            'step.comment_required' => ['required', 'boolean'],
            'step.is_active' => ['required', 'boolean'],
        ], [], $accessRole ? ['step.approver_value' => __('access role')] : []);

        if ($existing) {
            $existing->update($validated['step']);
        } else {
            $workflow->steps()->create($validated['step']);
        }

        $this->cancelStep();
        $this->notice = __('Workflow step saved.');
    }

    public function deleteStep(int $id): void
    {
        $this->authorizeConfiguration('update');
        $this->workflow()->steps()->findOrFail($id)->delete();
        if ($this->stepId === $id) {
            $this->cancelStep();
        }
        $this->notice = __('Workflow step deleted.');
    }

    public function cancelStep(): void
    {
        $this->reset(['stepId', 'editingStep', 'step', 'accessRoleSearch']);
        foreach ($this->getErrorBag()->keys() as $key) {
            if (str_starts_with($key, 'step.')) {
                $this->resetValidation($key);
            }
        }
    }

    private function clearWorkspace(): void
    {
        $this->reset(['workflowId', 'details', 'notice']);
        $this->cancelStep();
        $this->resetValidation();
    }

    private function workflow(): WorkflowDefinition
    {
        return WorkflowDefinition::findOrFail($this->workflowId);
    }

    public function canConfigure(string $action): bool
    {
        return Gate::any([
            'configuration.manage', 'configuration_workflow_definitions.manage', "configuration_workflow_definitions.{$action}",
        ]);
    }

    private function authorizeConfiguration(string $action): void
    {
        abort_unless($this->canConfigure($action), 403);
    }

    public function render()
    {
        $workflows = WorkflowDefinition::query()->with('creator')->withCount('steps')
            ->when(filled($this->search), function (Builder $query): void {
                $query->where(fn (Builder $matches) => $matches
                    ->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('module', 'like', '%'.$this->search.'%'));
            })
            ->latest()->orderByDesc('id')->paginate(10);

        $accessRoles = $this->editingStep && ($this->step['approver_type'] ?? null) === 'role' && $this->canConfigure('update')
            ? Role::query()->where('guard_name', 'web')->orderBy('name')->pluck('name')
            : collect();
        $query = trim($this->accessRoleSearch);

        return view('livewire.configurations.workflows.workflow-definitions.index', [
            'workflows' => $workflows,
            'selectedWorkflow' => $this->workflowId === null ? null : $this->workflow()->load(['steps', 'creator']),
            'accessRoles' => $accessRoles,
            'matchingAccessRoles' => $query === '' ? $accessRoles : $accessRoles->filter(
                fn (string $name): bool => Str::contains($name, $query, ignoreCase: true),
            ),
        ])->layout('layouts.master');
    }
}
