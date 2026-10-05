@extends('layouts.app')

@section('title', 'Create Account - AI Beauty')

@section('content')
<div class="min-h-[75vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 bg-white p-8 sm:p-10 rounded-2xl shadow-sm border border-stone-200">
        <div class="text-center">
            <h2 class="font-serif text-3xl font-bold tracking-tight text-stone-900">Create Account</h2>
            <p class="mt-2 text-sm text-stone-500">
                Join AI Beauty to save your skin profile, review items, and curate your wishlist.
            </p>
        </div>

        <form class="mt-8 space-y-5" action="{{ route('register') }}" method="POST">
            @csrf

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1">Full Name</label>
                <input id="name" name="name" type="text" autocomplete="name" required
                       value="{{ old('name') }}"
                       class="w-full px-4 py-2.5 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-rose-500 text-sm @error('name') border-red-500 @enderror"
                       placeholder="e.g. Maya Patel">
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1">Email Address</label>
                <input id="email" name="email" type="email" autocomplete="email" required
                       value="{{ old('email') }}"
                       class="w-full px-4 py-2.5 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-rose-500 text-sm @error('email') border-red-500 @enderror"
                       placeholder="maya@example.com">
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1">Password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required
                       class="w-full px-4 py-2.5 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-rose-500 text-sm @error('password') border-red-500 @enderror"
                       placeholder="At least 8 characters">
                @error('password')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                       class="w-full px-4 py-2.5 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-rose-500 text-sm"
                       placeholder="Repeat password">
            </div>

            <button type="submit"
                    class="w-full py-3 px-4 rounded-xl text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-500 shadow-sm transition">
                Create Account
            </button>
        </form>

        <div class="border-t border-stone-100 pt-6 text-center text-sm text-stone-500">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-rose-600 hover:text-rose-700">Sign in</a>
        </div>
    </div>
</div>
@endsection
