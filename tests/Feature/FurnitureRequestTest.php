<?php

use App\Models\User;
use Illuminate\Support\Carbon;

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
