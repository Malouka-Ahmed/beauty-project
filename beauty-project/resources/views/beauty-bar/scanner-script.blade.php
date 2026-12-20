<script>
    let currentMode = 'live';

    const liveStatusUrl = '{{ route('beauty-bar.live.status') }}';
    const liveResultsUrl = '{{ route('beauty-bar.live.results') }}';
    const liveSessionActive = {{ session('live_active') ? 'true' : 'false' }};

    let livePollTimer = null;
    let liveRunning = false;

    function switchInputMode(mode) {
        currentMode = mode;

        const liveBtn = document.getElementById('tabLiveBtn');
        const uploadBtn = document.getElementById('tabUploadBtn');
        const liveContainer = document.getElementById('liveModeContainer');
        const uploadForm = document.getElementById('analysisForm');

        const activeClasses = 'px-3 py-1.5 rounded-lg bg-white shadow-xs text-stone-900 transition';
        const idleClasses = 'px-3 py-1.5 rounded-lg text-stone-500 hover:text-stone-900 transition';

        if (mode === 'live') {
            liveBtn.className = activeClasses;
            uploadBtn.className = idleClasses;
            liveContainer.classList.remove('hidden');
            uploadForm.classList.add('hidden');
            pollLiveState();
        } else {
            uploadBtn.className = activeClasses;
            liveBtn.className = idleClasses;
            uploadForm.classList.remove('hidden');
            liveContainer.classList.add('hidden');
        }
    }

    function previewImage(event) {
        const file = event.target.files[0];

        if (!file) {
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('imagePreview').src = e.target.result;
            document.getElementById('dropzonePrompt').classList.add('hidden');
            document.getElementById('imagePreviewContainer').classList.remove('hidden');
            // Base64 fallback: keeps analysis working even if the web server drops large multipart uploads
            document.getElementById('photoBase64Input').value = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    // ==========================================================
    //  LIVE REAL-TIME SESSION (original face_landmarks.py engine)
    // ==========================================================

    function setLiveStopEnabled(enabled) {
        const button = document.getElementById('liveStopBtn');

        button.disabled = !enabled;
        button.className = enabled
            ? 'w-full py-3 px-5 rounded-2xl text-sm font-semibold text-rose-700 bg-rose-50 border border-rose-200 hover:bg-rose-100 transition flex items-center justify-center gap-2'
            : 'w-full py-3 px-5 rounded-2xl text-sm font-semibold text-stone-500 bg-stone-100 cursor-not-allowed transition flex items-center justify-center gap-2';
    }

    function renderLiveState(data) {
        const dot = document.getElementById('liveStatusDot');
        const statusText = document.getElementById('liveStatusText');
        const fpsBadge = document.getElementById('liveFpsBadge');
        const frameImg = document.getElementById('liveFrameImg');
        const placeholder = document.getElementById('livePlaceholder');
        const landmarkBadge = document.getElementById('liveLandmarkBadge');
        const errorBox = document.getElementById('liveError');

        fpsBadge.textContent = data.fps > 0 ? Math.round(data.fps) + ' fps' : '-- fps';

        if (data.running) {
            if (!data.frames) {
                dot.className = 'w-2.5 h-2.5 rounded-full bg-sky-400 animate-pulse';
                statusText.textContent = 'Starting analyzer…';
            } else if (data.face_detected) {
                dot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse';
                statusText.textContent = 'Face detected — analysing live';
            } else {
                dot.className = 'w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse';
                statusText.textContent = 'Camera live — keep your face in frame';
            }
        } else if (data.has_result) {
            dot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-500';
            statusText.textContent = 'Analysis ready — ' + data.metrics.undertone + ' undertone';
        } else if (data.error) {
            dot.className = 'w-2.5 h-2.5 rounded-full bg-rose-500';
            statusText.textContent = 'Analyzer stopped';
        } else if (data.finished) {
            dot.className = 'w-2.5 h-2.5 rounded-full bg-stone-400';
            statusText.textContent = 'Session ended';
        } else {
            dot.className = 'w-2.5 h-2.5 rounded-full bg-stone-300';
            statusText.textContent = 'Analyzer idle';
        }

        if (data.frame_url && frameImg.dataset.src !== data.frame_url) {
            frameImg.dataset.src = data.frame_url;
            frameImg.src = data.frame_url;
            frameImg.classList.remove('hidden');
            placeholder.classList.add('hidden');
        }

        if (data.landmarks_count > 0 && data.face_detected) {
            landmarkBadge.textContent = data.landmarks_count + ' landmarks';
            landmarkBadge.classList.remove('hidden');
        } else {
            landmarkBadge.classList.add('hidden');
        }

        if (data.metrics) {
            document.getElementById('liveUndertone').textContent = data.metrics.undertone || '--';
            document.getElementById('liveSkinTone').textContent = data.metrics.skin_tone || '--';
            document.getElementById('liveFaceShape').textContent = data.metrics.face_shape || '--';
            document.getElementById('liveHex').textContent = data.metrics.hex_color || '--';
            document.getElementById('liveSwatch').style.backgroundColor = data.metrics.hex_color || '';
        }

        if (data.error) {
            errorBox.textContent = data.error;
            errorBox.classList.remove('hidden');
        } else {
            errorBox.classList.add('hidden');
        }

        setLiveStopEnabled(Boolean(data.running || data.has_result));

        const resultsLink = document.getElementById('liveResultsLink');
        if (data.has_result && !data.running) {
            resultsLink.href = liveResultsUrl;
            resultsLink.classList.remove('hidden');
        } else {
            resultsLink.classList.add('hidden');
        }

        document.getElementById('liveStartBtnText').textContent =
            (data.has_result || data.finished) ? '↻ Restart Real-Time Analysis' : '▶ Start Real-Time Analysis';

        liveRunning = Boolean(data.running);

        if (data.finished && !data.running) {
            stopLivePolling();
        }
    }

    async function pollLiveState() {
        try {
            const response = await fetch(liveStatusUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (!response.ok) {
                return;
            }

            renderLiveState(await response.json());
        } catch (error) {
            // Transient network hiccup — the next poll will retry
        }
    }

    function startLivePolling() {
        if (livePollTimer) {
            return;
        }

        pollLiveState();
        livePollTimer = setInterval(pollLiveState, 1300);
    }

    function stopLivePolling() {
        if (livePollTimer) {
            clearInterval(livePollTimer);
            livePollTimer = null;
        }
    }

    document.getElementById('liveStartForm').addEventListener('submit', function () {
        const button = document.getElementById('liveStartBtn');
        button.disabled = true;
        button.classList.add('opacity-75', 'cursor-not-allowed');
        document.getElementById('liveStartBtnText').textContent = 'Launching analyzer…';
    });

    // ==========================================================
    //  UPLOAD ANALYSIS
    // ==========================================================

    document.getElementById('analysisForm').addEventListener('submit', function (event) {
        const fileInput = document.getElementById('photoInput');
        const base64Input = document.getElementById('photoBase64Input');

        if ((!fileInput.files || !fileInput.files[0]) && !base64Input.value) {
            event.preventDefault();
            alert('Please select a photo to analyse.');
            return;
        }

        const submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true;
        document.getElementById('btnText').textContent = 'Analysing facial features…';
        submitButton.classList.add('opacity-75', 'cursor-not-allowed');
    });

    // Boot: resume polling when a session was just started
    if (liveSessionActive) {
        startLivePolling();
    } else {
        pollLiveState();
    }
</script>
