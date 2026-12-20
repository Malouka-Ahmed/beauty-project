<?php

namespace App\Http\Controllers;

use App\Models\BeautyProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    /**
     * Display the authenticated user's profile.
     */
    public function show()
    {
        $user = Auth::user()->load([
            'beautyProfile',
            'reviews.product',
            'wishlist' => function ($query) {
                $query->withAvg('reviews', 'rating')->withCount('reviews');
            },
        ]);

        // If no beauty profile exists yet, create an empty one
        if (! $user->beautyProfile) {
            $user->beautyProfile = BeautyProfile::create([
                'user_id' => $user->id,
                'skin_type' => 'Combination',
                'skin_tone' => 'Medium',
                'undertone' => 'Neutral',
                'skin_concerns' => ['Dryness'],
                'budget' => '$$',
                'makeup_preference' => 'Natural',
            ]);
        }

        $skinTypes = ['Dry', 'Oily', 'Combination', 'Normal', 'Sensitive'];
        $undertones = ['Warm', 'Cool', 'Neutral'];
        $skinConcernsList = [
            'Acne',
            'Dark Spots',
            'Dryness',
            'Redness',
            'Oiliness',
            'Uneven Skin Tone',
        ];
        $budgets = ['$', '$$', '$$$', '$$$$'];
        $makeupPreferences = ['Minimal', 'Natural', 'Full Glam', 'Soft Glam'];

        return view('profile.show', compact('user', 'skinTypes', 'undertones', 'skinConcernsList', 'budgets', 'makeupPreferences'));
    }

    /**
     * Update the authenticated user's beauty profile.
     */
    public function updateBeautyProfile(Request $request)
    {
        $validated = $request->validate([
            'skin_type' => ['nullable', 'string', 'in:Dry,Oily,Combination,Normal,Sensitive'],
            'skin_tone' => ['nullable', 'string', 'max:50'],
            'undertone' => ['nullable', 'string', 'in:Warm,Cool,Neutral'],
            'skin_concerns' => ['nullable', 'array'],
            'skin_concerns.*' => ['string'],
            'budget' => ['nullable', 'string', 'in:$,$$,$$$,$$$$'],
            'makeup_preference' => ['nullable', 'string', 'max:50'],
        ]);

        $user = Auth::user();

        $user->beautyProfile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'skin_type' => $validated['skin_type'] ?? null,
                'skin_tone' => $validated['skin_tone'] ?? null,
                'undertone' => $validated['undertone'] ?? null,
                'skin_concerns' => $validated['skin_concerns'] ?? [],
                'budget' => $validated['budget'] ?? null,
                'makeup_preference' => $validated['makeup_preference'] ?? null,
            ]
        );

        return redirect()->route('profile')->with('success', 'Beauty profile updated successfully!');
    }
}
