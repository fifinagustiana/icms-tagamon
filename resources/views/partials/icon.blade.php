@php
    $class = $class ?? 'w-[18px] h-[18px]';
    $icons = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="2" fill="currentColor" fill-opacity="0.15"/><rect x="14" y="3" width="7" height="7" rx="2" fill="currentColor" fill-opacity="0.15"/><rect x="3" y="14" width="7" height="7" rx="2" fill="currentColor" fill-opacity="0.15"/><rect x="14" y="14" width="7" height="7" rx="2" fill="currentColor" fill-opacity="0.15"/><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"',
        'arrow-down-circle' => '<circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.15"/><circle cx="12" cy="12" r="9"/><path d="M12 7v8M8.5 11.5 12 15l3.5-3.5"/>',
        'arrow-up-circle' => '<circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.15"/><circle cx="12" cy="12" r="9"/><path d="M12 17V9M8.5 12.5 12 9l3.5 3.5"/>',
        'layers' => '<path d="M12 2 2 7l10 5 10-5-10-5Z" fill="currentColor" fill-opacity="0.2"/><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/>',
        'box' => '<path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" fill="currentColor" fill-opacity="0.15"/><path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/>',
        'tag' => '<path d="M20.5 12.5 12.9 20a2 2 0 0 1-2.8 0l-7-7a2 2 0 0 1 0-2.9L10.6 2.6A2 2 0 0 1 12 2H19a2 2 0 0 1 2 2v7a2 2 0 0 1-.5 1.5Z" fill="currentColor" fill-opacity="0.15"/><path d="M20.5 12.5 12.9 20a2 2 0 0 1-2.8 0l-7-7a2 2 0 0 1 0-2.9L10.6 2.6A2 2 0 0 1 12 2H19a2 2 0 0 1 2 2v7a2 2 0 0 1-.5 1.5Z"/><circle cx="15" cy="8" r="1.4" fill="currentColor"/>',
        'truck' => '<rect x="1" y="6" width="14" height="10" rx="2" fill="currentColor" fill-opacity="0.15"/><rect x="1" y="6" width="14" height="10" rx="2"/><path d="M15 10h4l3 3v3h-7z"/><circle cx="6" cy="18.5" r="2" fill="currentColor"/><circle cx="17.5" cy="18.5" r="2" fill="currentColor"/>',
        'briefcase' => '<rect x="2.5" y="7.5" width="19" height="12" rx="2.5" fill="currentColor" fill-opacity="0.15"/><rect x="2.5" y="7.5" width="19" height="12" rx="2.5"/><path d="M8 7.5V6a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v1.5"/><path d="M2.5 12.5h19"/>',
        'file-text' => '<path d="M6 2h9l5 5v13a2 2 0 0 1-2 2h-12A2 2 0 0 1 4 20V4a2 2 0 0 1 2-2Z" fill="currentColor" fill-opacity="0.15"/><path d="M6 2h9l5 5v13a2 2 0 0 1-2 2h-12A2 2 0 0 1 4 20V4a2 2 0 0 1 2-2Z"/><path d="M14 2v5h5"/><path d="M8.5 13h7M8.5 16.5h7"/>',
        'user' => '<circle cx="12" cy="8" r="4" fill="currentColor" fill-opacity="0.15"/><circle cx="12" cy="8" r="4"/><path d="M4 21c1.6-4 5-6 8-6s6.4 2 8 6"/>',
        'log-out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'search' => '<circle cx="11" cy="11" r="7" fill="currentColor" fill-opacity="0.15"/><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'bell' => '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" fill="currentColor" fill-opacity="0.15"/><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'trending-up' => '<path d="M22 7 13.5 15.5 8.5 10.5 2 17"/><path d="M16 7h6v6"/>',
        'trending-down' => '<path d="M22 17 13.5 8.5 8.5 13.5 2 7"/><path d="M16 17h6v-6"/>',
        'alert-triangle' => '<path d="M10.3 3.9 1.8 18a1.6 1.6 0 0 0 1.4 2.5h17.6a1.6 1.6 0 0 0 1.4-2.5L13.7 3.9a1.6 1.6 0 0 0-2.8 0Z" fill="currentColor" fill-opacity="0.2"/><path d="M10.3 3.9 1.8 18a1.6 1.6 0 0 0 1.4 2.5h17.6a1.6 1.6 0 0 0 1.4-2.5L13.7 3.9a1.6 0 0 0-2.8 0Z"/><path d="M12 9v4M12 17h.01"/>',
        'chevron-right' => '<path d="m9 6 6 6-6 6"/>',
        'download' => '<path d="M12 3v12M7 10l5 5 5-5"/><path d="M4 19h16"/>',
        'filter' => '<path d="M4 4h16l-6.5 8v6l-3 2v-8L4 4Z"/>',
        'clock' => '<circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.15"/><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
        'x' => '<path d="m5 5 14 14M19 5 5 19"/>',
        // Ikon Lucu Bertema Kontraktor & Material
        'helmet' => '<path d="M2 15h20v2a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-2Z" fill="currentColor"/><path d="M4 15A8 8 0 0 1 20 15" fill="currentColor" fill-opacity="0.25"/><path d="M4 15A8 8 0 0 1 20 15"/><path d="M12 7v8M8 8.5v6.5M16 8.5v6.5"/>',
        'crane' => '<path d="M3 21h18M5 21V4l14 5M5 9h14M19 9v7l-2 2h4l-2-2" stroke-width="1.8"/>',
        'brick' => '<rect x="2" y="5" width="20" height="14" rx="2" fill="currentColor" fill-opacity="0.15"/><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 12h20M12 5v7M7 12v7M17 12v7"/>',
        'cone' => '<path d="M8 21h8M4 21h16M10 3h4l3 18H7l3-18Z" fill="currentColor" fill-opacity="0.2"/><path d="M10 3h4l3 18H7l3-18Z"/><path d="M8.5 12h7M7.5 17h9"/>',
        'hammer' => '<path d="m14 4 6 6-2 2-6-6 2-2Z" fill="currentColor"/><path d="m4 20 8-8M15 5l4 4"/>',
        'sparkle' => '<path d="m12 2 2.5 6.5L21 11l-6.5 2.5L12 20l-2.5-6.5L3 11l6.5-2.5L12 2Z" fill="currentColor"/>',
        'flower' => '<circle cx="12" cy="12" r="2.5" fill="currentColor"/><path d="M12 5.5a2.5 2.5 0 0 1 2.5 2.5v.5A2.5 2.5 0 0 1 12 11a2.5 2.5 0 0 1-2.5-2.5V8A2.5 2.5 0 0 1 12 5.5ZM18.5 12a2.5 2.5 0 0 1-2.5 2.5h-.5A2.5 2.5 0 0 1 13 12a2.5 2.5 0 0 1 2.5-2.5h.5a2.5 2.5 0 0 1 2.5 2.5ZM12 18.5a2.5 2.5 0 0 1-2.5-2.5v-.5A2.5 2.5 0 0 1 12 13a2.5 2.5 0 0 1 2.5 2.5v.5a2.5 2.5 0 0 1-2.5 2.5ZM5.5 12a2.5 2.5 0 0 1 2.5-2.5h.5A2.5 2.5 0 0 1 11 12a2.5 2.5 0 0 1-2.5 2.5H8A2.5 2.5 0 0 1 5.5 12Z" fill="currentColor" fill-opacity="0.3"/>',
        'smile' => '<circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.18"/><circle cx="12" cy="12" r="9"/><circle cx="9" cy="10" r="1.2" fill="currentColor"/><circle cx="15" cy="10" r="1.2" fill="currentColor"/><path d="M8.5 14.5c.8 1.5 2.1 2.5 3.5 2.5s2.7-1 3.5-2.5"/>',
    ];
@endphp
@if(isset($name) && in_array($name, ['logo', 'tagamon', 'tas']))
    <img src="{{ asset('images/tagamon-logo.png') }}" alt="Logo Tagamon Artha" class="{{ $class }} object-contain shrink-0" />
@else
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="{{ $class }} shrink-0">
        {!! $icons[$name] ?? $icons['grid'] !!}
    </svg>
@endif