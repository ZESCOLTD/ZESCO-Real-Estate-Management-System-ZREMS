<?php

namespace App\Http\Controllers;

use App\Services\WorkflowRoleLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use PDOException;

class WorkflowLookupController extends Controller
{
    public function index(): Response
    {
        return $this->page();
    }

    public function search(Request $request, WorkflowRoleLookup $lookup): Response|JsonResponse
    {
        $validated = $request->validate([
            'man_no' => ['required', 'string', 'max:30', 'regex:/\A[a-z0-9-]+\z/i'],
        ], [], ['man_no' => __('Man number')]);
        $manNumber = strtoupper($validated['man_no']);
        $partial = $request->expectsJson();

        try {
            $employees = $lookup->employees($manNumber);

            if ($employees->isEmpty()) {
                return $this->page($manNumber, notice: __('No active employee was found for this Man Number.'), partial: $partial);
            }

            if ($employees->count() !== 1) {
                return $this->page($manNumber, notice: __('Multiple active records match this Man Number. The position cannot be determined.'), partial: $partial);
            }

            $employee = $employees->first();

            if ($employee->fsp_id === null) {
                return $this->page($manNumber, $employee, notice: __('No functional section position is recorded for this employee.'), partial: $partial);
            }

            return $this->page($manNumber, $employee, $lookup->assignments((string) $employee->fsp_id), partial: $partial);
        } catch (PDOException $exception) {
            Log::warning('Workflow role lookup could not read the HR reporting source.', ['code' => $exception->getCode()]);

            return $this->page($manNumber, notice: __('Workflow role lookup is unavailable. Please try again later or contact support.'), status: 503, partial: $partial);
        }
    }

    private function page(string $manNumber = '', ?object $employee = null, ?Collection $assignments = null, ?string $notice = null, int $status = 200, bool $partial = false): Response|JsonResponse
    {
        $assignments ??= collect();
        $data = compact('manNumber', 'employee', 'assignments', 'notice');

        if ($partial) {
            return response()->json([
                'html' => view('configurations.workflow-lookup', $data)->fragment('lookup-results'),
            ], $status)->header('Cache-Control', 'private, no-store');
        }

        return response()->view('configurations.workflow-lookup', $data, $status)
            ->header('Cache-Control', 'private, no-store');
    }
}
