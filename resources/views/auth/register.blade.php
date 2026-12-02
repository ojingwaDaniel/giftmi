@extends('layouts.auth')

@section('title', 'Create your account')
@section('eyebrow', 'Join the Giftmi community')
@section('heading', 'How will you use Giftmi?')
@section('intro', 'Choose the experience that fits you. You can always explore the marketplace either way.')

@section('content')
    <form method="post" action="{{ route('register.store') }}" class="space-y-4">
        @csrf

        <fieldset class="mb-7">
            <legend class="mb-3 text-sm font-semibold text-[#343A34]">I’m here as a</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="group relative flex cursor-pointer gap-3 rounded-2xl border border-[#183E35]/20 bg-[#F6F7F2] p-4 transition has-[:checked]:border-[#183E35] has-[:checked]:bg-[#EEF2EC] has-[:checked]:ring-2 has-[:checked]:ring-[#183E35]/10">
                    <input type="radio" name="account_type" value="customer" @checked(old('account_type', request()->query('account_type', 'customer')) === 'customer') required class="mt-1 size-4 accent-[#183E35]">
                    <span><span class="block text-sm font-semibold text-[#183E35]">A customer</span><span class="mt-1 block text-xs leading-5 text-[#73776F]">Discover and save thoughtful gifts.</span></span>
                </label>
                <label class="group relative flex cursor-pointer gap-3 rounded-2xl border border-[#D9B879]/60 bg-[#FBF8EF] p-4 transition has-[:checked]:border-[#183E35] has-[:checked]:bg-[#EEF2EC] has-[:checked]:ring-2 has-[:checked]:ring-[#183E35]/10">
                    <input type="radio" name="account_type" value="seller" @checked(old('account_type', request()->query('account_type')) === 'seller') required class="mt-1 size-4 accent-[#183E35]">
                    <span><span class="block text-sm font-semibold text-[#183E35]">A seller</span><span class="mt-1 block text-xs leading-5 text-[#73776F]">Apply to bring your products or services to Giftmi.</span></span>
                </label>
            </div>
            @error('account_type')
                <p class="mt-2 text-xs font-medium text-[#A33C32]">{{ $message }}</p>
            @enderror
        </fieldset>

        <div>
            <label for="name" class="mb-2 block text-sm font-semibold text-[#343A34]">Full name</label>
            <input id="name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"
                class="w-full rounded-xl border border-[#DDD7C9] bg-white px-4 py-3.5 text-sm text-[#242824] outline-none transition placeholder:text-[#A0A096] focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10"
                placeholder="Your name" aria-describedby="name-error">
            @error('name')
                <p id="name-error" class="mt-2 text-xs font-medium text-[#A33C32]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="mb-2 block text-sm font-semibold text-[#343A34]">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                class="w-full rounded-xl border border-[#DDD7C9] bg-white px-4 py-3.5 text-sm text-[#242824] outline-none transition placeholder:text-[#A0A096] focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10"
                placeholder="you@example.com" aria-describedby="email-error">
            @error('email')
                <p id="email-error" class="mt-2 text-xs font-medium text-[#A33C32]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-2 block text-sm font-semibold text-[#343A34]">Password</label>
            <input id="password" type="password" name="password" required minlength="12" autocomplete="new-password"
                class="w-full rounded-xl border border-[#DDD7C9] bg-white px-4 py-3.5 text-sm text-[#242824] outline-none transition placeholder:text-[#A0A096] focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10"
                placeholder="At least 12 characters" aria-describedby="password-error">
        </div>

        <div>
            <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-[#343A34]">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                class="w-full rounded-xl border border-[#DDD7C9] bg-white px-4 py-3.5 text-sm text-[#242824] outline-none transition placeholder:text-[#A0A096] focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10"
                placeholder="Enter your password again">
            @error('password')
                <p id="password-error" class="mt-2 text-xs font-medium text-[#A33C32]">{{ $message }}</p>
            @enderror
        </div>

        <p class="pt-1 text-xs leading-5 text-[#85877F]">By creating an account, you agree to use Giftmi to make every moment a little more meaningful.</p>

        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#183E35] px-5 py-3.5 text-sm font-semibold text-white shadow-[0_8px_22px_-12px_rgba(24,62,53,.8)] transition hover:bg-[#245447] focus:outline-none focus:ring-4 focus:ring-[#183E35]/20">
            Create account <span aria-hidden="true">→</span>
        </button>
    </form>

    <div class="my-6 flex items-center gap-4 text-xs text-[#89928B]"><span class="h-px flex-1 bg-[#E7E0D2]"></span><span>OR</span><span class="h-px flex-1 bg-[#E7E0D2]"></span></div>
    <a href="{{ route('auth.google.redirect', ['account_type' => request()->query('account_type') === 'seller' ? 'seller' : 'customer']) }}" class="inline-flex w-full items-center justify-center gap-3 rounded-xl border border-[#DDD7C9] bg-white px-5 py-3.5 text-sm font-semibold text-[#343A34] transition hover:border-[#183E35] hover:bg-[#FCFBF8] focus:outline-none focus:ring-4 focus:ring-[#183E35]/10"><svg viewBox="0 0 48 48" aria-hidden="true" class="size-5"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z" transform="translate(0 4)"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.76 7.18l7.73 6C44.42 38.01 46.98 31.86 46.98 24.55Z"/><path fill="#FBBC05" d="M10.53 28.59a14.4 14.4 0 0 1 0-9.18l-7.98-6.2a23.9 23.9 0 0 0 0 21.58l7.98-6.2Z" transform="translate(0 4)"/><path fill="#34A853" d="M24 48c6.48 0 11.94-2.13 15.92-5.8l-7.73-6c-2.14 1.44-4.88 2.3-8.19 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z" transform="translate(0 -2)"/></svg>Continue with Google</a>

    <p class="mt-7 text-center text-sm text-[#73776F]">Already have an account? <a href="{{ route('login') }}" class="font-semibold text-[#183E35] underline decoration-[#D9B879] decoration-2 underline-offset-4 hover:text-[#8A7448]">Sign in</a></p>
@endsection
