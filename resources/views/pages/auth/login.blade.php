<x-layouts::auth.login :title="__('Log in')">
    <div class="estate-login__form-area">
        <x-auth-session-status class="text-center" :status="session('status')" />

        @if ($errors->any())
            <div class="estate-login__error" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login', [], false) }}" class="estate-login__form">
            @csrf

            <div class="w-full">
                <flux:input
                    name="man_no"
                    :label="__('Man Number')"
                    :value="old('man_no')"
                    type="text"
                    autocomplete="username"
                    required
                    autofocus
                />
                @error('man_no')
                    <span class="estate-login__field-error mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            <div class="relative">
                <flux:input
                    name="password"
                    :label="config('windows-login.enabled') ? __('Windows password') : __('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    viewable
                />

                <div class="estate-login__password-help">
                    @error('password')
                        <span class="estate-login__field-error">{{ $message }}</span>
                    @else
                        <span></span>
                    @enderror

                    @if (config('windows-login.enabled'))
                        <span>{{ __('Use your Active Directory password.') }}</span>
                    @elseif (Route::has('password.request'))
                        <flux:link :href="route('password.request')" wire:navigate>
                            {{ __('Forgot your password?') }}
                        </flux:link>
                    @endif
                </div>
            </div>

            <div class="flex items-center justify-between">
                <flux:checkbox
                    name="remember"
                    :label="__('Remember me')"
                    :checked="old('remember')"
                />
            </div>

            <div class="pt-2">
                <flux:button
                    variant="primary"
                    type="submit"
                    class="estate-login__submit w-full justify-center"
                    data-test="login-button"
                >
                    {{ __('Log in') }}
                </flux:button>
            </div>

            @if (Route::has('register'))
                <div class="estate-login__register">
                    {{ __("Don't have an account?") }}
                    <flux:link :href="route('register')" wire:navigate>
                        {{ __('Register') }}
                    </flux:link>
                </div>
            @endif
        </form>
    </div>
</x-layouts::auth.login>
