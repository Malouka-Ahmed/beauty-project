<div class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-10 shadow-sm mb-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
        <div class="lg:col-span-5">
            <div class="relative aspect-square rounded-2xl overflow-hidden bg-stone-100 border border-stone-200">
                <img src="{{ $product->image ?: 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=800&auto=format&fit=crop&q=80' }}"
                     alt="{{ $product->name }}"
                     class="w-full h-full object-cover">
                <span class="absolute top-4 left-4 bg-white/90 backdrop-blur-sm px-3 py-1 rounded-full text-xs font-semibold text-stone-800 shadow-sm">
                    {{ $product->category }}
                </span>
            </div>
        </div>

        <div class="lg:col-span-7 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-rose-600 bg-rose-50 px-2.5 py-1 rounded-md">
                        {{ $product->brand }}
                    </span>
                    @auth
                        <form action="{{ route('wishlist.store', $product->id) }}" method="POST">
                            @csrf
                            @if($isWishlisted)
                                <button type="submit" formaction="{{ route('wishlist.destroy', $product->id) }}"
                                        class="flex items-center gap-2 text-xs font-semibold px-4 py-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 transition">
                                    @method('DELETE')
                                    <span>♥ In Wishlist</span>
                                </button>
                            @else
                                <button type="submit"
                                        class="flex items-center gap-2 text-xs font-semibold px-4 py-2 rounded-xl border border-stone-300 text-stone-700 hover:bg-stone-50 transition">
                                    <span>♡ Add to Wishlist</span>
                                </button>
                            @endif
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="text-xs font-semibold px-3 py-1.5 rounded-xl border border-stone-200 text-stone-600 hover:bg-stone-50">
                            ♡ Save to Wishlist
                        </a>
                    @endauth
                </div>

                <h1 class="font-serif text-2xl sm:text-3xl font-bold text-stone-900 leading-snug">
                    {{ $product->name }}
                </h1>

                <div class="flex items-center gap-3 mt-3">
                    <div class="flex items-center text-amber-500 text-lg">
                        @for($i = 1; $i <= 5; $i++)
                            <span>{{ $i <= round($averageRating) ? '★' : '☆' }}</span>
                        @endfor
                    </div>
                    <span class="text-sm font-bold text-stone-800">{{ number_format($averageRating, 1) }}</span>
                    <span class="text-stone-400 text-sm">({{ $totalReviews }} {{ Str::plural('review', $totalReviews) }})</span>
                </div>

                <div class="mt-4 text-3xl font-bold text-stone-900 font-serif">
                    ${{ number_format($product->price, 2) }}
                </div>

                <p class="mt-4 text-stone-600 text-sm leading-relaxed">
                    {{ $product->description }}
                </p>

                <div class="mt-6 pt-6 border-t border-stone-200 grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                    <div class="bg-stone-50 p-3 rounded-xl border border-stone-100">
                        <span class="text-stone-500 block uppercase font-medium text-[10px]">Category</span>
                        <span class="font-semibold text-stone-800">{{ $product->category }}</span>
                    </div>
                    <div class="bg-stone-50 p-3 rounded-xl border border-stone-100">
                        <span class="text-stone-500 block uppercase font-medium text-[10px]">Skin Type</span>
                        <span class="font-semibold text-stone-800">{{ $product->skin_type ?: 'All Types' }}</span>
                    </div>
                    <div class="bg-stone-50 p-3 rounded-xl border border-stone-100">
                        <span class="text-stone-500 block uppercase font-medium text-[10px]">Undertone</span>
                        <span class="font-semibold text-stone-800">{{ $product->undertone ?: 'All' }}</span>
                    </div>
                    <div class="bg-stone-50 p-3 rounded-xl border border-stone-100">
                        <span class="text-stone-500 block uppercase font-medium text-[10px]">Finish</span>
                        <span class="font-semibold text-stone-800">{{ $product->finish ?: 'Natural' }}</span>
                    </div>
                    @if($product->shade)
                        <div class="bg-stone-50 p-3 rounded-xl border border-stone-100">
                            <span class="text-stone-500 block uppercase font-medium text-[10px]">Shade</span>
                            <span class="font-semibold text-stone-800">{{ $product->shade }}</span>
                        </div>
                    @endif
                </div>
            </div>

            @if($product->ingredients)
                <div class="mt-6 pt-6 border-t border-stone-200">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-stone-700 mb-1">Key Ingredients</h4>
                    <p class="text-xs text-stone-500 leading-relaxed font-mono">
                        {{ $product->ingredients }}
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>

