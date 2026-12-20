@extends('layouts.app')

@section('title', 'AI Beauty - Intelligent Cosmetics & Skincare Matching')

@section('content')
<!-- Hero Section -->
<div class="relative overflow-hidden bg-stone-900 py-20 lg:py-28 text-white">
    <div class="absolute inset-0 opacity-20">
        <img src="https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=1600&auto=format&fit=crop&q=80"
             alt="Cosmetics background"
             class="w-full h-full object-cover">
    </div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-rose-500/20 text-rose-300 border border-rose-500/30 mb-6">
                ✨ Next-Gen Skin & Shade Diagnostics
            </span>
            <h1 class="font-serif text-4xl sm:text-5xl lg:text-6xl font-bold tracking-tight leading-tight">
                Beauty Formulated For Your Exact Skin.
            </h1>
            <p class="mt-6 text-stone-300 text-base sm:text-lg leading-relaxed">
                Personalized foundation shades, serums, and routines mapped to your undertone, skin concerns, and finish preferences.
            </p>
            <div class="mt-8 flex flex-wrap gap-4">
                <a href="{{ route('products.index') }}"
                   class="px-6 py-3.5 rounded-full text-sm font-semibold bg-rose-600 hover:bg-rose-700 text-white shadow-lg transition">
                    Explore All 30+ Products
                </a>
                @auth
                    <a href="{{ route('profile') }}"
                       class="px-6 py-3.5 rounded-full text-sm font-semibold bg-white/10 hover:bg-white/20 text-white border border-white/20 transition">
                        My Beauty Profile
                    </a>
                @else
                    <a href="{{ route('register') }}"
                       class="px-6 py-3.5 rounded-full text-sm font-semibold bg-white/10 hover:bg-white/20 text-white border border-white/20 transition">
                        Create Free Profile
                    </a>
                @endauth
            </div>
        </div>
    </div>
</div>

<!-- Categories Grid -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="flex items-center justify-between mb-8">
        <div>
            <h2 class="font-serif text-2xl sm:text-3xl font-bold text-stone-900">Explore by Category</h2>
            <p class="text-xs sm:text-sm text-stone-500 mt-1">Curated formulations by cosmetic scientists</p>
        </div>
        <a href="{{ route('products.index') }}" class="text-xs sm:text-sm font-semibold text-rose-600 hover:text-rose-700">View Catalog &rarr;</a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
        @foreach($categories as $cat)
            <a href="{{ route('products.index', ['category' => $cat]) }}"
               class="p-4 rounded-2xl bg-white border border-stone-200 hover:border-rose-300 hover:shadow-sm transition text-center group">
                <span class="block text-sm font-semibold text-stone-800 group-hover:text-rose-600 transition">{{ $cat }}</span>
                <span class="text-[11px] text-stone-400 mt-1 block">Formulas</span>
            </a>
        @endforeach
    </div>
</div>

<!-- Featured Products Section -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-20">
    <div class="flex items-center justify-between mb-8">
        <div>
            <h2 class="font-serif text-2xl sm:text-3xl font-bold text-stone-900">Top Rated Beauty Picks</h2>
            <p class="text-xs sm:text-sm text-stone-500 mt-1">Highest rated serums, foundations, and essentials</p>
        </div>
        <a href="{{ route('products.index') }}" class="text-xs sm:text-sm font-semibold text-rose-600 hover:text-rose-700">See All &rarr;</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
        @foreach($featuredProducts as $product)
            @include('products.card', ['product' => $product])
        @endforeach
    </div>
</div>
@endsection

