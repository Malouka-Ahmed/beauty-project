<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    /**
     * Display the authenticated user's wishlist page.
     */
    public function index()
    {
        $user = Auth::user();
        $wishlistProducts = $user->wishlist()
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->latest('wishlists.created_at')
            ->paginate(12);

        return view('wishlist.index', compact('wishlistProducts'));
    }

    /**
     * Add a product to the user's wishlist.
     */
    public function store(Request $request, string $productId)
    {
        $product = Product::findOrFail($productId);
        $user = Auth::user();

        if (! $user->hasInWishlist($product)) {
            $user->wishlist()->attach($product->id);
            $message = 'Added to your wishlist!';
        } else {
            $message = 'Already in your wishlist.';
        }

        if ($request->wantsJson()) {
            return response()->json(['status' => 'added', 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    /**
     * Remove a product from the user's wishlist.
     */
    public function destroy(Request $request, string $productId)
    {
        $product = Product::findOrFail($productId);
        $user = Auth::user();

        $user->wishlist()->detach($product->id);

        if ($request->wantsJson()) {
            return response()->json(['status' => 'removed', 'message' => 'Removed from your wishlist.']);
        }

        return back()->with('success', 'Removed from your wishlist.');
    }

    /**
     * Toggle a product in wishlist.
     */
    public function toggle(Request $request, string $productId)
    {
        $product = Product::findOrFail($productId);
        $user = Auth::user();

        if ($user->hasInWishlist($product)) {
            $user->wishlist()->detach($product->id);
            $isWishlisted = false;
            $message = 'Removed from your wishlist.';
        } else {
            $user->wishlist()->attach($product->id);
            $isWishlisted = true;
            $message = 'Added to your wishlist!';
        }

        if ($request->wantsJson()) {
            return response()->json(['isWishlisted' => $isWishlisted, 'message' => $message]);
        }

        return back()->with('success', $message);
    }
}
