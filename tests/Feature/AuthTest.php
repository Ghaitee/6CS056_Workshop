<?php

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(LazilyRefreshDatabase::class);

it('shows the login and registration forms to guests', function () {
    $this->get('/login')->assertOk()->assertSee('Login');
    $this->get('/register')->assertOk()->assertSee('Register');
});

it('shows guest navigation links to guests', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Register')
        ->assertSee('Login')
        ->assertDontSee('Log Out');
});

it('shows authenticated navigation links to logged in users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('Courses')
        ->assertSee('Students')
        ->assertSee('Log Out')
        ->assertDontSee('Register');
});

it('redirects authenticated users away from login and registration pages', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/login')->assertRedirect('/');
    $this->actingAs($user)->get('/register')->assertRedirect('/');
});

it('registers a new user with a hashed password and the default role', function () {
    $response = $this->post('/register', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('courses.index'))->assertSessionHas('success');
    $this->assertAuthenticated();

    $user = User::where('email', 'jane@example.com')->firstOrFail();

    expect($user->name)->toBe('Jane Doe')
        ->and($user->role)->toBe('user')
        ->and($user->password)->not->toBe('password123');
    expect(Hash::check('password123', $user->password))->toBeTrue();
    $this->assertDatabaseHas('users', ['email' => 'jane@example.com', 'role' => 'user']);
});

it('ignores a submitted admin role during registration', function () {
    $response = $this->post('/register', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'admin',
    ]);

    $response->assertRedirect(route('courses.index'));

    $user = User::where('email', 'jane@example.com')->firstOrFail();

    expect($user->role)->toBe('user');
    $this->assertDatabaseHas('users', ['email' => 'jane@example.com', 'role' => 'user']);
    $this->assertDatabaseMissing('users', ['email' => 'jane@example.com', 'role' => 'admin']);
});

it('rejects registration with a duplicate email', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $response = $this->from('/register')->post('/register', [
        'name' => 'Jane Doe',
        'email' => 'taken@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect('/register')->assertSessionHasErrors('email');
    $this->assertGuest();
    expect(User::where('email', 'taken@example.com')->count())->toBe(1);
});

it('rejects registration with an invalid email', function () {
    $response = $this->from('/register')->post('/register', [
        'name' => 'Jane Doe',
        'email' => 'not-an-email',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect('/register')->assertSessionHasErrors('email');
    $this->assertGuest();
    expect(User::count())->toBe(0);
});

it('rejects registration with missing fields', function () {
    $response = $this->from('/register')->post('/register', []);

    $response->assertRedirect('/register')->assertSessionHasErrors(['name', 'email', 'password']);
    $this->assertGuest();
    expect(User::count())->toBe(0);
});

it('rejects registration with mismatched passwords', function () {
    $response = $this->from('/register')->post('/register', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'different-password',
    ]);

    $response->assertRedirect('/register')->assertSessionHasErrors('password');
    $this->assertGuest();
    expect(User::count())->toBe(0);
});

it('logs in a user with valid credentials', function () {
    $user = User::factory()->create(['email' => 'user@example.com']);

    $response = $this->post('/login', [
        'email' => 'user@example.com',
        'password' => 'password',
    ]);

    $response->assertRedirect(route('courses.index'))->assertSessionHas('success');
    $this->assertAuthenticatedAs($user);
});

it('regenerates the session after login', function () {
    $user = User::factory()->create(['email' => 'user@example.com']);

    $this->get('/login')->assertOk();
    $previousSessionId = session()->getId();

    $this->post('/login', [
        'email' => 'user@example.com',
        'password' => 'password',
    ])->assertRedirect(route('courses.index'));

    expect(session()->getId())->not->toBe($previousSessionId);
});

it('rejects invalid login credentials with a generic error', function (string $email, string $password) {
    User::factory()->create(['email' => 'user@example.com']);

    $response = $this->from('/login')->post('/login', [
        'email' => $email,
        'password' => $password,
    ]);

    $response->assertRedirect('/login')->assertSessionHasErrors([
        'email' => 'The provided credentials do not match our records.',
    ]);
    $this->assertGuest();
})->with([
    'unknown email' => ['unknown@example.com', 'password'],
    'wrong password' => ['user@example.com', 'wrong-password'],
]);

it('rejects login with missing credentials', function () {
    $response = $this->from('/login')->post('/login', []);

    $response->assertRedirect('/login')->assertSessionHasErrors(['email', 'password']);
    $this->assertGuest();
});

it('logs out an authenticated user and protects routes again', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect(route('login'));

    $this->assertGuest();
    $this->get('/courses')->assertRedirect(route('login'));
    $this->get('/students')->assertRedirect(route('login'));
});

it('regenerates the session token on logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['_token' => 'old-token'])
        ->post('/logout')
        ->assertRedirect(route('login'));

    expect(session()->token())->not->toBe('old-token');
});

it('redirects unauthenticated users from protected routes to login', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect(route('login'));
})->with([
    'courses index' => ['GET', '/courses'],
    'course create' => ['GET', '/courses/create'],
    'course show' => ['GET', '/courses/1'],
    'course edit' => ['GET', '/courses/1/edit'],
    'course store' => ['POST', '/courses'],
    'course update' => ['PUT', '/courses/1'],
    'course delete' => ['DELETE', '/courses/1'],
    'course search' => ['GET', '/courses/search'],
    'students index' => ['GET', '/students'],
    'student create' => ['GET', '/students/create'],
    'student show' => ['GET', '/students/1'],
    'student edit' => ['GET', '/students/1/edit'],
    'student store' => ['POST', '/students'],
    'student update' => ['PUT', '/students/1'],
    'student delete' => ['DELETE', '/students/1'],
    'students data' => ['GET', '/students/data'],
    'logout' => ['POST', '/logout'],
]);

it('seeds an administrator with a hashed password without creating duplicates', function () {
    $this->seed(AdminSeeder::class);
    $this->seed(AdminSeeder::class);

    $admin = User::where('email', 'admin@example.com')->sole();

    expect($admin->name)->toBe('Admin')
        ->and($admin->role)->toBe('admin');
    expect(Hash::check('Admin@123', $admin->password))->toBeTrue();
    $this->assertDatabaseCount('users', 1);
});
