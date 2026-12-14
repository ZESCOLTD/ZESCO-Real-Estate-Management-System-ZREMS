<?php

namespace App\Livewire\Configurations\WorkflowTest;

use App\Models\WorkflowDefinition;
use App\Services\WorkflowDryRun;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Index extends Component
{
    public $workflow_id = '';
    public $man_no = '';

    #[Locked]
    public ?string $workflowName = null;

    #[Locked]
    public array $steps = [];

    #[Locked]
    public ?string $reference = null;

    public function boot(): void
    {
        Gate::authorize('configuration.manage');
    }

    public function run(WorkflowDryRun $dryRun): void
    {
        abort_unless(Schema::hasTable('workflow_definition_roles'), 503, __('The workflow role configuration migration must be applied first.'));
        $this->reset('workflowName', 'steps', 'reference');
        $input = $this->validate([
            'workflow_id' => ['required', 'integer'],
            'man_no' => ['required', 'string', 'max:30', 'regex:/\A[a-z0-9-]+\z/i'],
        ], [], ['workflow_id' => __('workflow definition'), 'man_no' => __('applicant Man Number')]);

        $workflow = WorkflowDefinition::findOrFail($input['workflow_id']);
        $manNumber = strtoupper($input['man_no']);
        $steps = $dryRun->run($workflow, $manNumber);
        $reference = (string) Str::uuid();

        Log::channel('workflow-tests')->info('Workflow test completed', [
            'reference' => $reference,
            'workflow_id' => $workflow->id,
            'steps' => $steps->map(fn (array $step): array => [
                'order' => $step['order'], 'status' => $step['status'], 'candidate_count' => count($step['candidates']),
            ])->all(),
        ]);

        $this->man_no = $manNumber;
        $this->workflowName = $workflow->name;
        $this->steps = $steps->all();
        $this->reference = $reference;
    }

    public function render(): View
    {
        return view('livewire.configurations.workflow-test.index', [
            'workflows' => WorkflowDefinition::query()->orderBy('name')->orderBy('id')->get(['id', 'name', 'module', 'is_active']),
            'available' => Schema::hasTable('workflow_definition_roles'),
        ])->layout('layouts.master');
    }
}
