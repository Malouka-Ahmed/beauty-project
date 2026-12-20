<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Display a listing of products with optional search and filters.
     */
    public function index(Request $request)
    {
        $query = Product::query()->withAvg('reviews', 'rating')->withCount('reviews');

        // Optional search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Category filter
        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        // Skin type filter
        if ($skinType = $request->input('skin_type')) {
            $query->where(function ($q) use ($skinType) {
                $q->where('skin_type', 'like', "%{$skinType}%")
                  ->orWhere('skin_type', 'like', '%All%');
            });
        }

        // Undertone filter
        if ($undertone = $request->input('undertone')) {
            $query->where(function ($q) use ($undertone) {
                $q->where('undertone', $undertone)
                  ->orWhere('undertone', 'All');
            });
        }

        // Sorting
        $sort = $request->input('sort', 'latest');
        if ($sort === 'price_asc') {
            $query->orderBy('price', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('price', 'desc');
        } elseif ($sort === 'rating') {
            $query->orderByDesc('reviews_avg_rating');
        } else {
            $query->latest();
        }

        $products = $query->paginate(12)->withQueryString();

        $categories = [
            'Foundation',
            'Concealer',
            'Blush',
            'Bronzer',
            'Lipstick',
            'Cleanser',
            'Moisturizer',
            'Serum',
            'Sunscreen',
        ];

        return view('products.index', compact('products', 'categories'));
    }

    /**
     * Display product details.
     */
    public function show(string $id)
    {
        $product = Product::with(['reviews.user'])->findOrFail($id);

        $averageRating = round((float) $product->reviews()->avg('rating'), 1);
        $totalReviews = $product->reviews()->count();

        // Check if current user has wishlisted
        $isWishlisted = auth()->check() ? auth()->user()->hasInWishlist($product) : false;

        // Check if user already reviewed
        $userReview = auth()->check() ? $product->reviews()->where('user_id', auth()->id())->first() : null;

        // Suggested / related products in same category
        $relatedProducts = Product::where('category', $product->category)
            ->where('id', '!=', $product->id)
            ->inRandomOrder()
            ->limit(4)
            ->get();

        return view('products.show', compact('product', 'averageRating', 'totalReviews', 'isWishlisted', 'userReview', 'relatedProducts'));
    }
}
