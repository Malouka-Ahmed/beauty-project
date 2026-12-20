<div class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-8 shadow-sm">
    <div class="flex items-center justify-between mb-6 pb-4 border-b border-stone-100">
        <div>
            <h3 class="font-serif text-xl font-bold text-stone-900">Saved Wishlist</h3>
            <p class="text-xs text-stone-500">Products you are interested in trying</p>
        </div>
        <a href="{{ route('wishlist.index') }}" class="text-xs font-semibold text-rose-600 hover:text-rose-700">View All ({{ $user->wishlist->count() }})</a>
    </div>

    @if($user->wishlist->isEmpty())
        <div class="text-center py-8 text-stone-500 text-sm">
            <p>Your wishlist is currently empty.</p>
            <a href="{{ route('products.index') }}" class="mt-2 inline-block text-xs font-semibold text-rose-600 hover:underline">Explore catalog & add items</a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach($user->wishlist->take(4) as $product)
                <div class="flex items-center gap-3 p-3 rounded-2xl border border-stone-100 bg-stone-50/50 hover:bg-white transition">
                    <img src="{{ $product->image ?: 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=200&auto=format&fit=crop&q=80' }}"
                         alt="{{ $product->name }}"
                         class="w-14 h-14 rounded-xl object-cover shrink-0">
                    <div class="flex-grow min-w-0">
                        <span class="text-[10px] uppercase font-bold text-rose-600 block truncate">{{ $product->brand }}</span>
                        <a href="{{ route('products.show', $product->id) }}" class="text-xs font-medium text-stone-900 hover:text-rose-600 truncate block">
                            {{ $product->name }}
                        </a>
                        <div class="flex items-center justify-between mt-1">
                            <span class="text-xs font-bold text-stone-800">${{ number_format($product->price, 2) }}</span>
                            <form action="{{ route('wishlist.destroy', $product->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[11px] text-stone-400 hover:text-rose-600">Remove</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

