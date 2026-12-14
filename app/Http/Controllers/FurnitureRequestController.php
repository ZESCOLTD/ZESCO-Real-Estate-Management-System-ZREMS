<?php

namespace App\Http\Controllers;

use App\Models\DocumentType;
use App\Models\WorkflowDefinition;
use App\Services\WorkflowDryRun;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use PDOException;

class FurnitureRequestController extends Controller
{
    public function create(Request $request, WorkflowDryRun $dryRun): Response
    {
        $documentTypes = DocumentType::query()->orderBy('name')->get(['id', 'name']);
        $supplierType = $documentTypes->first(fn (DocumentType $type) => strcasecmp($type->name, 'Supplier quotation') === 0);

        $user = $request->user();
        $requestingUnitValues = [
            'request-date' => today()->toDateString(),
            'division' => $user->division,
            'department' => $user->functional_section ?: $user->cc_name,
            'officer' => $user->name,
            'designation' => $user->job_title,
            'telephone' => $user->mobile_no,
            'email' => $user->email,
            'station' => $user->station,
        ];

        $manNumber = strtoupper(trim((string) $user->man_no));
        [$workflowSteps, $workflowNotice] = $this->previewApprovers($dryRun, $manNumber);

        return response()->view('furniture-requests.create', compact('documentTypes', 'supplierType', 'requestingUnitValues', 'workflowSteps', 'workflowNotice'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function previewApprovers(WorkflowDryRun $dryRun, string $manNumber): array
    {
        try {
            $definitions = WorkflowDefinition::query()->where('module', 'furniture_request')
                ->where('is_active', true)->orderByDesc('is_default')->limit(2)->get();
            $workflow = $definitions->first();

            if ($workflow === null) {
                return [new Collection, __('No active workflow is configured for furniture requests.')];
            }

            if ($definitions->count() > 1 && $definitions[1]->is_default === $workflow->is_default) {
                return [new Collection, __('More than one active workflow matches this form. Ask your administrator to set a single default.')];
            }

            if ($manNumber === '') {
                return [new Collection, __('Your account has no Man Number. Ask your administrator to update your profile.')];
            }

            if (! Schema::hasTable('workflow_definition_roles')) {
                return [new Collection, __('Workflow role configuration must be installed before approvers can be previewed.')];
            }

            $steps = $dryRun->run($workflow, $manNumber);

            return [$steps, $steps->isEmpty() ? __('This workflow has no active approval steps.') : null];
        } catch (PDOException $exception) {
            Log::warning('Furniture request approval preview could not read workflow data.', ['code' => $exception->getCode()]);

            return [new Collection, __('The approval preview is unavailable. Try again later.')];
        }
    }
}
