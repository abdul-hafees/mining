@extends('layouts.app')

@section('title', 'Two-factor authentication')
@section('container-class', 'narrow')

@php
    $useRecovery = $errors->has('recovery_code') || old('recovery_code');
@endphp

@section('content')
    <div class="card" aria-hidden="true" style="filter:blur(1px);opacity:.6;pointer-events:none">
        <h1>Log in</h1>
        <div class="field"><label>Email</label><input type="email" disabled></div>
        <div class="field"><label>Password</label><input type="password" disabled></div>
        <div class="row"><span></span><button class="btn" disabled>Log in</button></div>
    </div>

    <dialog id="two-factor-modal" class="modal" open aria-labelledby="two-factor-title">
        <h2 id="two-factor-title">Two-factor authentication</h2>

        @include('partials.errors')

        <form method="POST" action="{{ route('two-factor.login.store') }}" id="code-form" @if ($useRecovery) hidden @endif>
            @csrf
            <p class="muted">Your password was correct. Open your authenticator app and enter the 6-digit code for <strong>{{ config('app.name') }}</strong>.</p>
            <div class="field">
                <label for="code">Authentication code</label>
                <input id="code" type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6"
                       placeholder="123456" autocomplete="one-time-code" autofocus>
            </div>
            <div class="modal-actions" style="justify-content:space-between;align-items:center">
                <button type="button" class="btn-link" data-switch="recovery">Use a recovery code</button>
                <button type="submit" class="btn">Verify</button>
            </div>
        </form>

        <form method="POST" action="{{ route('two-factor.login.store') }}" id="recovery-form" @unless ($useRecovery) hidden @endunless>
            @csrf
            <p class="muted">Lost your phone? Enter one of the recovery codes you saved when you turned on 2FA. Each code works once.</p>
            <div class="field">
                <label for="recovery_code">Recovery code</label>
                <input id="recovery_code" type="text" name="recovery_code" autocomplete="off">
            </div>
            <div class="modal-actions" style="justify-content:space-between;align-items:center">
                <button type="button" class="btn-link" data-switch="code">Use authenticator code</button>
                <button type="submit" class="btn">Verify</button>
            </div>
        </form>

        <p class="hint" style="margin-bottom:0;margin-top:16px"><a href="{{ route('login') }}">Cancel and log in with a different account</a></p>
    </dialog>

    <script>
        (function () {
            var modal = document.getElementById('two-factor-modal');
            modal.close();
            modal.showModal();
            modal.addEventListener('cancel', function (e) { e.preventDefault(); });

            var codeForm = document.getElementById('code-form');
            var recoveryForm = document.getElementById('recovery-form');
            modal.querySelectorAll('[data-switch]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var showRecovery = btn.dataset.switch === 'recovery';
                    codeForm.hidden = showRecovery;
                    recoveryForm.hidden = !showRecovery;
                    (showRecovery ? recoveryForm : codeForm).querySelector('input:not([type=hidden])').focus();
                });
            });

            var visible = codeForm.hidden ? recoveryForm : codeForm;
            visible.querySelector('input:not([type=hidden])').focus();
        })();
    </script>
@endsection
