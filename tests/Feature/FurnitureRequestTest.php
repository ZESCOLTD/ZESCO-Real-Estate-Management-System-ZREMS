<?php

use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

test('furniture request prefills the signed-in user details and locks the local request date', function () {
    $this->travelTo(Carbon::parse('2026-12-14 22:30:00', 'UTC'));

    $user = User::factory()->create([
        'name' => 'Furniture Requester',
        'division' => 'Corporate Services',
        'functional_section' => 'Planning & Development',
        'cc_name' => 'Head Office',
        'job_title' => 'Planning Officer',
        'mobile_no' => '+260970000001',
        'email' => 'requester@example.com',
        'station' => 'Lusaka',
    ]);

    $response = $this->actingAs($user)->get(route('furniture-requests.create'))->assertOk();
    $page = new DOMDocument;
    $page->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);

    $date = $page->getElementById('furniture-request-date');
    expect($date->getAttribute('type'))->toBe('date')
        ->and($date->getAttribute('value'))->toBe('2026-12-15')
        ->and($date->hasAttribute('readonly'))->toBeTrue();

    foreach ([
        'division' => $user->division,
        'department' => $user->functional_section,
        'officer' => $user->name,
        'designation' => $user->job_title,
        'telephone' => $user->mobile_no,
        'email' => $user->email,
        'station' => $user->station,
    ] as $id => $value) {
        expect($page->getElementById("furniture-{$id}")->getAttribute('value'))->toBe($value);
    }

    foreach (['building', 'room', 'address'] as $id) {
        $field = $page->getElementById("furniture-{$id}");
        expect($field->hasAttribute('value'))->toBeFalse()
            ->and($field->hasAttribute('readonly'))->toBeFalse();
    }
});

test('furniture budget lookup returns the stored code from the combined view', function (bool $omitPrefix) {
    $this->travelTo(Carbon::parse('2026-12-15 08:00:00', config('app.timezone')));
    $user = User::factory()->create();
    $storedCode = 'FF-10000-20000-123456789012-2026';
    $enteredCode = $omitPrefix ? substr($storedCode, 3) : $storedCode;

    DB::partialMock()
        ->shouldReceive('connection')->with('budgets_connection')->once()
        ->andReturn($connection = Mockery::mock(Connection::class));

    $connection->shouldReceive('select')->once()
        ->withArgs(fn (string $sql, array $bindings) => str_contains($sql, 'BUDGETSYSTEM1.VW_BUDGET_CODES_COMBINED')
            && $bindings === [$enteredCode, $enteredCode, $storedCode, '2026', '2025'])
        ->andReturn([(object) [
            'code' => $storedCode,
            'budget_id' => 42,
            'budget_year' => '2026',
            'reporting_line' => 'Office furniture',
            'total' => 12500,
        ]]);

    $this->actingAs($user)
        ->getJson(route('furniture-requests.budget-lookup', ['code' => $enteredCode]))
        ->assertOk()
        ->assertExactJson([
            'budget_code' => $storedCode,
            'budget_id' => '42',
            'budget_year' => '2026',
            'budget_description' => 'Office furniture',
            'budget_total' => '12500',
        ]);
})->with([true, false]);

test('furniture budget lookup returns each matching budget row for selection', function () {
    $this->travelTo(Carbon::parse('2026-12-15 08:00:00', config('app.timezone')));
    $user = User::factory()->create();
    $code = 'LB-10000-20000-0-2026';
    $row = [
        'code' => $code,
        'budget_id' => 42,
        'budget_year' => '2026',
        'reporting_line' => 'Office furniture',
        'total' => 12500,
        'account_code' => '1112100',
        'source' => 'CAPEX_ZESCO_FUND',
    ];

    $connection = Mockery::mock(Connection::class);
    DB::partialMock()->shouldReceive('connection')->with('budgets_connection')->once()->andReturn($connection);
    $connection->shouldReceive('select')->once()->andReturn([
        (object) $row,
        (object) array_replace($row, ['budget_year' => '2025', 'total' => null, 'account_code' => '1112800']),
        (object) array_replace($row, ['budget_id' => null]),
    ]);

    $first = [
        'budget_code' => $code,
        'budget_id' => '42',
        'budget_year' => '2026',
        'budget_description' => 'Office furniture',
        'budget_total' => '12500',
        'account_code' => '1112100',
        'source' => 'CAPEX_ZESCO_FUND',
    ];

    $this->actingAs($user)
        ->getJson(route('furniture-requests.budget-lookup', ['code' => $code]))
        ->assertOk()
        ->assertExactJson(['matches' => [
            $first,
            array_replace($first, ['budget_year' => '2025', 'budget_total' => null, 'account_code' => '1112800']),
            array_replace($first, ['budget_id' => null]),
        ]]);
});
