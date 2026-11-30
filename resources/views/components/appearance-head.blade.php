@props(['institutional' => false])
<script src="{{ asset('js/appearance.js') }}?v={{ filemtime(public_path('js/appearance.js')) }}" data-navigate-once></script>
<link rel="preload" href="{{ asset($institutional ? 'fonts/source-sans-3-variable.woff2' : 'fonts/source-sans-3.woff2') }}" as="font" type="font/woff2" crossorigin>
