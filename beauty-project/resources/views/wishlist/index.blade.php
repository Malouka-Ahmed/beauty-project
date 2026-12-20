@extends('layouts.app')

@section('title', 'My Saved Wishlist - AI Beauty')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="font-serif text-3xl font-bold text-stone-900">My Wishlist</h1>
        <p class="text-sm text-stone-600 mt-1">Products saved to your beauty collection</p>
    </div>

    @if($wishlistProducts->isEmpty())
        <div class="bg-white rounded-3xl border border-stone-200 p-12 text-center shadow-sm">
            <h3 class="font-serif text-xl font-bold text-stone-900 mb-2">Your wishlist is empty</h3>
            <p class="text-sm text-stone-500 max-w-sm mx-auto mb-6">Explore our curated catalog to save formulas matched to your skin profile.</p>
            <a href="{{ route('products.index') }}" class="inline-block px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 transition">
                Browse Products
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            @foreach($wishlistProducts as $product)
                @include('products.card', ['product' => $product])
            @endforeach
        </div>

        <div class="mt-8">
            {{ $wishlistProducts->links() }}
        </div>
    @endif
</div>
@endsection

