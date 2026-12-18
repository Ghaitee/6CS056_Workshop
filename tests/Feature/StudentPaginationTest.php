<?php

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('renders an empty students table and fetch controls without server rendered rows', function () {
    $user = User::factory()->create();
    Student::factory()->create(['name' => 'Hidden Server Student']);

    $this->actingAs($user)
        ->get(route('students.index'))
        ->assertOk()
        ->assertSee('id="student-search"', false)
        ->assertSee('id="student-table-body"', false)
        ->assertSee('id="student-previous"', false)
        ->assertSee('id="student-next"', false)
        ->assertSee('id="student-page"', false)
        ->assertSee(route('students.data'), false)
        ->assertSee('AbortController', false)
        ->assertDontSee('Hidden Server Student');
});

it('returns the first page of students with pagination information', function () {
    $user = User::factory()->create();
    Student::factory()->count(12)->create();

    $response = $this->actingAs($user)->getJson(route('students.data', ['page' => 1]));

    $response->assertOk()
        ->assertJsonStructure(['students', 'current_page', 'last_page'])
        ->assertJsonPath('current_page', 1)
        ->assertJsonPath('last_page', 2)
        ->assertJsonCount(10, 'students');
});

it('returns the next page of students using the requested page number', function () {
    $user = User::factory()->create();
    Student::factory()->count(12)->create();

    $response = $this->actingAs($user)->getJson(route('students.data', ['page' => 2]));

    $response->assertOk()
        ->assertJsonPath('current_page', 2)
        ->assertJsonPath('last_page', 2)
        ->assertJsonCount(2, 'students');
});

it('searches students by name, email, and phone and resets pagination for the filtered results', function () {
    $user = User::factory()->create();
    Student::factory()->create(['name' => 'John Carter', 'email' => 'john@example.com', 'phone' => '1111111111']);
    Student::factory()->create(['name' => 'Alice Smith', 'email' => 'john.alice@example.com', 'phone' => '2222222222']);
    Student::factory()->create(['name' => 'Bob Jones', 'email' => 'bob@example.com', 'phone' => '555-john-123']);
    Student::factory()->count(11)->create();

    $response = $this->actingAs($user)->getJson(route('students.data', ['search' => 'john', 'page' => 1]));

    $response->assertOk()
        ->assertJsonPath('current_page', 1)
        ->assertJsonPath('last_page', 1)
        ->assertJsonCount(3, 'students')
        ->assertJsonFragment(['name' => 'John Carter'])
        ->assertJsonFragment(['name' => 'Alice Smith'])
        ->assertJsonFragment(['name' => 'Bob Jones']);
});

it('returns an empty student list with valid pagination metadata when no student matches', function () {
    $user = User::factory()->create();
    Student::factory()->count(3)->create();

    $response = $this->actingAs($user)->getJson(route('students.data', ['search' => 'no-such-student']));

    $response->assertOk()->assertExactJson([
        'students' => [],
        'current_page' => 1,
        'last_page' => 1,
    ]);
});
