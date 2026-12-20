<div class="lg:col-span-5 bg-white rounded-3xl border border-stone-200 p-6 sm:p-8 shadow-sm">
    <div class="flex items-center justify-between mb-6 pb-4 border-b border-stone-100">
        <div>
            <h3 class="font-serif text-lg font-bold text-stone-900">Face Scanner</h3>
            <p class="text-xs text-stone-500">Real-time webcam or photo upload</p>
        </div>
        <div class="flex p-1 bg-stone-100 rounded-xl text-xs font-semibold">
            <button type="button" id="tabLiveBtn" onclick="switchInputMode('live')" class="px-3 py-1.5 rounded-lg bg-white shadow-xs text-stone-900 transition">
                Live
            </button>
            <button type="button" id="tabUploadBtn" onclick="switchInputMode('upload')" class="px-3 py-1.5 rounded-lg text-stone-500 hover:text-stone-900 transition">
                Upload
            </button>
        </div>
    </div>

    <!-- Live real-time analyzer (original face_landmarks.py engine) -->
    <div id="liveModeContainer">
        @include('beauty-bar.live-panel')
    </div>

    <!-- Photo upload analysis -->
    <form action="{{ route('beauty-bar.analyze') }}" method="POST" enctype="multipart/form-data" id="analysisForm" class="hidden space-y-6">
        @csrf
        <input type="hidden" name="photo_base64" id="photoBase64Input" value="">

        <div id="uploadModeContainer">
            <label class="block text-xs font-semibold uppercase text-stone-600 mb-2">Select Portrait Photo</label>
            <div id="dropzone" class="relative border-2 border-dashed border-stone-300 hover:border-rose-400 transition-colors rounded-2xl p-6 text-center cursor-pointer bg-stone-50/50">
                <input type="file" name="photo" id="photoInput" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" onchange="previewImage(event)">

                <div id="dropzonePrompt" class="space-y-3">
                    <div class="w-12 h-12 rounded-full bg-white text-stone-400 mx-auto flex items-center justify-center shadow-sm">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <p class="text-sm font-medium text-stone-800">Tap to take a selfie or choose a photo</p>
                    <p class="text-xs text-stone-400">Clear front-facing photo, JPG / PNG / WEBP / HEIC</p>
                </div>

                <div id="imagePreviewContainer" class="hidden">
                    <img id="imagePreview" src="" alt="Preview" class="max-h-56 mx-auto rounded-xl object-cover border border-stone-200 shadow-sm">
                    <p class="text-xs text-rose-600 mt-2 font-medium">Click to select a different photo</p>
                </div>
            </div>
        </div>

        <button type="submit" id="submitBtn" class="w-full py-3 px-5 rounded-2xl text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-md hover:shadow-lg transition flex items-center justify-center gap-2">
            <span id="btnText">Analyse Uploaded Photo</span>
        </button>
    </form>
</div>
