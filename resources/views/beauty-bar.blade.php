@extends('layouts.app')

@section('title', 'AI Beauty Bar - Face & Skin Diagnostics')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="text-center max-w-2xl mx-auto mb-10">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-700 mb-3">
            ✨ MediaPipe™ Vision & Computer Vision
        </span>
        <h1 class="font-serif text-3xl sm:text-4xl font-bold text-stone-900">AI Beauty Bar</h1>
        <h2 class="font-serif text-xl sm:text-2xl text-rose-700 mt-2 font-semibold">Face & Undertone Analysis</h2>
        <p class="text-sm text-stone-600 mt-2">
            Analyse your face in real time with the original MediaPipe webcam engine, or upload a portrait — then get
            instant landmarks, undertone detection, and matched shades.
        </p>
    </div>

    @if(session('error'))
        <div class="max-w-2xl mx-auto mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center gap-3">
            <span>⚠ {{ session('error') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Form / Upload & Webcam scanner card -->
        @include('beauty-bar.scanner-card')

        <!-- Results column placeholder -->
        <div class="lg:col-span-7 space-y-6">
            @if(isset($analysis))
                <div class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-8 shadow-sm">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200">Analysis Complete</span>
                    <h3 class="font-serif text-2xl font-bold text-stone-900 mt-2 mb-4">Diagnostic Summary</h3>

                    @if(($analysis['mode'] ?? null) === 'realtime')
                        <div class="mb-5">
                            <span class="text-xs font-semibold text-rose-600 mb-2 block">Live Webcam Snapshot — MediaPipe Landmarks Overlay</span>
                            @if($analysis['original_image'])
                                <img src="{{ $analysis['original_image'] }}" alt="Live snapshot" class="w-full max-h-80 object-cover rounded-2xl border border-rose-200">
                            @else
                                <div class="w-full h-52 rounded-2xl border border-dashed border-stone-300 bg-stone-50 flex items-center justify-center text-xs text-stone-500">
                                    No snapshot frame was captured
                                </div>
                            @endif
                            <p class="text-[11px] text-stone-400 mt-2">
                                Real-time session · {{ number_format($analysis['face_frames'] ?? 0) }} analysed frames
                                @if(!empty($analysis['fps'])) · ~{{ $analysis['fps'] }} fps @endif
                                · {{ $analysis['landmarks_count'] }} landmark points per frame
                            </p>
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                            <div>
                                <span class="text-xs font-semibold text-stone-500 mb-2 block">Original Portrait</span>
                                <img src="{{ $analysis['original_image'] }}" alt="Original" class="w-full h-52 object-cover rounded-2xl border border-stone-200">
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-rose-600 mb-2 block">MediaPipe AI Landmarks Overlay</span>
                                <img src="{{ $analysis['annotated_image'] }}" alt="Overlay" class="w-full h-52 object-cover rounded-2xl border border-rose-200">
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                        <div class="p-3 rounded-2xl bg-stone-50 border border-stone-100 text-center">
                            <span class="text-[10px] font-bold uppercase text-stone-400 block mb-1">Undertone</span>
                            <span class="text-base font-bold text-stone-900">{{ $analysis['undertone'] }}</span>
                        </div>
                        <div class="p-3 rounded-2xl bg-stone-50 border border-stone-100 text-center">
                            <span class="text-[10px] font-bold uppercase text-stone-400 block mb-1">Skin Tone</span>
                            <span class="text-base font-bold text-stone-900">{{ $analysis['skin_tone'] }}</span>
                        </div>
                        <div class="p-3 rounded-2xl bg-stone-50 border border-stone-100 text-center">
                            <span class="text-[10px] font-bold uppercase text-stone-400 block mb-1">Face Shape</span>
                            <span class="text-base font-bold text-stone-900">{{ $analysis['face_shape'] }}</span>
                        </div>
                        <div class="p-3 rounded-2xl bg-stone-50 border border-stone-100 text-center flex flex-col items-center justify-center">
                            <span class="text-[10px] font-bold uppercase text-stone-400 block mb-1">Skin Color</span>
                            <div class="w-5 h-5 rounded-full border border-stone-300 my-0.5" style="background-color: {{ $analysis['hex_color'] }};"></div>
                            <span class="text-[10px] font-mono text-stone-600 uppercase">{{ $analysis['hex_color'] }}</span>
                        </div>
                        @if(!empty($analysis['skin_type']))
                            <div class="p-3 rounded-2xl bg-stone-50 border border-stone-100 text-center">
                                <span class="text-[10px] font-bold uppercase text-stone-400 block mb-1">Skin Type</span>
                                <span class="text-base font-bold text-stone-900">{{ $analysis['skin_type'] }}</span>
                            </div>
                        @endif
                    </div>
                </div>
                
                @if(isset($matchedProducts) && $matchedProducts->isNotEmpty())
                    <div class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-8 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-serif text-xl font-bold text-stone-900">Recommended For You</h3>
                            <a href="{{ route('products.index', ['undertone' => $analysis['undertone']]) }}" class="text-xs font-semibold text-rose-600 hover:text-rose-700">View All &rarr;</a>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach($matchedProducts as $product)
                                @include('products.card', ['product' => $product])
                            @endforeach
                        </div>
                    </div>
                @endif
            @else
                <div class="bg-white rounded-3xl border border-stone-200 p-8 shadow-sm text-center">
                    <div class="w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 mx-auto flex items-center justify-center mb-4">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h3 class="font-serif text-xl font-bold text-stone-900 mb-2">Ready for Face Analysis</h3>
                    <p class="text-sm text-stone-600 max-w-md mx-auto mb-6">Start a real-time webcam scan or upload a portrait to automatically map facial landmarks, calculate undertone, and get matched beauty formulas.</p>
                    <div class="grid grid-cols-3 gap-3 text-left max-w-md mx-auto text-xs text-stone-600">
                        <div class="p-3 rounded-xl bg-stone-50 border border-stone-100">
                            <span class="font-bold text-stone-800 block mb-1">1. Landmarks</span>
                            <span class="text-[11px] text-stone-400">468 mesh points</span>
                        </div>
                        <div class="p-3 rounded-xl bg-stone-50 border border-stone-100">
                            <span class="font-bold text-stone-800 block mb-1">2. Undertone</span>
                            <span class="text-[11px] text-stone-400">Warm/Cool/Neutral</span>
                        </div>
                        <div class="p-3 rounded-xl bg-stone-50 border border-stone-100">
                            <span class="font-bold text-stone-800 block mb-1">3. Matches</span>
                            <span class="text-[11px] text-stone-400">Compatible shades</span>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@include('beauty-bar.scanner-script')
@endsection
