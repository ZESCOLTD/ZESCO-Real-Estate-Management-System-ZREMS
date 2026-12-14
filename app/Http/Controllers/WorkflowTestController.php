<?php

namespace App\Http\Controllers;

use App\Models\WorkflowDefinition;
use App\Services\WorkflowDryRun;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class WorkflowTestController extends Controller
{
    public function index(): Response
    {
        return $this->page();
    }

    public function run(Request $request, WorkflowDryRun $dryRun): Response
    {
        abort_unless(Schema::hasTable('workflow_definition_roles'), 503, __('The workflow role configuration migration must be applied first.'));
        $input = $request->validate([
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

        return $this->page(compact('workflow', 'steps', 'reference', 'manNumber'));
    }

    private function page(array $result = []): Response
    {
        return response()->view('configurations.workflow-test', $result + [
            'workflows' => WorkflowDefinition::query()->orderBy('name')->orderBy('id')->get(['id', 'name', 'module', 'is_active']),
            'workflow' => null, 'manNumber' => '', 'steps' => collect(), 'reference' => null,
            'available' => Schema::hasTable('workflow_definition_roles'),
        ])->header('Cache-Control', 'private, no-store');
    }
}
