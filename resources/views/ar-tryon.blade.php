@extends('layouts.app')

@section('title', 'AR Try-On - AI Beauty')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">

    <div class="text-center max-w-2xl mx-auto mb-8">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-700 mb-3">
            ✨ Augmented Reality
        </span>
        <h1 class="font-serif text-3xl sm:text-4xl font-bold text-stone-900">AR Try-On</h1>
        <p class="text-sm text-stone-600 mt-2">
            Try lipstick shades on your own face with your camera, then place a 3D lipstick in your room.
        </p>
    </div>

    <div id="arTryOn" data-face-model="{{ asset('models/face_landmarker.task') }}" class="space-y-8">

        {{-- ===================== 1. LIVE LIPSTICK TRY-ON ===================== --}}
        <section class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-8 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="font-serif text-xl font-bold text-stone-900">Live Lipstick Try-On</h2>
                    <p class="text-xs text-stone-500">Uses your front camera. Nothing is uploaded or saved.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
                {{-- camera stage --}}
                <div>
                    <div class="relative bg-stone-900 rounded-2xl overflow-hidden border border-stone-200">
                        {{-- hidden <video>: the camera feed is drawn onto the canvas --}}
                        <video id="arVideo" playsinline muted
                               style="position:absolute;width:1px;height:1px;opacity:0;pointer-events:none"></video>
                        <canvas id="arCanvas" class="hidden w-full h-auto block" style="transform: scaleX(-1);"></canvas>

                        <div id="arPlaceholder" class="flex flex-col items-center justify-center text-center text-stone-300 p-8" style="min-height: 22rem;">
                            <svg class="w-10 h-10 text-rose-500 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <p class="text-sm font-semibold text-white">Camera is off</p>
                            <p class="text-[11px] text-stone-400 mt-1">Tap "Start camera" and allow camera access when your browser asks.</p>
                        </div>
                    </div>

                    <div class="mt-3 flex items-center gap-3">
                        <button type="button" id="arStartBtn"
                                class="flex-1 py-3 px-5 rounded-2xl text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-md transition">
                            📷 Start camera
                        </button>
                        <button type="button" id="arStopBtn"
                                class="hidden flex-1 py-3 px-5 rounded-2xl text-sm font-semibold text-rose-700 bg-rose-50 border border-rose-200 hover:bg-rose-100 transition">
                            ■ Stop camera
                        </button>
                    </div>
                    <p id="arStatus" class="text-xs font-medium text-stone-500 mt-2 min-h-[1rem]"></p>
                </div>

                {{-- shade picker --}}
                <div class="space-y-5">
                    <div>
                        <span class="block text-xs font-semibold uppercase text-stone-500 mb-1">Selected shade</span>
                        <div class="flex items-baseline gap-3 flex-wrap">
                            <span id="arShadeLabel" class="font-serif text-lg font-bold text-stone-900">-</span>
                            <a id="arShadeLink" href="#" class="hidden text-xs font-semibold text-rose-600 hover:text-rose-700"></a>
                        </div>
                    </div>

                    @if($shopShades->isNotEmpty())
                        <div>
                            <span class="block text-xs font-semibold uppercase text-stone-500 mb-2">Shades from our shop</span>
                            <div class="flex flex-wrap gap-3">
                                @foreach($shopShades as $shade)
                                    <button type="button" data-swatch
                                            data-hex="{{ $shade['hex'] }}"
                                            data-name="{{ $shade['name'] }}"
                                            data-product="{{ $shade['product'] }}"
                                            data-product-url="{{ $shade['product_url'] }}"
                                            title="{{ $shade['name'] }}" aria-label="{{ $shade['name'] }}"
                                            class="w-11 h-11 rounded-full border-2 border-white shadow-md transition"
                                            style="background-color: {{ $shade['hex'] }};"></button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div>
                        <span class="block text-xs font-semibold uppercase text-stone-500 mb-2">More shades</span>
                        <div class="flex flex-wrap gap-3">
                            @foreach($presets as $shade)
                                <button type="button" data-swatch
                                        data-hex="{{ $shade['hex'] }}"
                                        data-name="{{ $shade['name'] }}"
                                        title="{{ $shade['name'] }}" aria-label="{{ $shade['name'] }}"
                                        class="w-11 h-11 rounded-full border-2 border-white shadow-md transition"
                                        style="background-color: {{ $shade['hex'] }};"></button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="arIntensity" class="block text-xs font-semibold uppercase text-stone-500 mb-2">Intensity</label>
                        <input type="range" id="arIntensity" min="0.2" max="0.9" step="0.05" value="0.55" class="w-full accent-rose-600">
                    </div>

                    <p class="text-[11px] text-stone-400 leading-relaxed">
                        Tip: good light on your face and holding the phone at arm's length works best.
                    </p>
                </div>
            </div>
        </section>

        {{-- ===================== 2. 3D PRODUCT IN AR ===================== --}}
        <section class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-8 shadow-sm">
            <div class="mb-4">
                <h2 class="font-serif text-xl font-bold text-stone-900">See it in your room</h2>
                <p class="text-xs text-stone-500">
                    Drag to rotate the 3D lipstick. On a phone, tap <strong>View in AR</strong>, point the camera at a table
                    or floor and place it. The lipstick colour follows the shade you pick above.
                </p>
            </div>

            <model-viewer id="lipstickViewer"
                          src="{{ route('ar.model') }}"
                          alt="3D lipstick"
                          ar
                          ar-modes="webxr scene-viewer quick-look"
                          ar-scale="auto"
                          camera-controls
                          auto-rotate
                          shadow-intensity="1"
                          exposure="1.1"
                          environment-image="neutral"
                          camera-orbit="30deg 75deg auto"
                          style="width:100%; height:420px; background: linear-gradient(180deg,#fff1f2,#fafaf9); border-radius:1rem;">
                <button slot="ar-button"
                        style="position:absolute; bottom:16px; left:50%; transform:translateX(-50%); background:#e11d48; color:#fff; border:0; border-radius:999px; padding:12px 24px; font-weight:600; font-size:14px; box-shadow:0 4px 14px rgba(225,29,72,.4);">
                    📱 View in AR
                </button>
            </model-viewer>
            <p class="text-[11px] text-stone-400 mt-2">
                "View in AR" appears on phones that support AR (Android with Google Play Services for AR, or iPhone/iPad with iOS 12+).
                On a laptop you'll only see the rotating 3D model.
            </p>
        </section>
    </div>
</div>

<script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/3.5.0/model-viewer.min.js"></script>
<script type="module" src="{{ asset('js/ar-tryon.js') }}"></script>
@endsection
