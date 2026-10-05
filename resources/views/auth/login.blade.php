@extends('layouts.app')

@section('title', 'Sign In - AI Beauty')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 bg-white p-8 sm:p-10 rounded-2xl shadow-sm border border-stone-200">
        <div class="text-center">
            <h2 class="font-serif text-3xl font-bold tracking-tight text-stone-900">Welcome Back</h2>
            <p class="mt-2 text-sm text-stone-500">
                Log in to access your beauty profile, reviews, and wishlist.
            </p>
        </div>

        <form class="mt-8 space-y-6" action="{{ route('login') }}" method="POST">
            @csrf

            <div class="space-y-4">
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1">Email Address</label>
                    <input id="email" name="email" type="email" autocomplete="email" required
                           value="{{ old('email') }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-rose-500 text-sm @error('email') border-red-500 @enderror"
                           placeholder="you@example.com">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1">Password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                           class="w-full px-4 py-2.5 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-rose-500 text-sm @error('password') border-red-500 @enderror"
                           placeholder="••••••••">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="flex items-center gap-2 text-stone-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 text-rose-600 rounded border-stone-300 focus:ring-rose-500">
                        <span>Remember me</span>
                    </label>
                </div>
            </div>

            <button type="submit"
                    class="w-full py-3 px-4 rounded-xl text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-500 shadow-sm transition">
                Sign In
            </button>
        </form>

        <div class="border-t border-stone-100 pt-6 text-center text-sm text-stone-500">
            Don't have an account yet?
            <a href="{{ route('register') }}" class="font-semibold text-rose-600 hover:text-rose-700">Create your account</a>
        </div>

        <div class="bg-rose-50/60 p-4 rounded-xl border border-rose-100 text-xs text-stone-600 space-y-1">
            <p class="font-semibold text-rose-900">Demo Account Credentials:</p>
            <p>Email: <code class="text-rose-700 font-mono">demo@example.com</code></p>
            <p>Password: <code class="text-rose-700 font-mono">password</code></p>
        </div>
    </div>
</div>
@endsection
