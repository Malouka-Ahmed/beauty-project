// AR lipstick try-on: phone/laptop camera + MediaPipe Face Landmarker (runs in the browser).
// Loaded as an ES module from ar-tryon.blade.php.
import { FaceLandmarker, FilesetResolver } from 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/vision_bundle.mjs';

const WASM_URL = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/wasm';

const root = document.getElementById('arTryOn');
const MODEL_URL = root.dataset.faceModel;

const video = document.getElementById('arVideo');
const canvas = document.getElementById('arCanvas');
const ctx = canvas.getContext('2d');
const placeholder = document.getElementById('arPlaceholder');
const startBtn = document.getElementById('arStartBtn');
const stopBtn = document.getElementById('arStopBtn');
const statusEl = document.getElementById('arStatus');
const intensityInput = document.getElementById('arIntensity');
const shadeLabel = document.getElementById('arShadeLabel');
const shadeLink = document.getElementById('arShadeLink');

// Lip outlines (MediaPipe face mesh landmark indices), listed in drawing order
const OUTER_LIPS = [61, 185, 40, 39, 37, 0, 267, 269, 270, 409, 291, 375, 321, 405, 314, 17, 84, 181, 91, 146];
const INNER_LIPS = [78, 191, 80, 81, 82, 13, 312, 311, 310, 415, 308, 324, 318, 402, 317, 14, 87, 178, 88, 95];

let landmarker = null;
let stream = null;
let running = false;
let rafId = 0;
let lastVideoTime = -1;
let lastLandmarks = null;
let color = '#C8102E';
let intensity = parseFloat(intensityInput.value);

function setStatus(text, kind) {
    statusEl.textContent = text;
    statusEl.className = 'text-xs font-medium ' + (
        kind === 'error' ? 'text-rose-600' : kind === 'ok' ? 'text-emerald-600' : 'text-stone-500');
}

// ---------- shade swatches ----------
const swatches = Array.from(document.querySelectorAll('[data-swatch]'));

function selectSwatch(btn) {
    swatches.forEach(b => b.classList.remove('ring-4', 'ring-rose-300', 'scale-110'));
    btn.classList.add('ring-4', 'ring-rose-300', 'scale-110');
    color = btn.dataset.hex;
    shadeLabel.textContent = btn.dataset.name;
    if (btn.dataset.productUrl) {
        shadeLink.href = btn.dataset.productUrl;
        shadeLink.textContent = btn.dataset.product + ' →';
        shadeLink.classList.remove('hidden');
    } else {
        shadeLink.classList.add('hidden');
    }
    tintViewerLipstick(color);
}

swatches.forEach(btn => btn.addEventListener('click', () => selectSwatch(btn)));
intensityInput.addEventListener('input', () => { intensity = parseFloat(intensityInput.value); });

// Also recolor the 3D lipstick (bullet material) in the model viewer
function tintViewerLipstick(hex) {
    const viewer = document.getElementById('lipstickViewer');
    try {
        if (!viewer || !viewer.model) return;
        const bullet = viewer.model.materials.find(m => m.name === 'bullet');
        if (bullet) bullet.pbrMetallicRoughness.setBaseColorFactor(hex);
    } catch (e) { /* purely cosmetic, ignore */ }
}
const viewerEl = document.getElementById('lipstickViewer');
if (viewerEl) viewerEl.addEventListener('load', () => tintViewerLipstick(color));

// ---------- drawing ----------
function smoothClosedPath(points) {
    const n = points.length;
    const mid = (a, b) => ({ x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 });
    const start = mid(points[n - 1], points[0]);
    ctx.moveTo(start.x, start.y);
    for (let i = 0; i < n; i++) {
        const p = points[i];
        const m = mid(p, points[(i + 1) % n]);
        ctx.quadraticCurveTo(p.x, p.y, m.x, m.y);
    }
    ctx.closePath();
}

