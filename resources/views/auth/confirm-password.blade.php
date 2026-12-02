@extends('layouts.app')

@section('title', 'Confirm password')
@section('container-class', 'narrow')

@section('content')
    <div class="card">
        <h1>Confirm your password</h1>

        <p class="muted">This is a secure area. Please confirm your password to continue.</p>

        @include('partials.errors')

        <form method="POST" action="{{ route('password.confirm.store') }}">
            @csrf
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autofocus autocomplete="current-password">
            </div>
            <button type="submit" class="btn">Confirm</button>
        </form>
    </div>
@endsection
