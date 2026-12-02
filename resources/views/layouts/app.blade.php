<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Miners') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@auth
    <nav class="nav">
        <div class="nav-inner">
            <a href="{{ route('miners.index') }}" class="brand">{{ config('app.name') }}</a>
            <div class="nav-links">
                <a href="{{ route('miners.index') }}">Miners</a>
                <a href="{{ route('profile.show') }}">Profile</a>
            </div>
            <div class="nav-user">
                @if (auth()->user()->avatar_path)
                    <img class="avatar" src="{{ route('profile.photo.show') }}" alt="">
                @endif
                <span>{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="btn-link">Log out</button>
                </form>
            </div>
        </div>
    </nav>
@endauth

<main class="container @yield('container-class')">
    @if (session('status'))
        @php
            $statusMessages = [
                'two-factor-authentication-enabled' => 'Scan the QR code with your authenticator app to finish turning on 2FA.',
                'two-factor-authentication-confirmed' => 'Two-factor authentication is now on. You will be asked for a code at every login.',
                'two-factor-authentication-disabled' => 'Two-factor authentication has been disabled.',
                'recovery-codes-generated' => 'New recovery codes generated. Your old codes no longer work.',
            ];
        @endphp
        <div class="alert alert-success" role="status">{{ $statusMessages[session('status')] ?? session('status') }}</div>
    @endif

    @yield('content')
</main>
</body>
</html>
