<?php

use App\Livewire\Configurations\WorkflowTest\Index;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowStepApprover;
use App\Services\WorkflowRoleLookup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;

test('workflow test lists candidates in order without creating live records and logs only outcomes', function () {
    Gate::define('configuration.manage', fn (User $user) => true);
    $applicant = User::factory()->create(['man_no' => 'TEST001']);
    User::factory()->create(['name' => 'PHRIS Account', 'man_no' => 'TEST002']);
    $role = Role::create(['name' => 'Test reviewer', 'guard_name' => 'web']);
    User::factory()->create(['name' => 'Role Reviewer'])->assignRole($role);
    User::factory()->create(['name' => 'Banned Reviewer', 'is_banned' => true])->assignRole($role);
    $assigned = User::factory()->create(['name' => 'Assigned Reviewer']);
    $workflow = WorkflowDefinition::create(['name' => 'Lease dry run', 'module' => 'future']);
    $third = $workflow->steps()->create(['step_order' => 3, 'step_name' => 'Final review', 'approver_type' => 'user']);
    $first = $workflow->steps()->create(['step_order' => 1, 'step_name' => 'Department review', 'approver_type' => 'user']);
    $workflow->steps()->create(['step_order' => 2, 'step_name' => 'Role review', 'approver_type' => 'role', 'approver_value' => $role->name]);
    $workflow->steps()->create(['step_order' => 4, 'step_name' => 'Unsupported review', 'approver_type' => 'job_title']);
    $workflow->steps()->create(['step_order' => 5, 'step_name' => 'Inactive review', 'is_active' => false]);
    WorkflowStepApprover::create([
        'workflow_definition_id' => $workflow->id, 'workflow_step_id' => $third->id,
        'user_id' => $assigned->id, 'initiator_user_id' => $applicant->id,
    ]);
    DB::table('workflow_definition_roles')->insert(['workflow_step_id' => $first->id, 'phris_role_id' => '102']);

    $this->mock(WorkflowRoleLookup::class, function ($lookup) {
        $lookup->shouldReceive('employees')->once()->with('TEST001')->andReturn(collect([(object) ['fsp_id' => '10']]));
        $lookup->shouldReceive('assignments')->once()->with('10', ['102'])->andReturn(collect([
            (object) ['role_id' => '102', 'role_name' => 'CHIEF ACCOUNTANT', 'holder_number' => 'TEST002', 'holder_name' => 'PHRIS Candidate'],
            (object) ['role_id' => '102', 'role_name' => 'CHIEF ACCOUNTANT', 'holder_number' => 'TEST003', 'holder_name' => 'Other PHRIS Candidate'],
        ]));
    });

    $file = tempnam(sys_get_temp_dir(), 'zrems-workflow-test-');
    config(['logging.channels.workflow-tests.driver' => 'single', 'logging.channels.workflow-tests.path' => $file]);

    try {
        $this->actingAs($applicant)
            ->get(route('configurations.workflow-test.index'))
            ->assertOk()
            ->assertSeeLivewire(Index::class)
            ->assertSeeHtml('<p>Workflow test</p>');

        $component = Livewire::test(Index::class)->set('workflow_id', $workflow->id)->set('man_no', 'test001')->call('run')
            ->assertSeeTextInOrder(['Department review', 'PHRIS: CHIEF ACCOUNTANT', 'PHRIS Candidate', 'Other PHRIS Candidate',
                'No active ZREMS account', 'Multiple PHRIS holders found; no approver selected.', 'Role review', 'Role Reviewer',
                'Final review', 'Assigned Reviewer', 'Unsupported review', 'This approver type is not evaluated by the test.'])
            ->assertDontSeeText('Banned Reviewer')
            ->assertDontSeeText('Inactive review');

        expect(file_get_contents($file))->toContain($component->get('reference'), '"candidate_count":2')
            ->not->toContain('TEST001', 'PHRIS Candidate', 'Role Reviewer');
        $this->assertDatabaseCount('workflow_instances', 0);
        $this->assertDatabaseCount('workflow_actions', 0);
        $this->assertDatabaseCount('workflow_step_approvers', 1);
    } finally {
        Log::forgetChannel('workflow-tests');
        unlink($file);
    }
});

test('workflow tests require configuration management access for listing and submission', function () {
    Gate::define('configuration.manage', fn (User $user) => true);
    $this->actingAs(User::factory()->create());
    $component = Livewire::test(Index::class);
    Gate::before(fn (User $user, string $ability) => $ability === 'configuration.manage' ? false : null);

    $this->get(route('configurations.workflow-test.index'))->assertForbidden();
    $component->call('run')->assertForbidden();
});
