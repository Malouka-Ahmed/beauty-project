<header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-stone-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-rose-500 to-amber-300 flex items-center justify-center text-white shadow-md">
                <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"/></svg>
            </div>
            <div>
                <span class="font-serif text-2xl font-bold tracking-tight text-stone-900">AI Beauty</span>
                <span class="block text-[10px] tracking-widest uppercase font-semibold text-rose-600 -mt-1">Smart Skin & Tone Lab</span>
            </div>
        </a>

        <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-stone-600">
            <a href="{{ route('home') }}" class="hover:text-rose-600 transition {{ request()->routeIs('home') ? 'text-rose-600 font-semibold' : '' }}">Home</a>
            <a href="{{ route('products.index') }}" class="hover:text-rose-600 transition {{ request()->routeIs('products.*') ? 'text-rose-600 font-semibold' : '' }}">All Products</a>
            <a href="{{ route('products.index', ['category' => 'Foundation']) }}" class="hover:text-rose-600 transition">Complexion</a>
            <a href="{{ route('products.index', ['category' => 'Serum']) }}" class="hover:text-rose-600 transition">Skincare</a>
            <a href="{{ route('beauty-bar') }}" class="hover:text-rose-600 transition {{ request()->routeIs('beauty-bar') ? 'text-rose-600 font-semibold' : '' }}">AI Beauty Bar</a>
            <a href="{{ route('ar.tryon') }}" class="hover:text-rose-600 transition {{ request()->routeIs('ar.*') ? 'text-rose-600 font-semibold' : '' }}">AR Try-On</a>
            @auth
                <a href="{{ route('profile') }}" class="hover:text-rose-600 transition {{ request()->routeIs('profile') ? 'text-rose-600 font-semibold' : '' }}">Beauty Profile</a>
                <a href="{{ route('wishlist.index') }}" class="hover:text-rose-600 transition {{ request()->routeIs('wishlist.*') ? 'text-rose-600 font-semibold' : '' }}">Wishlist</a>
            @endauth
        </nav>

        <div class="flex items-center gap-3">
            @auth
                <a href="{{ route('wishlist.index') }}" class="relative p-2 rounded-full text-stone-600 hover:text-rose-600 hover:bg-rose-50 transition" title="Wishlist">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                    @if(auth()->user()->wishlist()->count() > 0)
                        <span class="absolute top-1 right-1 w-4 h-4 bg-rose-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center">
                            {{ auth()->user()->wishlist()->count() }}
                        </span>
                    @endif
                </a>

                <a href="{{ route('profile') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-full hover:bg-stone-100 transition border border-stone-200">
                    <div class="w-7 h-7 rounded-full bg-rose-100 text-rose-700 font-bold text-xs flex items-center justify-center">
                        {{ substr(auth()->user()->name, 0, 1) }}
                    </div>
                    <span class="text-sm font-medium text-stone-800 hidden sm:inline">{{ auth()->user()->name }}</span>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="text-xs font-semibold px-3 py-2 rounded-lg text-stone-500 hover:text-rose-700 hover:bg-rose-50 transition">
                        Logout
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="text-sm font-medium text-stone-700 hover:text-rose-600 px-3 py-2 transition">Log in</a>
                <a href="{{ route('register') }}" class="inline-flex items-center text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 px-4 py-2 rounded-full shadow-sm hover:shadow transition">Sign up</a>
            @endauth
        </div>
    </div>
</header>
