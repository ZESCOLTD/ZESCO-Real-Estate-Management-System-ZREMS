<?php

namespace App\Http\Controllers;

use App\Models\VwBudgetCodesCombined;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDOException;

class FurnitureBudgetLookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:100'],
        ], [], ['code' => __('Budget code')]);

        $currentYear = now()->year;
        $previousYear = $currentYear - 1;
        $code = $validated['code'];
        $prefixedCode = str_starts_with($code, 'FF-') ? $code : 'FF-'.$code;
        $view = VwBudgetCodesCombined::VIEW;

        try {
            $budgets = DB::connection('budgets_connection')->select(
                <<<SQL
                    SELECT code, budget_id, budget_year, account_code, reporting_line, total, source
                    FROM (
                        SELECT eligible.*, DENSE_RANK() OVER (ORDER BY CASE WHEN code = ? THEN 0 ELSE 1 END) AS code_priority
                        FROM (
                            SELECT code, budget_id,
                                   COALESCE(budget_year, SUBSTR(REGEXP_SUBSTR(code, '-[0-9]{4}$'), 2)) AS budget_year,
                                   account_code, reporting_line, total, source
                            FROM {$view}
                            WHERE code IN (?, ?)
                        ) eligible
                        WHERE budget_year IN (?, ?)
                    )
                    WHERE code_priority = 1
                    ORDER BY budget_year DESC, account_code, budget_id, reporting_line, total, source
                    SQL,
                [$code, $code, $prefixedCode, (string) $currentYear, (string) $previousYear],
            );
        } catch (PDOException $exception) {
            Log::warning('Furniture budget lookup could not read the combined budget view.', ['code' => $exception->getCode()]);

            return $this->result(['message' => __('Budget lookup is unavailable. Please try again later.')], 503);
        }

        if ($budgets === []) {
            return $this->result(['message' => __('No budget matches this code for :current or :previous. Check the code and try again.', [
                'current' => $currentYear,
                'previous' => $previousYear,
            ])], 404);
        }

        if (count($budgets) > 1) {
            return $this->result([
                'matches' => array_map(fn (object $budget) => [
                    ...$this->budgetDetails($budget),
                    'account_code' => $budget->account_code,
                    'source' => $budget->source,
                ], $budgets),
            ]);
        }

        $budget = $budgets[0];
        if ($budget->budget_id === null) {
            return $this->result(['message' => __('This code has no budget ID. Confirm the code with your budget office.')], 422);
        }

        return $this->result($this->budgetDetails($budget));
    }

    private function budgetDetails(object $budget): array
    {
        return [
            'budget_code' => $budget->code,
            'budget_id' => $budget->budget_id === null ? null : (string) $budget->budget_id,
            'budget_description' => $budget->reporting_line,
            'budget_year' => $budget->budget_year,
            'budget_total' => $budget->total === null ? null : (string) $budget->total,
        ];
    }

    private function result(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'private, no-store');
    }
}
