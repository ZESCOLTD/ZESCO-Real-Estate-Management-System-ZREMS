<?php

namespace App\Http\Controllers;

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

        try {
            $budget = DB::connection('budgets_connection')->selectOne(
                <<<'SQL'
                    SELECT code, budget_id, budget_year, reporting_line, total, match_count
                    FROM (
                        SELECT code, budget_id, budget_year, reporting_line, total,
                               COUNT(*) OVER (PARTITION BY code) AS match_count
                        FROM BUDGETSYSTEM.BUDGET_TRANSACTION
                        WHERE code = ?
                    )
                    WHERE budget_year IN (?, ?)
                      AND ROWNUM = 1
                    SQL,
                [$validated['code'], (string) $currentYear, (string) $previousYear],
            );
        } catch (PDOException $exception) {
            Log::warning('Furniture budget lookup could not read the budget transactions.', ['code' => $exception->getCode()]);

            return $this->result(['message' => __('Budget lookup is unavailable. Please try again later.')], 503);
        }

        if ($budget === null) {
            return $this->result(['message' => __('No budget matches this code for :current or :previous. Check the code and try again.', [
                'current' => $currentYear,
                'previous' => $previousYear,
            ])], 404);
        }

        if ((int) $budget->match_count !== 1) {
            return $this->result(['message' => __('This code matches multiple budget records. Confirm the correct code with your budget office.')], 409);
        }

        if ($budget->budget_id === null) {
            return $this->result(['message' => __('This code has no budget ID. Confirm the code with your budget office.')], 422);
        }

        return $this->result([
            'budget_code' => $budget->code,
            'budget_id' => (string) $budget->budget_id,
            'budget_description' => $budget->reporting_line,
            'budget_year' => $budget->budget_year,
            'budget_total' => $budget->total === null ? null : (string) $budget->total,
        ]);
    }

    private function result(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'private, no-store');
    }
}
