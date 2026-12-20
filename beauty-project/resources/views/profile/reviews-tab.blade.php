<div class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-8 shadow-sm">
    <div class="flex items-center justify-between mb-6 pb-4 border-b border-stone-100">
        <div>
            <h3 class="font-serif text-xl font-bold text-stone-900">My Product Reviews</h3>
            <p class="text-xs text-stone-500">Reviews and ratings you have contributed</p>
        </div>
        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-stone-100 text-stone-600">
            {{ $user->reviews->count() }} Reviews
        </span>
    </div>

    @if($user->reviews->isEmpty())
        <div class="text-center py-8 text-stone-500 text-sm">
            <p>You haven't written any reviews yet.</p>
            <a href="{{ route('products.index') }}" class="mt-2 inline-block text-xs font-semibold text-rose-600 hover:underline">Rate products you've tried</a>
        </div>
    @else
        <div class="space-y-4">
            @foreach($user->reviews as $review)
                <div class="p-4 rounded-2xl border border-stone-100 bg-stone-50/40">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-semibold text-stone-900">
                                <a href="{{ route('products.show', $review->product_id) }}" class="hover:text-rose-600">
                                    {{ $review->product->name ?? 'Product' }}
                                </a>
                            </span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-amber-500 font-bold text-xs">{{ $review->rating }}★</span>
                            <form action="{{ route('reviews.destroy', $review->id) }}" method="POST" onsubmit="return confirm('Delete this review?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-stone-400 hover:text-red-600 transition">Delete</button>
                            </form>
                        </div>
                    </div>
                    <p class="text-xs text-stone-600 leading-relaxed">{{ $review->review }}</p>
                    <span class="text-[10px] text-stone-400 block mt-2">{{ $review->created_at->diffForHumans() }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>

