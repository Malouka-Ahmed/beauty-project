<div class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-8 shadow-sm">
    <div class="flex items-center justify-between border-b border-stone-200 pb-5 mb-6">
        <div>
            <h3 class="font-serif text-xl font-bold text-stone-900">Verified Consumer Reviews</h3>
            <p class="text-xs text-stone-500">Real feedback from community members</p>
        </div>
        <div class="text-right">
            <div class="text-2xl font-bold text-stone-900">{{ number_format($averageRating, 1) }} / 5</div>
            <div class="text-xs text-stone-400">{{ $totalReviews }} total ratings</div>
        </div>
    </div>

    @if($product->reviews->isEmpty())
        <div class="text-center py-10 text-stone-500 text-sm">
            No reviews yet. Be the first to share your experience!
        </div>
    @else
        <div class="space-y-6">
            @foreach($product->reviews as $review)
                <div class="border-b border-stone-100 pb-6 last:border-0 last:pb-0">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-rose-100 text-rose-700 font-bold text-xs flex items-center justify-center">
                                {{ substr($review->user->name ?? 'U', 0, 1) }}
                            </div>
                            <div>
                                <span class="text-sm font-semibold text-stone-900">{{ $review->user->name ?? 'User' }}</span>
                                @if($review->user?->beautyProfile?->skin_type)
                                    <span class="text-[11px] text-stone-500 block">Skin: {{ $review->user->beautyProfile->skin_type }} &bull; Undertone: {{ $review->user->beautyProfile->undertone }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="flex text-amber-500 text-xs">
                                @for($i = 1; $i <= 5; $i++)
                                    <span>{{ $i <= $review->rating ? '★' : '☆' }}</span>
                                @endfor
                            </div>
                            <span class="text-[11px] text-stone-400">{{ $review->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                    <p class="text-xs sm:text-sm text-stone-600 leading-relaxed pl-11">
                        {{ $review->review }}
                    </p>
                </div>
            @endforeach
        </div>
    @endif
</div>
