<!DOCTYPE html>
<html lang="en" class="h-full bg-stone-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.pwa-head')
    <title>@yield('title', 'AI Beauty')</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { rose: { 50: '#fff1f2', 100: '#ffe4e6', 500: '#f43f5e', 600: '#e11d48', 700: '#be123c', 900: '#881337' } },
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'], serif: ['"Playfair Display"', 'serif'] }
                }
            }
        }
    </script>
</head>
<body class="min-h-full flex flex-col bg-[#FAF9F6] text-stone-800 font-sans pb-16 md:pb-0">
    <div class="bg-gradient-to-r from-rose-900 via-rose-800 to-pink-900 text-rose-100 text-xs py-2 px-4 text-center font-medium">
        <span>✨ Discover Personalized AI Beauty Recommendations for Your Undertone & Concerns</span>
    </div>
    @include('layouts.nav')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
        @if(session('success'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm shadow-sm flex items-center gap-2">
                <span>✓ {{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-sm flex items-center gap-2">
                <span>⚠ {{ session('error') }}</span>
            </div>
        @endif
    </div>
    <main class="flex-grow">
        @yield('content')
    </main>
    <footer class="bg-stone-900 text-stone-400 border-t border-stone-800 mt-20 py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between text-xs gap-4">
            <span class="font-serif text-lg font-bold text-white">AI Beauty</span>
            <span>&copy; {{ date('Y') }} AI Beauty Platform. Built with Laravel 13 & Tailwind CSS.</span>
        </div>
    </footer>
    @include('layouts.pwa-footer')
</body>
</html>

