<div class="field">
    <label for="{{ $id }}">Password</label>
    <input id="{{ $id }}" type="password" name="password" required autocomplete="current-password">
    @if ($showError && $errors->twoFactorToggle->has('password'))
        <div class="error" role="alert">{{ $errors->twoFactorToggle->first('password') }}</div>
    @endif
</div>
