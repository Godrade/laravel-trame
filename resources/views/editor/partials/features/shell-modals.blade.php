{{-- Keyboard shortcuts --}}
<div x-show="shortcutsOpen" x-cloak class="fixed inset-0 z-40 flex items-center justify-center bg-zinc-900/40 p-6"
     @click.self="shortcutsOpen = false" @keydown.escape.window="shortcutsOpen = false">
    <div class="w-full max-w-md overflow-hidden rounded-xl bg-white shadow-2xl" role="dialog" aria-modal="true" :aria-label="t.shortcuts"
         x-init="$watch('shortcutsOpen', (open) => open && $nextTick(() => $refs.shortcutsClose.focus()))">
        <div class="flex items-center border-b border-zinc-200 px-4 py-3">
            <h2 class="me-auto text-sm font-semibold" x-text="t.shortcuts"></h2>
            <button type="button" x-ref="shortcutsClose" class="tr-icon-btn" @click="shortcutsOpen = false" :aria-label="t.close">
                <svg class="size-4" aria-hidden="true"><use href="#tr-i-close"/></svg>
            </button>
        </div>
        <dl class="divide-y divide-zinc-100 px-4 py-1 text-sm">
            <template x-for="row in shortcutList" :key="row[0]">
                <div class="flex items-center justify-between gap-4 py-2">
                    <dt class="text-zinc-700" x-text="row[1]"></dt>
                    <dd class="shrink-0"><kbd class="tr-kbd" x-text="row[0]"></kbd></dd>
                </div>
            </template>
        </dl>
    </div>
</div>

{{-- Small screens: the three-pane editor needs room --}}
<div x-show="!smallScreenDismissed" class="fixed inset-0 z-50 flex items-center justify-center bg-white p-8 text-center lg:hidden">
    <div class="max-w-sm space-y-3">
        <p class="text-base font-semibold" x-text="t.small_screen_title"></p>
        <p class="text-sm leading-relaxed text-zinc-600" x-text="t.small_screen_text"></p>
        <div class="flex flex-wrap justify-center gap-2 pt-2">
            <a class="tr-btn-primary" :href="cfg.returnUrl" x-text="t.back"></a>
            <button type="button" class="tr-btn-ghost" @click="smallScreenDismissed = true" x-text="t.small_screen_continue"></button>
        </div>
    </div>
</div>
