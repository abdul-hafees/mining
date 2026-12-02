@extends('layouts.app')

@section('title', 'Log in')
@section('container-class', 'narrow')

@section('content')
    <div class="card">
        <h1>Log in</h1>

        @include('partials.errors')

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
            </div>

            <div class="field">
                <label class="checkbox"><input type="checkbox" name="remember"> Remember me</label>
            </div>

            <div class="row">
                <a href="{{ route('register') }}">Create an account</a>
                <button type="submit" class="btn">Log in</button>
            </div>
        </form>
    </div>
@endsection
