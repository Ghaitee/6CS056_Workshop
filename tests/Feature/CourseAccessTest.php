<?php

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(LazilyRefreshDatabase::class);

it('lists only the courses owned by a regular user', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    Course::factory()->for($owner)->create(['name' => 'My Own Course']);
    Course::factory()->for($otherUser)->create(['name' => 'Other User Course']);

    $this->actingAs($owner)
        ->get(route('courses.index'))
        ->assertOk()
        ->assertSee('My Own Course')
        ->assertDontSee('Other User Course');
});

it('creates a course owned by the authenticated user and ignores a submitted user id', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $response = $this->actingAs($user)->post(route('courses.store'), [
        'name' => 'Laravel Basics',
        'description' => 'Introductory course',
        'duration' => 6,
        'fee' => 199.99,
        'difficulty' => 'Easy',
        'is_active' => 1,
        'user_id' => $otherUser->id,
    ]);

    $response->assertRedirect(route('courses.index'));

    $course = Course::where('name', 'Laravel Basics')->firstOrFail();

    expect($course->user_id)->toBe($user->id);
    $this->assertDatabaseHas('courses', ['id' => $course->id, 'user_id' => $user->id]);
    expect($otherUser->courses()->count())->toBe(0);
});

it('allows the owner to view and edit their course', function () {
    $owner = User::factory()->create();
    $course = Course::factory()->for($owner)->create(['name' => 'Owned Course']);

    $this->actingAs($owner)
        ->get(route('courses.show', $course))
        ->assertOk()
        ->assertSee('Owned Course');

    $this->actingAs($owner)
        ->get(route('courses.edit', $course))
        ->assertOk()
        ->assertSee('Owned Course');
});

it('allows the owner to update their course', function () {
    $owner = User::factory()->create();
    $course = Course::factory()->for($owner)->create(['name' => 'Original Name']);

    $response = $this->actingAs($owner)->put(route('courses.update', $course), [
        'name' => 'Updated Name',
        'description' => 'Updated description',
        'duration' => 8,
        'fee' => 249.50,
        'difficulty' => 'Medium',
        'is_active' => 1,
    ]);

    $response->assertRedirect(route('courses.show', $course));
    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'name' => 'Updated Name',
        'duration' => 8,
        'difficulty' => 'Medium',
    ]);
});

it('allows the owner to delete their course', function () {
    $owner = User::factory()->create();
    $course = Course::factory()->for($owner)->create();

    $response = $this->actingAs($owner)->delete(route('courses.destroy', $course));

    $response->assertRedirect(route('courses.index'));
    $this->assertModelMissing($course);
});

it('forbids a non-owner from viewing or editing another user course', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $course = Course::factory()->for($owner)->create();

    $this->actingAs($otherUser)
        ->get(route('courses.show', $course))
        ->assertForbidden();

    $this->actingAs($otherUser)
        ->get(route('courses.edit', $course))
        ->assertForbidden();
});

it('forbids a non-owner from updating another user course', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $course = Course::factory()->for($owner)->create(['name' => 'Original Name']);

    $response = $this->actingAs($otherUser)->put(route('courses.update', $course), [
        'name' => 'Hacked Name',
        'description' => 'Hacked description',
        'duration' => 10,
        'fee' => 500,
        'difficulty' => 'Hard',
        'is_active' => 1,
    ]);

    $response->assertForbidden();
    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'name' => 'Original Name',
    ]);
});

it('forbids a non-owner from deleting another user course', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $course = Course::factory()->for($owner)->create();

    $response = $this->actingAs($otherUser)->delete(route('courses.destroy', $course));

    $response->assertForbidden();
    $this->assertModelExists($course);
});

it('shows all courses to an administrator', function () {
    $admin = User::factory()->admin()->create();
    $firstOwner = User::factory()->create();
    $secondOwner = User::factory()->create();
    Course::factory()->for($firstOwner)->create(['name' => 'First Owner Course']);
    Course::factory()->for($secondOwner)->create(['name' => 'Second Owner Course']);

    $this->actingAs($admin)
        ->get(route('courses.index'))
        ->assertOk()
        ->assertSee('First Owner Course')
        ->assertSee('Second Owner Course');
});

it('allows an administrator to view and edit any course', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->create();
    $course = Course::factory()->for($owner)->create(['name' => 'Someone Elses Course']);

    $this->actingAs($admin)
        ->get(route('courses.show', $course))
        ->assertOk()
        ->assertSee('Someone Elses Course');

    $this->actingAs($admin)
        ->get(route('courses.edit', $course))
        ->assertOk()
        ->assertSee('Someone Elses Course');
});

it('allows an administrator to update any course', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->create();
    $course = Course::factory()->for($owner)->create(['name' => 'Original Name']);

    $response = $this->actingAs($admin)->put(route('courses.update', $course), [
        'name' => 'Admin Updated Name',
        'description' => 'Updated by administrator',
        'duration' => 12,
        'fee' => 300,
        'difficulty' => 'Hard',
        'is_active' => 1,
    ]);

    $response->assertRedirect(route('courses.show', $course));
    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'user_id' => $owner->id,
        'name' => 'Admin Updated Name',
    ]);
});

it('allows an administrator to delete any course', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->create();
    $course = Course::factory()->for($owner)->create();

    $response = $this->actingAs($admin)->delete(route('courses.destroy', $course));

    $response->assertRedirect(route('courses.index'));
    $this->assertModelMissing($course);
});

it('authorizes course management through the manage-course gate', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $course = Course::factory()->for($owner)->create();

    expect(Gate::forUser($owner)->allows('manage-course', $course))->toBeTrue()
        ->and(Gate::forUser($otherUser)->allows('manage-course', $course))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('manage-course', $course))->toBeTrue();
});
