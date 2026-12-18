<?php

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('allows an authenticated user to create and view shared students', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('students.store'), [
        'name' => 'Sam Student',
        'email' => 'sam@example.com',
        'phone' => '1234567890',
        'address' => '1 Main Street',
        'date_of_birth' => '2000-01-01',
    ]);

    $response->assertRedirect(route('students.index'));
    $this->assertDatabaseHas('students', ['email' => 'sam@example.com']);

    $this->actingAs($user)
        ->get(route('students.index'))
        ->assertOk()
        ->assertDontSee('<td>Sam Student</td>', false);

    $this->actingAs($user)
        ->getJson(route('students.data', ['search' => 'Sam']))
        ->assertOk()
        ->assertJsonFragment(['name' => 'Sam Student']);
});

it('allows any authenticated user to manage a shared student created by another user', function () {
    $creator = User::factory()->create();
    $otherUser = User::factory()->create();
    $student = Student::create([
        'name' => 'Sam Student',
        'email' => 'sam@example.com',
        'phone' => '1234567890',
        'address' => '1 Main Street',
        'date_of_birth' => '2000-01-01',
    ]);

    $this->actingAs($otherUser)
        ->get(route('students.show', $student))
        ->assertOk()
        ->assertSee('Sam Student');

    $this->actingAs($otherUser)
        ->get(route('students.edit', $student))
        ->assertOk()
        ->assertSee('Sam Student');

    $response = $this->actingAs($otherUser)->put(route('students.update', $student), [
        'name' => 'Updated Student',
        'email' => 'updated@example.com',
        'phone' => '0987654321',
        'address' => '2 Main Street',
        'date_of_birth' => '2001-02-03',
    ]);

    $response->assertRedirect(route('students.show', $student));
    $this->assertDatabaseHas('students', [
        'id' => $student->id,
        'name' => 'Updated Student',
        'email' => 'updated@example.com',
    ]);

    $response = $this->actingAs($otherUser)->delete(route('students.destroy', $student));

    $response->assertRedirect(route('students.index'));
    $this->assertModelMissing($student);
});
