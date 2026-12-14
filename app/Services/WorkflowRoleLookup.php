<?php

namespace App\Services;

use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class WorkflowRoleLookup
{
    /** @return Collection<int, object{id: string, name: string}> */
    public function roleCatalog(): Collection
    {
        $roles = Cache::remember('workflows:phris-role-catalog:v2', now()->addDay(), fn (): array => DB::table('roles_phcms')
            ->whereNotNull('name')->orderBy('name')->orderBy('id')->get(['id', 'name'])
            ->map(fn (object $role): array => ['id' => (string) $role->id, 'name' => (string) $role->name])
            ->all());

        return collect($roles)->map(fn (array $role): object => (object) $role);
    }

    /** @return Collection<int, object> */
    public function employees(string $manNumber): Collection
    {
        return DB::table('ipa_phris_view')
            ->where('con_per_no', $manNumber)
            ->where('con_st_code', 'ACT')
            ->whereNull('alt_per_no')
            ->limit(2)
            ->get(['name', 'job_title', 'functional_section', 'fsp_id']);
    }

    /** @return Collection<int, object> */
    public function assignments(string $position, ?array $roleIds = null): Collection
    {
        return DB::table('hierarchies as h')
            ->join('roles_phcms as r', 'r.id', '=', 'h.role_id')
            ->leftJoin('ipa_phris_view as e', function (JoinClause $join): void {
                $join->on('e.fsp_id', '=', 'h.role_position_id')
                    ->where('e.con_st_code', 'ACT')
                    ->whereNull('e.alt_per_no');
            })
            ->where('h.functional_section_position_id', $position)
            ->when($roleIds !== null, fn ($query) => $query->addSelect('h.role_id')->whereIn('h.role_id', $roleIds))
            ->distinct()
            ->orderBy('role_name')
            ->orderBy('position_id')
            ->orderBy('holder_name')
            ->addSelect([
                'r.name as role_name', 'h.role_position_id as position_id',
                'e.con_per_no as holder_number', 'e.name as holder_name', 'e.job_title as holder_job_title',
            ])->get();
    }
}
