<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowStep;
use App\Models\WorkflowStepApprover;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use PDOException;

class WorkflowDryRun
{
    public function __construct(private WorkflowRoleLookup $lookup) {}

    public function run(WorkflowDefinition $workflow, string $manNumber): Collection
    {
        $steps = $workflow->steps()->where('is_active', true)->get();
        $roles = DB::table('workflow_definition_roles')
            ->whereIn('workflow_step_id', $workflow->steps()->reorder()->select('id'))
            ->pluck('phris_role_id', 'workflow_step_id');
        $roleIds = $steps->map(fn (WorkflowStep $step) => $roles->get($step->id))->filter()->unique()->values()->all();
        [$assignments, $phrisError] = $this->phrisAssignments($manNumber, $roleIds);

        return $steps->map(function (WorkflowStep $step) use ($roles, $assignments, $phrisError, $manNumber): array {
            $roleId = $roles->get($step->id);
            [$source, $candidates, $status] = $roleId !== null
                ? $this->phrisStep((string) $roleId, $assignments->get($roleId, collect()), $phrisError)
                : $this->existingStep($step, $manNumber);

            return ['order' => $step->step_order, 'step' => $step->step_name, 'source' => $source, 'candidates' => $candidates, 'status' => $status];
        });
    }

    private function phrisAssignments(string $manNumber, array $roleIds): array
    {
        if ($roleIds === []) {
            return [collect(), null];
        }

        try {
            $employees = $this->lookup->employees($manNumber);
            $position = $employees->count() === 1 ? $employees->first()->fsp_id : null;
            if ($position === null) {
                return [collect(), __('The applicant must match exactly one active PHRIS employee with a recorded position.')];
            }

            return [$this->lookup->assignments((string) $position, $roleIds)->groupBy('role_id'), null];
        } catch (PDOException $exception) {
            Log::warning('Workflow test could not read PHRIS.', ['code' => $exception->getCode()]);

            return [collect(), __('The PHRIS lookup is unavailable.')];
        }
    }

    private function phrisStep(string $roleId, Collection $assignments, ?string $error): array
    {
        $source = 'PHRIS: '.($assignments->first()?->role_name ?? $this->lookupRoleName($roleId));
        if ($error !== null) {
            return [$source, [], $error];
        }

        $holders = $assignments->whereNotNull('holder_number')->unique('holder_number');
        if ($holders->isEmpty()) {
            return [$source, [], __('No active PHRIS holder found for this applicant.')];
        }

        $accounts = User::query()->where('is_banned', false)
            ->whereIn('man_no', $holders->pluck('holder_number')->all())->get(['id', 'man_no'])->groupBy('man_no');
        $candidates = $holders->map(function (object $holder) use ($accounts): array {
            $count = $accounts->get($holder->holder_number, collect())->count();

            return [
                'name' => $holder->holder_name ?? __('Name not recorded'),
                'note' => match ($count) {
                    0 => __('No active ZREMS account'),
                    1 => null,
                    default => __('Multiple active ZREMS accounts'),
                },
            ];
        })->values()->all();

        return [$source, $candidates, match (true) {
            $holders->count() > 1 => __('Multiple PHRIS holders found; no approver selected.'),
            $candidates[0]['note'] !== null => __('The holder does not match exactly one active ZREMS account.'),
            default => __('One candidate found.'),
        }];
    }

    private function lookupRoleName(string $roleId): string
    {
        try {
            return $this->lookup->roleCatalog()->firstWhere('id', '===', $roleId)?->name ?? __('Role ID :id', ['id' => $roleId]);
        } catch (PDOException $exception) {
            Log::warning('Workflow test could not read the PHRIS role catalog.', ['code' => $exception->getCode()]);

            return __('Role ID :id', ['id' => $roleId]);
        }
    }

    private function existingStep(WorkflowStep $step, string $manNumber): array
    {
        $users = User::query()->where('is_banned', false);

        if ($step->approver_type === 'user') {
            $applicants = User::query()->where('man_no', $manNumber)->where('is_banned', false)->limit(2)->pluck('id');
            if ($applicants->count() !== 1) {
                return [__('Assigned user'), [], __('This step requires exactly one active ZREMS applicant account.')];
            }

            $users->whereIn('id', WorkflowStepApprover::query()->select('user_id')
                ->where('workflow_definition_id', $step->workflow_definition_id)
                ->where('workflow_step_id', $step->id)->where('initiator_user_id', $applicants->first())
                ->where('is_active', true));
            $source = __('Assigned user');
        } elseif ($step->approver_type === 'role') {
            $role = Role::query()->where('guard_name', 'web')->where('name', $step->approver_value)->first();
            if ($role === null) {
                return [__('ZREMS access role'), [], __('The configured access role was not found.')];
            }

            $legacy = Schema::hasColumn('users', 'role_id');
            $users->where(function ($query) use ($role, $legacy): void {
                $query->role($role);
                if ($legacy) {
                    $query->orWhere('users.role_id', $role->id);
                }
            });
            $source = __('ZREMS access role: :role', ['role' => $role->name]);
        } else {
            return [$step->approver_type, [], __('This approver type is not evaluated by the test.')];
        }

        $candidates = $users->orderBy('name')->orderBy('id')->pluck('name')
            ->map(fn (string $name): array => ['name' => $name, 'note' => null])->all();

        return [$source, $candidates, match (count($candidates)) {
            0 => __('No active ZREMS candidate found.'),
            1 => __('One candidate found.'),
            default => __('Multiple candidates found; none selected.'),
        }];
    }
}