function drawLips(lm) {
    const w = canvas.width, h = canvas.height;
    const toPts = ids => ids.map(i => ({ x: lm[i].x * w, y: lm[i].y * h }));

    ctx.save();
    ctx.beginPath();
    smoothClosedPath(toPts(OUTER_LIPS));
    smoothClosedPath(toPts(INNER_LIPS));
    ctx.fillStyle = color;

    // pass 1: multiply keeps the natural lip texture and shadows
    ctx.globalCompositeOperation = 'multiply';
    ctx.globalAlpha = Math.min(1, intensity + 0.25);
    ctx.fill('evenodd');

    // pass 2: a light normal layer makes the colour look rich on pale lips
    ctx.globalCompositeOperation = 'source-over';
    ctx.globalAlpha = intensity * 0.45;
    ctx.fill('evenodd');
    ctx.restore();
}

function loop() {
    if (!running) return;

    if (video.readyState >= 2 && video.videoWidth) {
        if (canvas.width !== video.videoWidth || canvas.height !== video.videoHeight) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
        }
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        if (video.currentTime !== lastVideoTime) {
            lastVideoTime = video.currentTime;
            try {
                const result = landmarker.detectForVideo(video, performance.now());
                lastLandmarks = (result.faceLandmarks && result.faceLandmarks[0]) || null;
            } catch (e) {
                lastLandmarks = null;
            }
            if (lastLandmarks) {
                setStatus('Face found - try a smile!', 'ok');
            } else {
                setStatus('Looking for your face... hold the phone at arm\'s length in good light.');
            }
        }
        if (lastLandmarks) drawLips(lastLandmarks);
    }
    rafId = requestAnimationFrame(loop);
}

// ---------- start / stop ----------
async function createLandmarker() {
    const fileset = await FilesetResolver.forVisionTasks(WASM_URL);
    const make = delegate => FaceLandmarker.createFromOptions(fileset, {
        baseOptions: { modelAssetPath: MODEL_URL, delegate },
        runningMode: 'VIDEO',
        numFaces: 1,
    });
    try {
        return await make('GPU');
    } catch (e) {
        console.warn('GPU delegate failed, using CPU', e);
        return await make('CPU');
    }
}

async function startCamera() {
    if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        setStatus('The camera needs a secure (https) address. Open the site through your ngrok https link.', 'error');
        return;
    }

    startBtn.disabled = true;
    startBtn.classList.add('opacity-60');

    try {
        if (!landmarker) {
            setStatus('Loading the AI face model (first time takes a few seconds)...');
            landmarker = await createLandmarker();
        }

        setStatus('Starting camera...');
        stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 960 } },
            audio: false,
        });
        video.srcObject = stream;
        video.muted = true;
        await video.play();

        placeholder.classList.add('hidden');
        canvas.classList.remove('hidden');
        stopBtn.classList.remove('hidden');
        startBtn.classList.add('hidden');

        running = true;
        lastVideoTime = -1;
        lastLandmarks = null;
        setStatus('Looking for your face...');
        loop();
    } catch (err) {
        console.error(err);
        if (err && (err.name === 'NotAllowedError' || err.name === 'SecurityError')) {
            setStatus('Camera permission was blocked. Allow the camera for this site in your browser settings, then try again.', 'error');
        } else if (err && err.name === 'NotFoundError') {
            setStatus('No camera was found on this device.', 'error');
        } else {
            setStatus('Could not start the try-on: ' + (err && err.message ? err.message : err), 'error');
        }
        landmarker = landmarker || null;
    } finally {
        startBtn.disabled = false;
        startBtn.classList.remove('opacity-60');
    }
}

function stopCamera() {
    running = false;
    cancelAnimationFrame(rafId);
    if (stream) {
        stream.getTracks().forEach(t => t.stop());
        stream = null;
    }
    video.srcObject = null;
    canvas.classList.add('hidden');
    placeholder.classList.remove('hidden');
    stopBtn.classList.add('hidden');
    startBtn.classList.remove('hidden');
    setStatus('Camera stopped.');
}

startBtn.addEventListener('click', startCamera);
stopBtn.addEventListener('click', stopCamera);
document.addEventListener('visibilitychange', () => { if (document.hidden && running) stopCamera(); });

// Pick the first shade by default
if (swatches.length) selectSwatch(swatches[0]);
