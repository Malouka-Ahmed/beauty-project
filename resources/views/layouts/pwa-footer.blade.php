{{-- Bottom tab bar: phones only (the top menu is hidden on small screens) --}}
<nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-stone-200"
     style="padding-bottom: env(safe-area-inset-bottom);">
    @php
        $tabs = [
            ['label' => 'Home',     'href' => route('home'),           'active' => request()->routeIs('home'),
             'icon' => 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10'],
            ['label' => 'Shop',     'href' => route('products.index'), 'active' => request()->routeIs('products.*'),
             'icon' => 'M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4zM3 6h18M16 10a4 4 0 01-8 0'],
            ['label' => 'Scan',     'href' => route('beauty-bar'),     'active' => request()->routeIs('beauty-bar*'),
             'icon' => 'M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['label' => 'AR',       'href' => route('ar.tryon'),       'active' => request()->routeIs('ar.*'),
             'icon' => 'M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16zM3.27 6.96L12 12.01l8.73-5.05M12 22.08V12'],
            ['label' => auth()->check() ? 'Profile' : 'Log in', 'href' => auth()->check() ? route('profile') : route('login'), 'active' => request()->routeIs('profile', 'login'),
             'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
        ];
    @endphp
    <div class="grid grid-cols-5">
        @foreach($tabs as $tab)
            <a href="{{ $tab['href'] }}"
               class="flex flex-col items-center justify-center gap-0.5 py-2 text-[10px] font-semibold {{ $tab['active'] ? 'text-rose-600' : 'text-stone-500' }}">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $tab['icon'] }}"/>
                </svg>
                {{ $tab['label'] }}
            </a>
        @endforeach
    </div>
</nav>

{{-- "Install app" button (shown by Chrome/Edge on Android when the site is installable) --}}
<button type="button" id="installAppBtn"
        class="hidden fixed right-4 bottom-20 md:bottom-4 z-50 px-4 py-2.5 rounded-full bg-rose-600 text-white text-sm font-semibold shadow-lg">
    ⬇ Install app
</button>

<script>
    // Register the service worker (only works on HTTPS or localhost, silently skipped otherwise)
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(function (err) {
                console.warn('Service worker not registered:', err);
            });
        });
    }

    // Custom install button
    (function () {
        var deferredPrompt = null;
        var btn = document.getElementById('installAppBtn');

        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            deferredPrompt = e;
            btn.classList.remove('hidden');
        });

        btn.addEventListener('click', async function () {
            if (!deferredPrompt) return;
            btn.classList.add('hidden');
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
        });

        window.addEventListener('appinstalled', function () {
            btn.classList.add('hidden');
        });
    })();
</script>
