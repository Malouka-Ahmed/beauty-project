<?php

namespace App\Http\Controllers;

use App\Models\Product;

class ArTryOnController extends Controller
{
    /**
     * Shade-name keywords -> lipstick colour. First match wins, so put specific words first.
     */
    private const SHADE_COLORS = [
        'bordeaux'   => '#7A1230',
        'crimson'    => '#A50F2D',
        'terracotta' => '#B5533C',
        'mauve'      => '#A8556B',
        'nude'       => '#C98B73',
        'berry'      => '#8E2C57',
        'plum'       => '#6B2D5C',
        'wine'       => '#6E1F3A',
        'coral'      => '#F0604D',
        'peach'      => '#F29B83',
        'rose'       => '#D9577A',
        'pink'       => '#E8668F',
        'red'        => '#C8102E',
        'brown'      => '#8A4B3A',
    ];

    /**
     * Extra shades that are always available, even if the shop has few lipsticks.
     */
    private const PRESETS = [
        ['name' => 'Classic Red', 'hex' => '#C8102E'],
        ['name' => 'Rose Pink',   'hex' => '#E8668F'],
        ['name' => 'Coral Glow',  'hex' => '#F0604D'],
        ['name' => 'Berry Wine',  'hex' => '#8E2C57'],
        ['name' => 'Soft Nude',   'hex' => '#C98B73'],
        ['name' => 'Deep Plum',   'hex' => '#6B2D5C'],
    ];

    /**
     * GET /ar-tryon
     */
    public function index()
    {
        $shopShades = Product::where('category', 'Lipstick')
            ->get()
            ->map(fn (Product $product) => [
                'name'        => $product->shade ?: $product->name,
                'product'     => $product->name,
                'product_url' => route('products.show', $product->id),
                'hex'         => $this->shadeToHex($product->shade ?: $product->name),
            ])
            ->values();

        return view('ar-tryon', [
            'shopShades' => $shopShades,
            'presets'    => self::PRESETS,
        ]);
    }

    /**
     * GET /ar/lipstick.glb
     * Served through Laravel so the file gets the correct 3D-model content type
     * (needed by Android's Scene Viewer / iOS Quick Look).
     */
    public function model()
    {
        return response()->file(public_path('models/lipstick.glb'), [
            'Content-Type'  => 'model/gltf-binary',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    private function shadeToHex(string $shade): string
    {
        $shade = strtolower($shade);

        foreach (self::SHADE_COLORS as $keyword => $hex) {
            if (str_contains($shade, $keyword)) {
                return $hex;
            }
        }

        return '#C2485F'; // default pretty rose
    }
}
