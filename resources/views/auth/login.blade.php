@extends('layouts.studio')

@section('title', 'Sign In — AI Builds My Website')

@section('content')
<div class="studio-cream-aurora py-16 px-4">
    <div class="max-w-md mx-auto bg-white rounded-3xl border border-purple-200/80 shadow-xl p-8">
        <div class="mb-6">
            <p class="text-xs font-bold uppercase tracking-widest text-violet-700 mb-1">Welcome Back</p>
            <h1 class="font-display text-3xl font-bold text-[#141029]">Sign in to your studio</h1>
            <p class="text-sm text-[#5a5275] mt-1">Manage your businesses, verified data, and published websites.</p>
        </div>

        <form action="{{ route('login.submit') }}" method="POST" class="space-y-5">
            @csrf

            <div>
                <label for="email" class="block text-sm font-semibold text-[#141029] mb-1.5">Email address</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" autocorrect="off" autocapitalize="none" spellcheck="false" class="studio-input" data-error="login-email-error">
                <p id="login-email-error" class="field-error-msg">Please enter a valid email address.</p>
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-[#141029] mb-1.5">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password" class="studio-input" data-error="login-password-error">
                <p id="login-password-error" class="field-error-msg">Password is required.</p>
            </div>

            <div class="flex items-center gap-2">
                <input type="checkbox" id="remember" name="remember" class="w-4 h-4 accent-violet-600 rounded">
                <label for="remember" class="text-sm text-[#5a5275]">Keep me signed in</label>
            </div>

            <button type="submit" class="w-full min-h-[48px] rounded-full bg-gradient-to-r from-[#211942] via-violet-700 to-fuchsia-600 text-white font-semibold hover:opacity-95 transition shadow-md cursor-pointer">
                Sign In
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-[#5a5275]">
            New to AI Builds My Website?
            <a href="{{ route('register') }}" class="font-semibold text-violet-700 hover:underline">Create an account</a>
        </p>
    </div>
</div>
@endsection
