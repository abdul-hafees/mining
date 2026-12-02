@extends('layouts.app')

@section('title', 'Profile')

@php
    $twoFactorEnabled = $user->hasEnabledTwoFactor();
    $pendingConfirmation = $user->two_factor_secret && ! $user->two_factor_confirmed_at;
    $switchOn = $twoFactorEnabled || $pendingConfirmation;
    $showRecoveryCodes = $twoFactorEnabled
        && in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true);

    $reopenModal = $errors->twoFactorToggle->any() ? session('two_factor_modal') : null;
@endphp

@section('content')
    <h1>Profile</h1>

    <div class="card">
        <h2>Profile picture</h2>

        @if ($errors->has('photo'))
            <div class="alert alert-error" role="alert">{{ $errors->first('photo') }}</div>
        @endif

        <div class="row" style="justify-content:flex-start;gap:20px">
            @if ($user->avatar_path)
                <img class="avatar avatar-lg" src="{{ route('profile.photo.show') }}" alt="Your profile picture">
            @else
                <div class="avatar avatar-lg"></div>
            @endif

            <div style="flex:1;min-width:240px">
                <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="field">
                        <label for="photo">Upload a new picture</label>
                        <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
                        <div class="hint">JPEG, PNG or WebP, up to 2 MB. It will be cropped to a square.</div>
                    </div>
                    <button type="submit" class="btn">Upload</button>
                </form>

                @if ($user->avatar_path)
                    <form method="POST" action="{{ route('profile.photo.destroy') }}" style="margin-top:10px">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-link">Remove picture</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="row">
            <div>
                <h2 style="margin-bottom:4px">
                    Two-factor authentication
                    @if ($twoFactorEnabled)
                        <span class="badge badge-on">Enabled</span>
                    @elseif ($pendingConfirmation)
                        <span class="badge badge-pending">Setup not finished</span>
                    @else
                        <span class="badge badge-off">Disabled</span>
                    @endif
                </h2>
                <p class="muted" style="margin:0">
                    @if ($twoFactorEnabled)
                        Your account is protected. Every login asks for a 6-digit code from your authenticator app.
                    @elseif ($pendingConfirmation)
                        Finish the steps below. Until then, login does <strong>not</strong> ask for a code.
                    @else
                        Login only needs your password. Turn this on to also require a code from your phone.
                    @endif
                </p>
            </div>

            <button type="button"
                    class="switch"
                    role="switch"
                    aria-checked="{{ $switchOn ? 'true' : 'false' }}"
                    aria-label="Two-factor authentication"
                    data-open-modal="{{ $switchOn ? 'two-factor-disable-modal' : 'two-factor-enable-modal' }}">
                <span class="switch-knob"></span>
            </button>
        </div>

        @if ($pendingConfirmation)
            <hr class="divider">

            @if ($errors->confirmTwoFactorAuthentication->any())
                <div class="alert alert-error" role="alert">{{ $errors->confirmTwoFactorAuthentication->first() }}</div>
            @endif

            <ol class="steps">
                <li>
                    <strong>Install an authenticator app on your phone</strong>
                    <div class="muted">Google Authenticator, Microsoft Authenticator, Authy or 1Password.</div>
                </li>
                <li>
                    <strong>In the app, tap "+" / "Scan a QR code" and point your camera at this code</strong>
                    <div class="qr" style="margin-top:10px">{!! $user->twoFactorQrCodeSvg() !!}</div>
                    <div class="hint">Can't scan? Choose "Enter a setup key" in the app and type:
                        <span class="mono">{{ decrypt($user->two_factor_secret) }}</span></div>
                </li>
                <li>
                    <strong>Type the 6-digit code the app now shows</strong>
                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="row" style="justify-content:flex-start;align-items:flex-end;margin-top:8px">
                        @csrf
                        <div style="width:200px">
                            <label for="code" class="sr-only">6-digit code</label>
                            <input id="code" type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6"
                                   placeholder="123456" autocomplete="one-time-code" required autofocus>
                        </div>
                        <button type="submit" class="btn">Turn on 2FA</button>
                    </form>
                </li>
            </ol>
        @endif

        @if ($twoFactorEnabled)
            @if ($showRecoveryCodes)
                <hr class="divider">
                <p><strong>Save these recovery codes.</strong> If you lose your phone, each code lets you log in once.</p>
                <div class="codes mono">
                    @foreach ($user->recoveryCodes() as $code)
                        <div>{{ $code }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}" style="margin-top:16px">
                @csrf
                <button type="submit" class="btn btn-secondary">Show new recovery codes</button>
            </form>
        @endif
    </div>

    <dialog id="two-factor-enable-modal" class="modal" @if ($reopenModal === 'enable') data-autoopen @endif>
        <form method="POST" action="{{ route('profile.two-factor.enable') }}">
            @csrf
            <h2>Turn on two-factor authentication</h2>
            <p class="muted">For your security, enter your password to continue.</p>
            @include('profile.partials.two-factor-password', ['id' => 'enable-password', 'showError' => $reopenModal === 'enable'])
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
                <button type="submit" class="btn">Continue</button>
            </div>
        </form>
    </dialog>

    <dialog id="two-factor-disable-modal" class="modal" @if ($reopenModal === 'disable') data-autoopen @endif>
        <form method="POST" action="{{ route('profile.two-factor.disable') }}">
            @csrf
            @method('DELETE')
            <h2>{{ $pendingConfirmation ? 'Cancel 2FA setup' : 'Turn off two-factor authentication' }}</h2>
            <p class="muted">
                @if ($pendingConfirmation)
                    Enter your password to cancel the setup.
                @else
                    Your account will be protected by your password only. Enter your password to confirm.
                @endif
            </p>
            @include('profile.partials.two-factor-password', ['id' => 'disable-password', 'showError' => $reopenModal === 'disable'])
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
                <button type="submit" class="btn btn-danger">{{ $pendingConfirmation ? 'Cancel setup' : 'Turn off' }}</button>
            </div>
        </form>
    </dialog>

    <script>
        (function () {
            document.querySelectorAll('[data-open-modal]').forEach(function (trigger) {
                trigger.addEventListener('click', function () {
                    var modal = document.getElementById(trigger.dataset.openModal);
                    modal.showModal();
                    modal.querySelector('input[type=password]').focus();
                });
            });

            document.querySelectorAll('dialog.modal').forEach(function (modal) {
                modal.querySelectorAll('[data-close-modal]').forEach(function (btn) {
                    btn.addEventListener('click', function () { modal.close(); });
                });
                modal.addEventListener('click', function (e) {
                    if (e.target === modal) modal.close();
                });
                if (modal.hasAttribute('data-autoopen')) {
                    modal.showModal();
                }
            });
        })();
    </script>
@endsection
