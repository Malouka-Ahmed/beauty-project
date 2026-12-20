<div class="space-y-5">
    <!-- Live status -->
    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-stone-50 border border-stone-200">
        <div class="flex items-center gap-2.5">
            <span id="liveStatusDot" class="w-2.5 h-2.5 rounded-full bg-stone-300"></span>
            <div>
                <span id="liveStatusText" class="block text-xs font-semibold text-stone-800">Analyzer idle</span>
                <span class="block text-[11px] text-stone-400">Original MediaPipe real-time engine</span>
            </div>
        </div>
        <span id="liveFpsBadge" class="text-[11px] font-mono text-stone-500">-- fps</span>
    </div>

    <!-- Live preview -->
    <div class="relative bg-stone-900 rounded-2xl overflow-hidden aspect-video flex items-center justify-center border border-stone-200">
        <img id="liveFrameImg" src="" alt="Live frame" class="hidden w-full h-full object-cover">

        <div id="livePlaceholder" class="absolute inset-0 bg-stone-900/95 text-stone-300 flex flex-col items-center justify-center p-6 text-center">
            <svg class="w-9 h-9 text-rose-500 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
            </svg>
            <p class="text-sm font-semibold text-white">Real-time webcam analysis</p>
            <p class="text-[11px] text-stone-400 mt-1 leading-relaxed">
                Starts the original <span class="font-mono">face_landmarks.py</span> engine and streams the live
                landmark overlay back into this page.
            </p>
        </div>

        <span id="liveLandmarkBadge" class="hidden absolute top-3 left-3 text-[10px] font-bold uppercase tracking-wide bg-black/60 text-emerald-300 px-2 py-1 rounded-full">
            0 landmarks
        </span>
    </div>

    <!-- Live metrics -->
    <div class="grid grid-cols-2 gap-3">
        <div class="p-3 rounded-2xl bg-stone-50 border border-stone-100 text-center">
            <span class="text-[10px] font-bold uppercase text-stone-400 block mb-1">Undertone</span>
            <span id="liveUndertone" class="text-sm font-bold text-stone-900">--</span>
        </div>
        <div class="p-3 rounded-2xl bg-stone-50 border border-stone-100 text-center">
            <span class="text-[10px] font-bold uppercase text-stone-400 block mb-1">Skin Tone</span>
            <span id="liveSkinTone" class="text-sm font-bold text-stone-900">--</span>
        </div>
        <div class="p-3 rounded-2xl bg-stone-50 border border-stone-100 text-center">
            <span class="text-[10px] font-bold uppercase text-stone-400 block mb-1">Face Shape</span>
            <span id="liveFaceShape" class="text-sm font-bold text-stone-900">--</span>
        </div>
        <div class="p-3 rounded-2xl bg-stone-50 border border-stone-100 text-center flex flex-col items-center justify-center">
            <span class="text-[10px] font-bold uppercase text-stone-400 block mb-1">Skin Color</span>
            <div id="liveSwatch" class="w-5 h-5 rounded-full border border-stone-300 my-0.5 bg-stone-200"></div>
            <span id="liveHex" class="text-[10px] font-mono text-stone-600 uppercase">--</span>
        </div>
    </div>

    <!-- Session error / hint -->
    <div id="liveError" class="hidden p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs"></div>

    <!-- Controls -->
    <div class="space-y-3">
        <form action="{{ route('beauty-bar.live.start') }}" method="POST" id="liveStartForm">
            @csrf
            <button type="submit" id="liveStartBtn" class="w-full py-3 px-5 rounded-2xl text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-md hover:shadow-lg transition flex items-center justify-center gap-2">
                <span id="liveStartBtnText">▶ Start Real-Time Analysis</span>
            </button>
        </form>

        <form action="{{ route('beauty-bar.live.stop') }}" method="POST" id="liveStopForm">
            @csrf
            <button type="submit" id="liveStopBtn" disabled class="w-full py-3 px-5 rounded-2xl text-sm font-semibold text-stone-500 bg-stone-100 cursor-not-allowed transition flex items-center justify-center gap-2">
                <span id="liveStopBtnText">Use Latest Snapshot →</span>
            </button>
        </form>

        <a id="liveResultsLink" href="#" class="hidden text-center text-xs font-semibold text-rose-600 hover:text-rose-700">
            View my recommendations →
        </a>
    </div>

    <p class="text-[11px] text-stone-400 leading-relaxed">
        The analyzer window opens on the machine running the server (this PC in local Herd).
        Press <span class="font-semibold text-stone-500">Q</span> in that window to finish, or use
        “Use Latest Snapshot” here. Metrics update live as you move.
    </p>
</div>
