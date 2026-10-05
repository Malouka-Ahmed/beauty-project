<?php

namespace Database\Seeders;

use App\Models\BeautyProfile;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $allSections = array_merge(
            SeedCategories::get(),
            SeedCategoriesPartTwo::get(),
            SeedCategoriesPartThree::get()
        );

        $createdProducts = [];

        foreach ($allSections as $category => $data) {
            foreach ($data['descriptions'] as $name => $fields) {
                $createdProducts[] = Product::updateOrCreate(
                    ['name' => $name, 'brand' => $fields[0]],
                    [
                        'name' => $name,
                        'brand' => $fields[0],
                        'category' => $category,
                        'description' => $fields[1],
                        'price' => $fields[2],
                        'skin_type' => $fields[3],
                        'skin_concerns' => $fields[4],
                        'undertone' => $fields[5],
                        'shade' => $fields[6],
                        'finish' => $fields[7],
                        'ingredients' => $fields[8],
                        'image' => $fields[9],
                    ]
                );
            }
        }

        // Create demo account
        $demoUser = User::firstOrCreate(
            ['email' => 'demo@example.com'],
            ['name' => 'Emma Watson', 'password' => Hash::make('password')]
        );

        BeautyProfile::updateOrCreate(
            ['user_id' => $demoUser->id],
            [
                'skin_type' => 'Combination',
                'skin_tone' => 'Medium',
                'undertone' => 'Neutral',
                'skin_concerns' => ['Dryness', 'Uneven Skin Tone'],
                'budget' => '$$',
                'makeup_preference' => 'Natural',
            ]
        );

        // Additional review authors
        $seedUsersData = [
            ['Sophia Chen', 'sophia@example.com', 'Oily', 'Tan', 'Warm', ['Acne', 'Oiliness'], '$$$', 'Full Glam'],
            ['Maya Patel', 'maya@example.com', 'Dry', 'Deep', 'Warm', ['Dryness', 'Dark Spots'], '$$', 'Natural'],
            ['Chloe Bennett', 'chloe@example.com', 'Sensitive', 'Fair', 'Cool', ['Redness', 'Dryness'], '$$', 'Minimal'],
            ['Zoe Martinez', 'zoe@example.com', 'Normal', 'Light', 'Neutral', ['Uneven Skin Tone'], '$$$', 'Soft Glam'],
        ];

        $users = [$demoUser];
        foreach ($seedUsersData as $u) {
            $user = User::firstOrCreate(
                ['email' => $u[1]],
                ['name' => $u[0], 'password' => Hash::make('password')]
            );

            BeautyProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'skin_type' => $u[2],
                    'skin_tone' => $u[3],
                    'undertone' => $u[4],
                    'skin_concerns' => $u[5],
                    'budget' => $u[6],
                    'makeup_preference' => $u[7],
                ]
            );
            $users[] = $user;
        }

        $reviewTexts = [
            5 => [
                'Absolute holy grail! The texture is luxurious and gave my skin a healthy glow without feeling greasy.',
                'Exceeded all my expectations. Matches my undertone seamlessly and lasts through long work days.',
                'I have repurchased this three times now. My skin looks radiant and clear!',
            ],
            4 => [
                'Really solid formula. Performs beautifully and feels lightweight on the skin.',
                'I really enjoy using this in my routine. Hydrating and works great under makeup.',
            ],
            3 => [
                'Decent product for casual daily wear. Lightweight, though requires a touch-up.',
            ],
        ];

        foreach ($createdProducts as $idx => $prod) {
            $numReviews = ($idx % 3) + 1;
            $selectedUsers = collect($users)->shuffle()->take($numReviews);

            foreach ($selectedUsers as $u) {
                $rating = ($idx % 6 === 0) ? 3 : (($idx % 4 === 0) ? 4 : 5);
                $options = $reviewTexts[$rating];
                $text = $options[array_rand($options)];

                Review::updateOrCreate(
                    ['user_id' => $u->id, 'product_id' => $prod->id],
                    ['rating' => $rating, 'review' => $text]
                );
            }
        }

        // Demo user wishlist items
        $demoUser->wishlist()->syncWithoutDetaching(
            collect($createdProducts)->take(5)->pluck('id')->toArray()
        );
    }
}
