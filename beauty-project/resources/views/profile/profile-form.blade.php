<div class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-8 shadow-sm">
    <div class="flex items-center gap-4 mb-6 pb-4 border-b border-stone-100">
        <div class="w-14 h-14 rounded-full bg-rose-100 text-rose-700 font-bold text-xl flex items-center justify-center">
            {{ substr($user->name, 0, 1) }}
        </div>
        <div>
            <h2 class="font-serif text-xl font-bold text-stone-900">{{ $user->name }}</h2>
            <p class="text-xs text-stone-500">{{ $user->email }}</p>
        </div>
    </div>

    <h3 class="font-serif text-lg font-bold text-stone-900 mb-2">Diagnostic Beauty Profile</h3>
    <p class="text-xs text-stone-500 mb-6">Update your skin attributes for shade & formula matchmaking.</p>

    <form method="POST" action="{{ route('profile.beauty-profile.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-stone-600 mb-1">Skin Type</label>
                <select name="skin_type" class="w-full px-3 py-2 text-sm rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
                    <option value="">Select Type</option>
                    @foreach($skinTypes as $st)
                        <option value="{{ $st }}" {{ old('skin_type', $user->beautyProfile?->skin_type) === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-stone-600 mb-1">Undertone</label>
                <select name="undertone" class="w-full px-3 py-2 text-sm rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
                    <option value="">Select Undertone</option>
                    @foreach($undertones as $ut)
                        <option value="{{ $ut }}" {{ old('undertone', $user->beautyProfile?->undertone) === $ut ? 'selected' : '' }}>{{ $ut }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-stone-600 mb-1">Skin Tone</label>
                <input type="text" name="skin_tone" value="{{ old('skin_tone', $user->beautyProfile?->skin_tone) }}"
                       placeholder="e.g. Fair, Medium, Deep"
                       class="w-full px-3 py-2 text-sm rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-stone-600 mb-1">Budget</label>
                <select name="budget" class="w-full px-3 py-2 text-sm rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
                    <option value="">Select Budget</option>
                    @foreach($budgets as $b)
                        <option value="{{ $b }}" {{ old('budget', $user->beautyProfile?->budget) === $b ? 'selected' : '' }}>{{ $b }} ({{ strlen($b) == 1 ? 'Budget' : (strlen($b) == 2 ? 'Mid-range' : (strlen($b) == 3 ? 'Premium' : 'Luxury')) }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase text-stone-600 mb-1">Makeup Style</label>
            <select name="makeup_preference" class="w-full px-3 py-2 text-sm rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
                <option value="">Select Preference</option>
                @foreach($makeupPreferences as $mp)
                    <option value="{{ $mp }}" {{ old('makeup_preference', $user->beautyProfile?->makeup_preference) === $mp ? 'selected' : '' }}>{{ $mp }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase text-stone-600 mb-2">Skin Concerns</label>
            <div class="grid grid-cols-2 gap-2">
                @php $currentConcerns = $user->beautyProfile?->skin_concerns ?? []; @endphp
                @foreach($skinConcernsList as $concern)
                    <label class="flex items-center gap-2 p-2 rounded-lg border border-stone-200 text-xs text-stone-700 cursor-pointer hover:bg-stone-50">
                        <input type="checkbox" name="skin_concerns[]" value="{{ $concern }}"
                               {{ in_array($concern, (array)$currentConcerns) ? 'checked' : '' }}
                               class="rounded text-rose-600 focus:ring-rose-500">
                        <span>{{ $concern }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <button type="submit"
                class="w-full py-2.5 px-4 rounded-xl text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 transition shadow-sm">
            Save Beauty Profile
        </button>
    </form>
</div>

