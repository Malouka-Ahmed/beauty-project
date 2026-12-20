@extends('layouts.app')

@section('title', 'My Beauty Profile - AI Beauty')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="font-serif text-3xl font-bold text-stone-900">Beauty Profile & Space</h1>
        <p class="text-sm text-stone-600">Manage your skin characteristics, target concerns, reviews, and saved products.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div class="lg:col-span-5 space-y-6">
            @include('profile.profile-form')
        </div>

        <div class="lg:col-span-7 space-y-8">
            @include('profile.wishlist-tab')
            @include('profile.reviews-tab')
        </div>
    </div>
</div>
@endsection

