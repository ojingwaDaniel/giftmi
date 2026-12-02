@extends('layouts.auth')

@section('title', 'Sign in')
@section('eyebrow', 'Welcome back')
@section('heading', 'Good to have you here.')
@section('intro', 'Sign in to find something meaningful, or pick up where your last thoughtful moment left off.')

@section('content')
    @if (session('status'))
        <p class="mb-5 rounded-xl border border-[#C7D7C7] bg-[#EDF3EA] px-4 py-3 text-sm text-[#183E35]">{{ session('status') }}</p>
    @endif

    <form method="post" action="{{ route('login.store') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="mb-2 block text-sm font-semibold text-[#343A34]">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus
                class="w-full rounded-xl border border-[#DDD7C9] bg-white px-4 py-3.5 text-sm text-[#242824] outline-none transition placeholder:text-[#A0A096] focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10"
                placeholder="you@example.com" aria-describedby="email-error">
            @error('email')
                <p id="email-error" class="mt-2 text-xs font-medium text-[#A33C32]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="mb-2 flex items-center justify-between gap-3">
                <label for="password" class="block text-sm font-semibold text-[#343A34]">Password</label>
            </div>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                class="w-full rounded-xl border border-[#DDD7C9] bg-white px-4 py-3.5 text-sm text-[#242824] outline-none transition placeholder:text-[#A0A096] focus:border-[#183E35] focus:ring-4 focus:ring-[#183E35]/10"
                placeholder="Enter your password" aria-describedby="password-error">
            @error('password')
                <p id="password-error" class="mt-2 text-xs font-medium text-[#A33C32]">{{ $message }}</p>
            @enderror
        </div>

        <label for="remember" class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-[#646A62]">
            <input id="remember" type="checkbox" name="remember" value="1" class="size-4 rounded border-[#C8C4B8] accent-[#183E35] focus:ring-[#183E35]">
            Keep me signed in
        </label>

        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#183E35] px-5 py-3.5 text-sm font-semibold text-white shadow-[0_8px_22px_-12px_rgba(24,62,53,.8)] transition hover:bg-[#245447] focus:outline-none focus:ring-4 focus:ring-[#183E35]/20">
            Sign in <span aria-hidden="true">→</span>
        </button>
    </form>

    <p class="mt-7 text-center text-sm text-[#73776F]">New to Merrivanta? <a href="{{ route('register', ['account_type' => 'customer']) }}" class="font-semibold text-[#183E35] underline decoration-[#D9B879] decoration-2 underline-offset-4 hover:text-[#8A7448]">Create an account</a></p>
@endsection
