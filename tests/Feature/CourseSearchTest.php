<?php

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('returns only matching courses owned by the authenticated regular user', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    Course::factory()->for($owner)->create(['name' => 'Laravel Basics']);
    Course::factory()->for($owner)->create([
        'name' => 'PHP Advanced',
        'description' => 'A course mentioning Laravel in its description.',
    ]);
    Course::factory()->for($otherUser)->create(['name' => 'Laravel For Others']);

    $response = $this->actingAs($owner)->getJson(route('courses.search', ['search' => 'laravel']));

    $response->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['name' => 'Laravel Basics'])
        ->assertJsonMissing(['name' => 'PHP Advanced'])
        ->assertJsonMissing(['name' => 'Laravel For Others']);
});

it('returns all available courses when the search term is empty', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    Course::factory()->for($owner)->create(['name' => 'Owned Laravel Course']);
    Course::factory()->for($owner)->create(['name' => 'Owned PHP Course']);
    Course::factory()->for($otherUser)->create(['name' => 'Other Laravel Course']);

    $response = $this->actingAs($owner)->getJson(route('courses.search', ['search' => '']));

    $response->assertOk()
        ->assertJsonCount(2)
        ->assertJsonFragment(['name' => 'Owned Laravel Course'])
        ->assertJsonFragment(['name' => 'Owned PHP Course'])
        ->assertJsonMissing(['name' => 'Other Laravel Course']);
});

it('returns an empty list when no owned course matches the search term', function () {
    $owner = User::factory()->create();
    Course::factory()->for($owner)->create(['name' => 'PHP Advanced']);

    $response = $this->actingAs($owner)->getJson(route('courses.search', ['search' => 'laravel']));

    $response->assertOk()->assertExactJson([]);
});

it('allows an administrator to search courses across all users', function () {
    $admin = User::factory()->admin()->create();
    $firstOwner = User::factory()->create();
    $secondOwner = User::factory()->create();
    Course::factory()->for($firstOwner)->create(['name' => 'Laravel Basics']);
    Course::factory()->for($secondOwner)->create(['name' => 'Laravel Advanced']);
    Course::factory()->for($secondOwner)->create(['name' => 'PHP Basics']);

    $response = $this->actingAs($admin)->getJson(route('courses.search', ['search' => 'laravel']));

    $response->assertOk()
        ->assertJsonCount(2)
        ->assertJsonFragment(['name' => 'Laravel Basics'])
        ->assertJsonFragment(['name' => 'Laravel Advanced'])
        ->assertJsonMissing(['name' => 'PHP Basics']);
});

it('renders the course search and fetch script on the courses page', function () {
    $user = User::factory()->create();
    Course::factory()->for($user)->create(['name' => 'Searchable Course']);

    $this->actingAs($user)
        ->get(route('courses.index'))
        ->assertOk()
        ->assertSee('id="course-search"', false)
        ->assertSee('id="course-results"', false)
        ->assertSee(route('courses.search'), false)
        ->assertSee('AbortController', false);
});
