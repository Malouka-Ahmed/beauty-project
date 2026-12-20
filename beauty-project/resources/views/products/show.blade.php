@extends('layouts.app')

@section('title', $product->name . ' - AI Beauty')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <nav class="flex items-center gap-2 text-xs text-stone-500 mb-6">
        <a href="{{ route('home') }}" class="hover:text-rose-600">Home</a>
        <span>/</span>
        <a href="{{ route('products.index') }}" class="hover:text-rose-600">Products</a>
        <span>/</span>
        <a href="{{ route('products.index', ['category' => $product->category]) }}" class="hover:text-rose-600">{{ $product->category }}</a>
        <span>/</span>
        <span class="text-stone-800 font-medium truncate max-w-xs">{{ $product->name }}</span>
    </nav>

    @include('products.details-card')

    <div id="reviews-section" class="grid grid-cols-1 lg:grid-cols-12 gap-10">
        <div class="lg:col-span-5">
            @include('products.review-form', ['product' => $product, 'userReview' => $userReview])
        </div>
        <div class="lg:col-span-7">
            @include('products.reviews-list', ['product' => $product, 'averageRating' => $averageRating, 'totalReviews' => $totalReviews])
        </div>
    </div>
</div>
@endsection

