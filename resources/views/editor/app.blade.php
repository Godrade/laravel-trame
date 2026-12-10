<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $config['title'] }} · Trame</title>
    <link rel="stylesheet" href="{{ $assets['css'] }}">
    <script>window.TrameEditor = @json($config);</script>
    <script type="module" src="{{ $assets['js'] }}"></script>
</head>
<body class="h-full overflow-hidden bg-zinc-100 font-sans text-zinc-900 antialiased">
@include('trame::editor.partials.icons')
<div x-data="trameEditor" class="flex h-full flex-col" @keydown.window="onKey($event)">

    {{-- Loading / failure --}}
    <div x-show="!ready" class="flex h-full items-center justify-center text-sm text-zinc-500">
        <span x-show="!loadError" x-text="t.loading"></span>
        <span x-show="loadError" x-cloak class="text-rose-600" x-text="t.load_failed + ' : ' + loadError"></span>
    </div>

    <template x-if="ready">
    <div class="flex h-full flex-col">

        {{-- ============================================================ Top bar --}}
        @include('trame::editor.partials.shell.topbar')

        {{-- Read-only banner: trame.view without trame.edit --}}
        <div x-show="readOnly" x-cloak class="flex items-center gap-2 border-b border-sky-200 bg-sky-50 px-4 py-1.5 text-sm text-sky-900">
            <span x-text="t.read_only_banner"></span>
        </div>

        {{-- Template edit mode banner --}}
        <div x-show="templateMode" x-cloak class="flex items-center gap-2 border-b border-amber-200 bg-amber-50 px-4 py-1.5 text-sm text-amber-900">
            <span class="text-amber-500">◆</span>
            <span x-text="t.editing_template.replace(':name', templateMode?.name ?? '')"></span>
            <span x-show="templateMode?.is_global" class="text-xs text-amber-700" x-text="'· ' + t.template_global_help"></span>
        </div>

        {{-- Panel widths and visibility are driven from here (features/shell.js), not by the panels themselves. --}}
        <div class="tr-shell flex min-h-0 flex-1" :class="{ 'tr-left-collapsed': leftCollapsed, 'tr-right-collapsed': rightCollapsed }"
             :style="`--tr-left: ${leftWidth}px; --tr-right: ${rightWidth}px`">

            {{-- ======================================================= Left panel --}}
        @include('trame::editor.partials.shell.left')
            <div class="tr-resizer" x-show="!leftCollapsed" role="separator" aria-orientation="vertical" tabindex="0" :aria-label="t.panel_resize"
                 @pointerdown.prevent="resizePanel('left', $event)" @keydown.left.prevent="resizePanelBy('left', -16)" @keydown.right.prevent="resizePanelBy('left', 16)"></div>

            {{-- ========================================================== Canvas --}}
        @include('trame::editor.partials.shell.canvas')

            {{-- ===================================================== Right panel --}}
            <div class="tr-resizer" x-show="!rightCollapsed" role="separator" aria-orientation="vertical" tabindex="0" :aria-label="t.panel_resize"
                 @pointerdown.prevent="resizePanel('right', $event)" @keydown.left.prevent="resizePanelBy('right', 16)" @keydown.right.prevent="resizePanelBy('right', -16)"></div>
        @include('trame::editor.partials.shell.right')
        </div>

        {{-- ====================================================== Media modal --}}
        @include('trame::editor.partials.shell.media-modal')

        {{-- =================================================== Template modal --}}
        @include('trame::editor.partials.shell.template-modal')

        @include('trame::editor.partials.features.modals')
        @include('trame::editor.partials.features.canvas-modals')
        @include('trame::editor.partials.features.panel-modals')
        @include('trame::editor.partials.features.library-modals')
        @include('trame::editor.partials.features.shell-modals')

        {{-- ============================================================ Toast --}}
        <div x-show="toast" x-cloak x-transition.opacity class="fixed bottom-4 left-1/2 z-50 -translate-x-1/2" role="status" aria-live="polite">
            <div class="rounded-lg px-4 py-2 text-sm shadow-lg"
                 :class="{ success: 'bg-emerald-600 text-white', error: 'bg-rose-600 text-white', info: 'bg-zinc-900 text-white' }[toast?.tone ?? 'info']"
                 x-text="toast?.message"></div>
        </div>
    </div>
    </template>
</div>
</body>
</html>
