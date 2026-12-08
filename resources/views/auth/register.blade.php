@extends('layouts.studio')

@section('title', 'Create Account — AI Builds My Website')

@section('content')
<div class="studio-cream-aurora py-16 px-4">
    <div class="max-w-md mx-auto bg-white rounded-3xl border border-purple-200/80 shadow-xl p-8">
        <div class="mb-6">
            <p class="text-xs font-bold uppercase tracking-widest text-fuchsia-700 mb-1">Get Started</p>
            <h1 class="font-display text-3xl font-bold text-[#141029]">Create your studio account</h1>
            <p class="text-sm text-[#5a5275] mt-1">Build, edit, and publish websites for one or more businesses.</p>
        </div>

        <form action="{{ route('register.submit') }}" method="POST" class="space-y-5">
            @csrf

            <div>
                <label for="name" class="block text-sm font-semibold text-[#141029] mb-1.5">Your name</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required autocomplete="name" class="studio-input" data-error="reg-name-error">
                <p id="reg-name-error" class="field-error-msg">Please enter your name.</p>
            </div>

            <div>
                <label for="email" class="block text-sm font-semibold text-[#141029] mb-1.5">Email address</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" autocorrect="off" autocapitalize="none" spellcheck="false" class="studio-input" data-error="reg-email-error">
                <p id="reg-email-error" class="field-error-msg">Enter an email address like owner@example.com.</p>
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-[#141029] mb-1.5">Password (minimum 8 characters)</label>
                <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" class="studio-input" data-error="reg-pass-error">
                <p id="reg-pass-error" class="field-error-msg">Password must be at least 8 characters.</p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-[#141029] mb-1.5">Confirm password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password" class="studio-input">
            </div>

            <button type="submit" class="w-full min-h-[48px] rounded-full bg-gradient-to-r from-violet-700 to-fuchsia-600 text-white font-semibold hover:opacity-95 transition shadow-md cursor-pointer">
                Create Account &amp; Start
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-[#5a5275]">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-violet-700 hover:underline">Sign in</a>
        </p>
    </div>
</div>
@endsection
