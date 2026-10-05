@extends('layouts.app')

@section('title', 'Beauty Catalog - AI Beauty')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="font-serif text-3xl sm:text-4xl font-bold text-stone-900 tracking-tight">Explore Beauty Catalog</h1>
        <p class="mt-2 text-stone-600 text-sm max-w-2xl">
            Browse intelligent formulations across complexion, skincare, lips, and sun protection.
        </p>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white p-5 rounded-2xl border border-stone-200 shadow-sm mb-8">
        <form method="GET" action="{{ route('products.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1">Search Products</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Name, brand, etc..."
                       class="w-full px-3 py-2 text-sm rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1">Category</label>
                <select name="category" onchange="this.form.submit()" class="w-full px-3 py-2 text-sm rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-stone-500 mb-1">Skin Type</label>
                <select name="skin_type" onchange="this.form.submit()" class="w-full px-3 py-2 text-sm rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
                    <option value="">Any Skin Type</option>
                    <option value="Dry" {{ request('skin_type') === 'Dry' ? 'selected' : '' }}>Dry</option>
                    <option value="Oily" {{ request('skin_type') === 'Oily' ? 'selected' : '' }}>Oily</option>
                    <option value="Combination" {{ request('skin_type') === 'Combination' ? 'selected' : '' }}>Combination</option>
                    <option value="Normal" {{ request('skin_type') === 'Normal' ? 'selected' : '' }}>Normal</option>
                    <option value="Sensitive" {{ request('skin_type') === 'Sensitive' ? 'selected' : '' }}>Sensitive</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="w-full py-2 px-4 bg-stone-900 hover:bg-stone-800 text-white text-sm font-semibold rounded-xl transition">
                    Filter
                </button>
                @if(request()->anyFilled(['search', 'category', 'skin_type']))
                    <a href="{{ route('products.index') }}" class="py-2 px-3 bg-stone-100 hover:bg-stone-200 text-stone-600 text-sm font-medium rounded-xl transition">✕</a>
                @endif
            </div>
        </form>

        <div class="flex flex-wrap gap-2 mt-4 pt-4 border-t border-stone-100">
            <a href="{{ route('products.index') }}" class="px-3 py-1 text-xs rounded-full transition {{ !request('category') ? 'bg-rose-600 text-white font-medium' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                All Products
            </a>
            @foreach($categories as $cat)
                <a href="{{ route('products.index', ['category' => $cat]) }}"
                   class="px-3 py-1 text-xs rounded-full transition {{ request('category') === $cat ? 'bg-rose-600 text-white font-medium' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                    {{ $cat }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Products Grid -->
    @if($products->isEmpty())
        <div class="text-center py-16 bg-white rounded-2xl border border-stone-200 p-8">
            <h3 class="font-serif text-xl font-bold text-stone-800">No products found</h3>
            <p class="text-stone-500 text-sm mt-1">Try relaxing your search terms or filters.</p>
            <a href="{{ route('products.index') }}" class="inline-block mt-4 text-sm font-semibold text-rose-600 hover:text-rose-700">Clear all filters</a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            @foreach($products as $product)
                @include('products.card', ['product' => $product])
            @endforeach
        </div>

        <div class="mt-10">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection
