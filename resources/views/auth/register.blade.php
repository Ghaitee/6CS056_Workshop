@extends('layouts.app')

@section('title', 'Register')

@section('content')
    <h1>Register</h1>

    @include('partials.errors')

    <form action="{{ route('register.store') }}" method="POST">
        @csrf

        <div>
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required>
        </div>
        <br>

        <div>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required>
        </div>
        <br>

        <div>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <br>

        <div>
            <label for="password_confirmation">Confirm Password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required>
        </div>
        <br>

        <button type="submit">Register</button>
    </form>

    <br>
    <p>Already have an account? <a href="{{ route('login') }}">Login</a></p>
@endsection
