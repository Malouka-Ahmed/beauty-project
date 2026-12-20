<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BeautyBarController extends Controller
{
    /**
     * Show the AI Beauty Bar diagnostic page.
     */
    public function index()
    {
        $recentAnalyzed = session('face_analysis');
        return view('beauty-bar', compact('recentAnalyzed'));
    }

    /**
     * Analyze uploaded face photo using MediaPipe & OpenCV Python engine.
     */
    public function analyze(Request $request)
    {
        $hasUpload = $request->hasFile('photo');
        $hasBase64 = !empty($request->input('photo_base64'));

        if (!$hasUpload && !$hasBase64) {
            return back()->with('error', 'Please upload a photo or capture a frame from your webcam.')->withInput();
        }

        $targetDir = public_path('uploads/analysis');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $fileName = 'face_' . time() . '_' . uniqid();

        if ($hasUpload) {
            $file = $request->file('photo');
            $extension = $file->getClientOriginalExtension() ?: 'jpg';
            $fileName .= '.' . $extension;
            $inputPath = $targetDir . DIRECTORY_SEPARATOR . $fileName;
            $file->move($targetDir, $fileName);
        } else {
            // Process Webcam base64 snapshot
            $base64Data = $request->input('photo_base64');
            if (preg_match('/^data:image\/(\w+);base64,/', $base64Data, $type)) {
                $base64Data = substr($base64Data, strpos($base64Data, ',') + 1);
                $type = strtolower($type[1]);
                if (!in_array($type, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $type = 'jpg';
                }
            } else {
                $type = 'jpg';
            }
            $base64Data = base64_decode($base64Data);
            if ($base64Data === false) {
                return back()->with('error', 'Failed to process webcam image data.')->withInput();
            }
            $fileName .= '.' . $type;
            $inputPath = $targetDir . DIRECTORY_SEPARATOR . $fileName;
            file_put_contents($inputPath, $base64Data);
        }

        $annotatedFileName = 'annotated_' . $fileName;
        $annotatedPath = $targetDir . DIRECTORY_SEPARATOR . $annotatedFileName;

        // Ensure the image is normalized to standard JPEG using PHP GD if needed (e.g. AVIF, WebP, HEIC/AVIF containers)
        if (function_exists('imagecreatefromstring')) {
            $rawContent = @file_get_contents($inputPath);
            if ($rawContent !== false) {
                $gdImg = @imagecreatefromstring($rawContent);
                if ($gdImg !== false) {
                    // Re-save as clean JPEG to guarantee 100% compatibility with OpenCV / MediaPipe
                    imagejpeg($gdImg, $inputPath, 92);
                    imagedestroy($gdImg);
                }
            }
        }

        // Locate python executable
        $pythonExec = 'python';
        $candidates = [
            'C:\\Program Files\\Python312\\python.exe',
            'python',
            'python3'
        ];
        foreach ($candidates as $cand) {
            if ($cand === 'python' || file_exists($cand)) {
                $pythonExec = $cand;
                break;
            }
        }

        $scriptPath = base_path('analyze_face.py');
        if (!file_exists($scriptPath)) {
            $scriptPath = base_path('python/analyze_face.py');
        }

        // On Windows with spaces in path, format properly
        $command = '"' . $pythonExec . '" ' . escapeshellarg($scriptPath) . ' ' . escapeshellarg($inputPath) . ' ' . escapeshellarg($annotatedPath);
        
        $outputLines = [];
        $returnCode = 0;
        exec($command, $outputLines, $returnCode);

        // Find the line containing JSON in case MediaPipe outputs info/warning logs to stdout
        $result = null;
        for ($i = count($outputLines) - 1; $i >= 0; $i--) {
            $trimmed = trim($outputLines[$i]);
            if (str_starts_with($trimmed, '{') && str_ends_with($trimmed, '}')) {
                $decoded = json_decode($trimmed, true);
                if ($decoded && isset($decoded['success'])) {
                    $result = $decoded;
                    break;
                }
            }
        }

        if (!$result || !isset($result['success']) || !$result['success']) {
            $errorMessage = $result['error'] ?? 'Face analysis could not be completed. Make sure your face is clearly visible, well-lit, and front-facing.';
            return back()->with('error', $errorMessage)->withInput();
        }

        // Match recommended products based on detected skin tone & undertone
        $undertone = $result['undertone'] ?? 'Neutral';
        $skinTone = $result['skin_tone'] ?? 'Medium';
        $skinType = $result['skin_type'] ?? null;

        $matchedProducts = Product::where(function ($q) use ($undertone) {
                $q->where('undertone', $undertone)->orWhere('undertone', 'All');
            })
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->orderByDesc('reviews_avg_rating')
            ->take(6)
            ->get();

        $analysisData = [
            'skin_tone' => $skinTone,
            'undertone' => $undertone,
            'skin_type' => $skinType,
            'face_shape' => $result['face_shape'] ?? 'Oval',
            'landmarks_count' => $result['landmarks_count'] ?? 468,
            'hex_color' => $result['hex_color'] ?? '#E6BAA0',
            'luminance' => $result['luminance'] ?? 140,
            'original_image' => asset('uploads/analysis/' . $fileName),
            'annotated_image' => file_exists($annotatedPath) ? asset('uploads/analysis/' . $annotatedFileName) : asset('uploads/analysis/' . $fileName),
            'matched_products' => $matchedProducts,
        ];

        // Update user's beauty profile if authenticated
        if (auth()->check()) {
            auth()->user()->beautyProfile()->updateOrCreate([], [
                'undertone' => $undertone,
                'skin_tone' => $skinTone,
                'skin_type' => $skinType,
            ]);
        }

        return view('beauty-bar', [
            'analysis' => $analysisData,
            'matchedProducts' => $matchedProducts
        ])->with('success', 'Face analysis completed successfully!');
    }

    // ==================================================================
    //  REALTIME (original webcam script) SESSION CONTROL
    // ==================================================================

    /**
     * POST /beauty-bar/live/start
     *
     * Launches the original real-time webcam analyzer (face_landmarks.py) as a
     * detached process. The script opens its native OpenCV window on the machine
     * running the server and publishes live metrics to a JSON file that the
     * browser polls through liveStatus().
     */
    public function startLive()
    {
        $resultPath = $this->liveResultPath();
        $framePath = $this->liveFramePath();

        $this->ensureDirectory(dirname($resultPath));
        $this->ensureDirectory(dirname($framePath));

        // Reset any previous session so the UI starts clean
        if (file_exists($resultPath)) {
            @unlink($resultPath);
        }

        $scriptPath = $this->liveScriptPath();

        if (!$scriptPath) {
            return back()->with('error', 'Live analyzer script (face_landmarks.py) could not be found.');
        }

        // Seed a "starting" state so the UI has something to render immediately
        $this->writeLiveState([
            'running' => true,
            'finished' => false,
            'error' => null,
            'face_detected' => false,
            'updated_at' => time(),
            'pid' => 0,
        ]);

        $pid = $this->spawnDetached($this->pythonBinary(true), $scriptPath, $resultPath, $framePath);

        if ($pid <= 0) {
            // Fall back to the console interpreter (pythonw.exe may be missing)
            $pid = $this->spawnDetached($this->pythonBinary(false), $scriptPath, $resultPath, $framePath);
        }

        $state = $this->readLiveState() ?? [];

        if ($pid <= 0) {
            $state['running'] = false;
            $state['finished'] = true;
            $state['error'] = 'Could not launch the real-time analyzer. Make sure Python with MediaPipe and OpenCV is installed.';
            $this->writeLiveState($state);

            return back()->with('error', $state['error']);
        }

        $state['pid'] = $pid;
        $this->writeLiveState($state);

        return redirect()->route('beauty-bar')
            ->with('live_active', true)
            ->with('success', 'Real-time analyzer launched. A camera window opened on the server machine — press Q there, or click "Use Latest Snapshot" here when you are ready.');
    }

    /**
     * GET /beauty-bar/live/status  (JSON polled by the browser)
     */
    public function liveStatus()
    {
        $state = $this->readLiveState();

        if (!$state) {
            return response()->json([
                'exists' => false,
                'running' => false,
                'finished' => false,
                'face_detected' => false,
                'landmarks_count' => 0,
                'fps' => 0,
                'frames' => 0,
                'metrics' => null,
                'frame_url' => null,
                'has_result' => false,
                'results_url' => null,
                'error' => null,
            ]);
        }

        $running = (bool) ($state['running'] ?? false);
        $updatedAt = (float) ($state['updated_at'] ?? 0);

        // A closed window leaves "running" behind — detect the stale state
        $stale = $running && $updatedAt > 0 && (microtime(true) - $updatedAt) > 8;

        if ($stale) {
            $running = false;
            $state['running'] = false;
            $state['finished'] = true;

            if (empty($state['skin_tone'])) {
                $state['error'] = $state['error']
                    ?? 'The real-time session ended before a face was analysed.';
            }

            $this->writeLiveState($state);
        }

        $hasResult = !empty($state['skin_tone']) && !empty($state['undertone']);
        $frameUrl = null;

        if (file_exists($this->liveFramePath())) {
            $frameUrl = asset('uploads/analysis/live_frame.jpg') . '?v=' . (int) $updatedAt;
        }

        return response()->json([
            'exists' => true,
            'running' => $running,
            'finished' => (bool) ($state['finished'] ?? false),
            'stale' => $stale,
            'pid' => (int) ($state['pid'] ?? 0),
            'face_detected' => (bool) ($state['face_detected'] ?? false),
            'landmarks_count' => (int) ($state['landmarks_count'] ?? 0),
            'fps' => (float) ($state['fps'] ?? 0),
            'frames' => (int) ($state['frames'] ?? 0),
            'face_frames' => (int) ($state['face_frames'] ?? 0),
            'metrics' => $hasResult ? [
                'skin_tone' => $state['skin_tone'],
                'undertone' => $state['undertone'],
                'face_shape' => $state['face_shape'] ?? null,
                'hex_color' => $state['hex_color'] ?? null,
                'luminance' => $state['luminance'] ?? null,
            ] : null,
            'frame_url' => $frameUrl,
            'has_result' => $hasResult,
            'results_url' => $hasResult ? route('beauty-bar.live.results') : null,
            'error' => $state['error'] ?? null,
        ]);
    }

    /**
     * POST /beauty-bar/live/stop
     *
     * Stops the native analyzer (taskkill) and hands the last snapshot over to
     * the recommendation engine.
     */
    public function stopLive()
    {
        $state = $this->readLiveState();

        if (!$state) {
            return redirect()->route('beauty-bar')
                ->with('error', 'No real-time session was found. Please start the analyzer first.');
        }

        $pid = (int) ($state['pid'] ?? 0);

        if ($pid > 0 && $this->isProcessRunning($pid)) {
            $this->killProcess($pid);
        }

        // Give the script a moment to flush its final frame/result
        usleep(400000);

        $state = $this->readLiveState() ?? $state;
        $hasResult = !empty($state['skin_tone']) && !empty($state['undertone']);

        $state['running'] = false;
        $state['finished'] = true;

        if (!$hasResult) {
            $state['error'] = $state['error']
                ?? 'The real-time session stopped before a face was detected. Please try again facing the camera in good light.';
        }

        $this->writeLiveState($state);

        if (!$hasResult) {
            return redirect()->route('beauty-bar')->with('error', $state['error']);
        }

        return redirect()->route('beauty-bar.live.results');
    }

    /**
     * GET /beauty-bar/live/results
     *
     * Renders the recommendation view from the completed live session.
     */
    public function liveResults()
    {
        $state = $this->readLiveState();

        if (!$state || empty($state['skin_tone']) || empty($state['undertone'])) {
            return redirect()->route('beauty-bar')
                ->with('error', 'No completed real-time analysis was found. Start a live scan and keep your face in frame.');
        }

        $undertone = $state['undertone'];
        $skinTone = $state['skin_tone'];

        $matchedProducts = Product::where(function ($q) use ($undertone) {
                $q->where('undertone', $undertone)->orWhere('undertone', 'All');
            })
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->orderByDesc('reviews_avg_rating')
            ->take(6)
            ->get();

        // Keep the live snapshot under a stable, session-specific name
        $snapshotUrl = null;
        $liveFrame = $this->liveFramePath();

        if (file_exists($liveFrame)) {
            $snapshotName = 'live_result_' . time() . '_' . uniqid() . '.jpg';

            if (@copy($liveFrame, public_path('uploads/analysis/' . $snapshotName))) {
                $snapshotUrl = asset('uploads/analysis/' . $snapshotName);
            }
        }

        $analysisData = [
            'skin_tone' => $skinTone,
            'undertone' => $undertone,
            'face_shape' => $state['face_shape'] ?? 'Oval',
            'landmarks_count' => $state['landmarks_count'] ?? 468,
            'hex_color' => $state['hex_color'] ?? '#E6BAA0',
            'luminance' => $state['luminance'] ?? 140,
            'mode' => 'realtime',
            'fps' => round((float) ($state['fps'] ?? 0), 1),
            'frames' => (int) ($state['frames'] ?? 0),
            'face_frames' => (int) ($state['face_frames'] ?? 0),
            'original_image' => $snapshotUrl,
            'annotated_image' => $snapshotUrl,
            'matched_products' => $matchedProducts,
        ];

        // Keep the profile in sync for signed-in users
        if (auth()->check() && auth()->user()->beautyProfile) {
            auth()->user()->beautyProfile->update([
                'undertone' => $undertone,
                'skin_tone' => $skinTone,
            ]);
        }

        session(['face_analysis' => $analysisData]);

        return view('beauty-bar', [
            'analysis' => $analysisData,
            'matchedProducts' => $matchedProducts,
        ])->with('success', 'Real-time face analysis completed successfully!');
    }

    // ==================================================================
    //  LIVE SESSION HELPERS
    // ==================================================================

    private function liveResultPath(): string
    {
        return storage_path('app/face_live.json');
    }

    private function liveFramePath(): string
    {
        return public_path('uploads/analysis/live_frame.jpg');
    }

    private function liveScriptPath(): ?string
    {
        foreach (['face_landmarks.py', 'python/face_landmarks.py'] as $relative) {
            $path = base_path($relative);

            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }

    private function ensureDirectory(string $directory): void
    {
        if ($directory !== '' && !is_dir($directory)) {
            @mkdir($directory, 0777, true);
        }
    }

    /**
     * Resolve the python interpreter to use.
     *
     * @param bool $windowless Prefer pythonw.exe so no console window pops up.
     */
    private function pythonBinary(bool $windowless = false): string
    {
        $executable = $windowless ? 'pythonw.exe' : 'python.exe';

        foreach ([
            'C:\\Program Files\\Python312\\' . $executable,
            'C:\\Program Files\\Python311\\' . $executable,
            'C:\\Python312\\' . $executable,
            'C:\\Python311\\' . $executable,
        ] as $candidate) {
            if (file_exists($candidate)) {
                return $candidate;
            }
        }

        // Fall back to whatever is available on PATH
        $lookup = trim((string) @shell_exec('where ' . ($windowless ? 'pythonw' : 'python') . ' 2>NUL'));

        if ($lookup !== '') {
            $first = trim((string) strtok($lookup, "\r\n"));

            if ($first !== '' && file_exists($first)) {
                return $first;
            }
        }

        return $windowless ? 'pythonw' : 'python';
    }

    /**
     * Launch a detached process and return its PID (0 when it could not start).
     */
    private function spawnDetached(string $binary, string $script, string $resultPath, string $framePath): int
    {
        $quote = static fn (string $value): string => "'" . str_replace("'", "''", $value) . "'";

        if (PHP_OS_FAMILY === 'Windows') {
            $logDirectory = storage_path('logs');
            $this->ensureDirectory($logDirectory);

            $stdOut = $logDirectory . DIRECTORY_SEPARATOR . 'live_analyzer.log';
            $stdErr = $logDirectory . DIRECTORY_SEPARATOR . 'live_analyzer_error.log';

            $arguments = '"' . $script . '" "' . $resultPath . '" "' . $framePath . '"';

            $command = 'powershell -NoProfile -Command "Start-Process -FilePath '
                . $quote($binary)
                . ' -ArgumentList ' . $quote($arguments)
                . ' -RedirectStandardOutput ' . $quote($stdOut)
                . ' -RedirectStandardError ' . $quote($stdErr)
                . ' -PassThru | Select-Object -ExpandProperty Id"';

            $output = [];
            $returnCode = 0;
            exec($command, $output, $returnCode);

            $pid = (int) trim(implode('', $output));

            return $pid > 0 ? $pid : 0;
        }

        // POSIX fallback
        $command = 'nohup ' . escapeshellarg($binary)
            . ' ' . escapeshellarg($script)
            . ' ' . escapeshellarg($resultPath)
            . ' ' . escapeshellarg($framePath)
            . ' > /dev/null 2>&1 & echo $!';

        $pid = (int) trim((string) @shell_exec($command));

        return $pid > 0 ? $pid : 0;
    }

    private function isProcessRunning(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $output = [];
            exec('tasklist /FI "PID eq ' . $pid . '" /NH 2>NUL', $output);
            $listing = strtolower(implode(' ', $output));

            return str_contains($listing, (string) $pid);
        }

        return function_exists('posix_kill') ? @posix_kill($pid, 0) : false;
    }

    private function killProcess(int $pid): void
    {
        if ($pid <= 0) {
            return;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            exec('taskkill /PID ' . $pid . ' /T /F 2>NUL');

            return;
        }

        @exec('kill -9 ' . $pid . ' 2>/dev/null');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readLiveState(): ?array
    {
        $path = $this->liveResultPath();

        if (!file_exists($path)) {
            return null;
        }

        $decoded = json_decode((string) @file_get_contents($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array<string, mixed> $state
     */
    private function writeLiveState(array $state): void
    {
        $path = $this->liveResultPath();
        $this->ensureDirectory(dirname($path));

        @file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
        // ==================================================================
    //  VIRTUAL TRY-ON (python/beauty_web_bridge.py)
    // ==================================================================

    private function tryOnResultPath(): string  { return storage_path('app/tryon_live.json'); }
    private function tryOnCommandPath(): string { return storage_path('app/tryon_command.json'); }
    private function tryOnFramePath(): string   { return public_path('uploads/analysis/tryon_frame.jpg'); }

    private function tryOnScriptPath(): ?string
    {
        foreach (['python/beauty_web_bridge.py', 'beauty_web_bridge.py'] as $relative) {
            $path = base_path($relative);
            if (file_exists($path)) {
                return $path;
            }
        }
        return null;
    }

    private function readJsonFile(string $path): ?array
    {
        if (!file_exists($path)) {
            return null;
        }
        $decoded = json_decode((string) @file_get_contents($path), true);
        return is_array($decoded) ? $decoded : null;
    }

    /** Write via a temp file + rename so Python never reads a half-written file. */
    private function writeJsonFile(string $path, array $data): void
    {
        $this->ensureDirectory(dirname($path));
        $tmp = $path . '.tmp';
        file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_SLASHES));
        @rename($tmp, $path);
    }

    /** POST /beauty-bar/tryon/start */
        /**
     * Start a background process WITHOUT waiting for it.
     * (exec() waits until the child closes its output pipe, which never happens while
     *  Python keeps running, so the request hangs until PHP's 30 s limit and freezes
     *  the whole `php artisan serve` server.)
     */
    private function launchInBackground(string $binary, string $script, string $resultPath, string $framePath): void
    {
        $logDirectory = storage_path('logs');
        $this->ensureDirectory($logDirectory);
        $sep = DIRECTORY_SEPARATOR;

        if (PHP_OS_FAMILY === 'Windows') {
            $command = 'start "" /B "' . $binary . '" "' . $script . '" "' . $resultPath . '" "' . $framePath . '"'
                . ' > "' . $logDirectory . $sep . 'tryon_out.log" 2> "' . $logDirectory . $sep . 'tryon_error.log"';
            pclose(popen($command, 'r'));
            return;
        }

        $command = 'nohup ' . escapeshellarg($binary) . ' ' . escapeshellarg($script)
            . ' ' . escapeshellarg($resultPath) . ' ' . escapeshellarg($framePath)
            . ' > /dev/null 2>&1 &';
        shell_exec($command);
    }

    /** POST /beauty-bar/tryon/start */
    public function startTryOn()
    {
        $resultPath = $this->tryOnResultPath();
        $framePath  = $this->tryOnFramePath();
        $this->ensureDirectory(dirname($resultPath));
        $this->ensureDirectory(dirname($framePath));

        // Already starting or running? (Python refreshes updated_at several times a second.)
        $state = $this->readJsonFile($resultPath);
        if ($state && ($state['running'] ?? false) && (microtime(true) - (float) ($state['updated_at'] ?? 0)) < 20) {
            return response()->json(['ok' => true, 'already_running' => true]);
        }

        // The camera can only be opened by one script: stop the live analyzer first.
        $live = $this->readLiveState();
        if ($live && $this->isProcessRunning((int) ($live['pid'] ?? 0))) {
            $this->killProcess((int) $live['pid']);
        }

        $script = $this->tryOnScriptPath();
        if (!$script) {
            return response()->json(['ok' => false, 'error' => 'beauty_web_bridge.py could not be found.'], 500);
        }

        @unlink($resultPath);
        @unlink($this->tryOnCommandPath());

        // Seed a state BEFORE launching so Python's own writes are never overwritten.
        $this->writeJsonFile($resultPath, [
            'running' => true, 'pid' => 0, 'updated_at' => microtime(true),
            'message' => 'Starting camera...',
        ]);

        $this->launchInBackground($this->pythonBinary(true), $script, $resultPath, $framePath);

        return response()->json(['ok' => true]);
    }

    /** GET /beauty-bar/tryon/status  (poll this ~4 times per second) */
    public function tryOnStatus()
    {
        $state = $this->readJsonFile($this->tryOnResultPath());
        if (!$state) {
            return response()->json(['exists' => false, 'running' => false]);
        }

        // Startup (loading MediaPipe) can take a few seconds, so allow 15 s before "stale".
        $running   = (bool) ($state['running'] ?? false);
        $updatedAt = (float) ($state['updated_at'] ?? 0);
        if ($running && $updatedAt > 0 && (microtime(true) - $updatedAt) > 15) {
            $running = false;
            $state['error'] = $state['error'] ?? 'The try-on stopped responding.';
        }

        $state['exists']    = true;
        $state['running']   = $running;
        $state['frame_url'] = file_exists($this->tryOnFramePath())
            ? asset('uploads/analysis/tryon_frame.jpg') . '?v=' . (int) ($state['frame_id'] ?? 0)
            : null;

        return response()->json($state);
    }

    /** POST /beauty-bar/tryon/command  { action, code?, value? } */
    public function tryOnCommand(Request $request)
    {
        $data = $request->validate([
            'action' => 'required|in:apply,scan,stop_scan,clear,intensity',
            'code'   => 'nullable|regex:/^\d{8,14}$/',
            'value'  => 'nullable|numeric|between:0.1,1',
        ]);

        if ($data['action'] === 'apply' && empty($data['code'])) {
            return response()->json(['ok' => false, 'error' => 'A product code is required.'], 422);
        }

        $this->writeJsonFile(
            $this->tryOnCommandPath(),
            array_filter($data, fn ($v) => $v !== null)
        );

        return response()->json(['ok' => true]);
    }

    /** POST /beauty-bar/tryon/stop */
    public function stopTryOn()
    {
        $state = $this->readJsonFile($this->tryOnResultPath());
        $pid   = (int) ($state['pid'] ?? 0);

        // Ask nicely first so the camera is released cleanly...
        $this->writeJsonFile($this->tryOnCommandPath(), ['action' => 'quit']);
        for ($i = 0; $i < 10 && $pid > 0 && $this->isProcessRunning($pid); $i++) {
            usleep(200000);
        }
        // ...then force it if it is still alive.
        if ($pid > 0 && $this->isProcessRunning($pid)) {
            $this->killProcess($pid);
        }

        return response()->json(['ok' => true]);
    }
}

