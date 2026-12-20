<div class="bg-white rounded-2xl border border-stone-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col group">
    <!-- Image & Wishlist -->
    <div class="relative aspect-square bg-stone-100 overflow-hidden">
        <img src="{{ $product->image ?: 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=600&auto=format&fit=crop&q=80' }}"
             alt="{{ $product->name }}"
             class="w-full h-full object-cover group-hover:scale-105 transition duration-300">

        <!-- Category Badge -->
        <span class="absolute top-3 left-3 bg-white/90 backdrop-blur-sm px-2.5 py-1 rounded-full text-[11px] font-semibold text-stone-700 tracking-wide shadow-sm">
            {{ $product->category }}
        </span>

        <!-- Wishlist Button -->
        @auth
            <form action="{{ route('wishlist.store', $product->id) }}" method="POST" class="absolute top-3 right-3">
                @csrf
                @if(auth()->user()->hasInWishlist($product))
                    <button type="submit" formaction="{{ route('wishlist.destroy', $product->id) }}" class="w-8 h-8 rounded-full bg-rose-500 text-white flex items-center justify-center shadow-md hover:bg-rose-600 transition" title="Remove from wishlist">
                        @method('DELETE')
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                    </button>
                @else
                    <button type="submit" class="w-8 h-8 rounded-full bg-white/90 backdrop-blur-sm text-stone-600 hover:text-rose-600 flex items-center justify-center shadow-sm hover:bg-white transition" title="Add to wishlist">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                    </button>
                @endif
            </form>
        @else
            <a href="{{ route('login') }}" class="absolute top-3 right-3 w-8 h-8 rounded-full bg-white/90 backdrop-blur-sm text-stone-400 hover:text-rose-600 flex items-center justify-center shadow-sm" title="Login to save">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
            </a>
        @endauth
    </div>

    <!-- Details -->
    <div class="p-5 flex flex-col flex-grow">
        <div class="flex items-center justify-between text-xs text-stone-500 mb-1">
            <span class="font-medium tracking-wider uppercase text-rose-700">{{ $product->brand }}</span>
            <div class="flex items-center gap-1 font-semibold text-amber-600">
                <span>★</span>
                <span>{{ $product->reviews_avg_rating ? number_format($product->reviews_avg_rating, 1) : number_format($product->average_rating, 1) }}</span>
                <span class="text-stone-400 font-normal">({{ $product->reviews_count ?? $product->reviews()->count() }})</span>
            </div>
        </div>

        <h3 class="font-medium text-stone-900 text-sm line-clamp-2 hover:text-rose-600 transition mb-2">
            <a href="{{ route('products.show', $product->id) }}">{{ $product->name }}</a>
        </h3>

        <!-- Tags -->
        <div class="flex flex-wrap gap-1.5 mb-4 mt-auto">
            @if($product->skin_type)
                <span class="bg-stone-100 text-stone-600 text-[10px] px-2 py-0.5 rounded">{{ $product->skin_type }}</span>
            @endif
            @if($product->finish)
                <span class="bg-rose-50 text-rose-700 text-[10px] px-2 py-0.5 rounded">{{ $product->finish }}</span>
            @endif
        </div>

        <div class="pt-3 border-t border-stone-100 flex items-center justify-between">
            <span class="font-serif text-lg font-bold text-stone-900">${{ number_format($product->price, 2) }}</span>
            <a href="{{ route('products.show', $product->id) }}"
               class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-stone-900 hover:bg-stone-800 text-white transition">
                View Product
            </a>
        </div>
    </div>
</div>
