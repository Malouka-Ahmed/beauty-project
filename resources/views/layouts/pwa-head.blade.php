{{-- PWA: lets the site be installed on a phone like a real app --}}
<meta name="theme-color" content="#be123c">
{{-- crossorigin="use-credentials" keeps the manifest working through ngrok's warning page --}}
<link rel="manifest" href="{{ asset('manifest.json') }}" crossorigin="use-credentials">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}">
<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="AI Beauty">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<style>
    /* stop the page "bouncing" sideways and remove the grey tap flash, so it feels more like an app */
    html { -webkit-tap-highlight-color: transparent; }
    body { overscroll-behavior-y: none; }
</style>
