<?php

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Write a live-session state file the way face_landmarks.py does.
 */
function writeLiveState(array $overrides = []): string
{
    $path = storage_path('app/face_live.json');

    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0777, true);
    }

    $state = array_merge([
        'pid' => 0,
        'running' => true,
        'finished' => false,
        'error' => null,
        'face_detected' => true,
        'landmarks_count' => 478,
        'skin_tone' => 'Medium',
        'undertone' => 'Warm',
        'face_shape' => 'Heart / Square',
        'hex_color' => '#b1785f',
        'rgb' => [177, 120, 95],
        'luminance' => 134.6,
        'fps' => 22.3,
        'frames' => 80,
        'face_frames' => 77,
        'updated_at' => microtime(true),
        'frame_file' => null,
    ], $overrides);

    file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT));

    return $path;
}

afterEach(function () {
    foreach (['app/face_live.json', 'app/face_live.json.tmp'] as $relative) {
        $path = storage_path($relative);
        if (file_exists($path)) {
            unlink($path);
        }
    }

    $liveFrame = public_path('uploads/analysis/live_frame.jpg');
    if (file_exists($liveFrame)) {
        unlink($liveFrame);
    }
});

it('renders the beauty bar with the realtime scanner', function () {
    $response = $this->get('/beauty-bar');

    $response->assertOk()
        ->assertSee('AI Beauty Bar')
        ->assertSee('Face Scanner')
        ->assertSee('Start Real-Time Analysis')
        ->assertSee('Use Latest Snapshot')
        ->assertSee('beauty-bar/live/status', false)
        ->assertSee('Real-time webcam analysis');
});

it('reports an idle analyzer when no live session exists', function () {
    $response = $this->getJson('/beauty-bar/live/status');

    $response->assertOk()
        ->assertJson([
            'exists' => false,
            'running' => false,
            'finished' => false,
            'has_result' => false,
        ]);
});

it('streams live metrics published by the realtime python engine', function () {
    writeLiveState();

    $response = $this->getJson('/beauty-bar/live/status');

    $response->assertOk()
        ->assertJsonPath('exists', true)
        ->assertJsonPath('running', true)
        ->assertJsonPath('face_detected', true)
        ->assertJsonPath('landmarks_count', 478)
        ->assertJsonPath('metrics.undertone', 'Warm')
        ->assertJsonPath('metrics.skin_tone', 'Medium')
        ->assertJsonPath('metrics.face_shape', 'Heart / Square')
        ->assertJsonPath('metrics.hex_color', '#b1785f')
        ->assertJsonPath('has_result', true);
});

it('treats a stale live session as finished', function () {
    writeLiveState(['updated_at' => microtime(true) - 60]);

    $response = $this->getJson('/beauty-bar/live/status');

    $response->assertOk()
        ->assertJsonPath('running', false)
        ->assertJsonPath('stale', true)
        ->assertJsonPath('finished', true);
});

it('renders recommendations from a completed realtime session', function () {
    Product::create([
        'name' => 'Silk Skin Tint',
        'brand' => 'Lumière',
        'category' => 'Foundation',
        'description' => 'Warm undertone skin tint.',
        'price' => 39.00,
        'skin_type' => 'All',
        'skin_concerns' => 'Dullness, Dryness',
        'undertone' => 'Warm',
        'shade' => 'Golden Beige',
        'finish' => 'Natural',
        'ingredients' => 'Niacinamide',
        'image' => null,
    ]);

    writeLiveState([
        'running' => false,
        'finished' => true,
        'fps' => 0.0,
    ]);

    $response = $this->get('/beauty-bar/live/results');

    $response->assertOk()
        ->assertSee('Live Webcam Snapshot')
        ->assertSee('Warm')
        ->assertSee('Silk Skin Tint')
        ->assertSee('Recommended For You');
});

it('redirects back when results are requested without a session', function () {
    $response = $this->get('/beauty-bar/live/results');

    $response->assertRedirect('/beauty-bar');
    $response->assertSessionHas('error');
});

it('stops a finished session and forwards to the results page', function () {
    writeLiveState(['running' => true, 'finished' => false, 'pid' => 0]);

    $response = $this->post('/beauty-bar/live/stop');

    $response->assertRedirect('/beauty-bar/live/results');

    $state = json_decode(file_get_contents(storage_path('app/face_live.json')), true);

    expect($state['running'])->toBeFalse()
        ->and($state['finished'])->toBeTrue();
});
