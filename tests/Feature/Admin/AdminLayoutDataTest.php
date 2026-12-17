<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('the admin layout does not query events to render the provisional event selector', function (UserRole $role) {
    $user = User::factory()->withRole($role)->create();

    DB::enableQueryLog();

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->missing('events')
            ->missing('activeEvent')
        );

    $eventQueries = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $query) => str_contains($query, 'event'));

    expect($eventQueries)->toBeEmpty();
})->with([
    'super admin' => [UserRole::SuperAdmin],
    'organizer' => [UserRole::Organizer],
]);
