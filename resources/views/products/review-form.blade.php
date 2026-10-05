<div class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-8 shadow-sm sticky top-28">
    <h3 class="font-serif text-xl font-bold text-stone-900 mb-2">
        {{ $userReview ? 'Update Your Review' : 'Write a Review' }}
    </h3>
    <p class="text-xs text-stone-500 mb-6">
        Share your experience with this formulation, finish, and skin compatibility.
    </p>

    @auth
        <form action="{{ route('reviews.store', $product->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-2">Rating (1 to 5 Stars)</label>
                <div class="flex items-center gap-3">
                    @for($star = 5; $star >= 1; $star--)
                        <label class="flex items-center gap-1 cursor-pointer text-sm">
                            <input type="radio" name="rating" value="{{ $star }}"
                                   {{ (old('rating', $userReview?->rating ?? 5) == $star) ? 'checked' : '' }}
                                   class="text-rose-600 focus:ring-rose-500">
                            <span class="text-amber-500 font-bold">{{ $star }}★</span>
                        </label>
                    @endfor
                </div>
                @error('rating') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="review" class="block text-xs font-semibold uppercase tracking-wider text-stone-600 mb-1">Your Review</label>
                <textarea id="review" name="review" rows="4" required
                          placeholder="How did this product feel on your skin? How was the wear time?"
                          class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500 text-sm leading-relaxed @error('review') border-red-500 @enderror">{{ old('review', $userReview?->review) }}</textarea>
                @error('review') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <button type="submit"
                    class="w-full py-2.5 px-4 rounded-xl text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 transition shadow-sm">
                {{ $userReview ? 'Update Review' : 'Submit Review' }}
            </button>
        </form>
    @else
        <div class="bg-stone-50 p-6 rounded-2xl border border-stone-200 text-center space-y-3">
            <p class="text-sm text-stone-600">Please sign in to rate and review this product.</p>
            <a href="{{ route('login') }}" class="inline-block px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl transition">
                Sign In to Review
            </a>
        </div>
    @endauth
</div>
