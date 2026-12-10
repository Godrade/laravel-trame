{{-- Block chooser opened by the "+" between blocks in the canvas (feature "canvas"). --}}
<div x-show="blockChooser.open" x-cloak class="fixed inset-0 z-40 flex items-start justify-center bg-zinc-900/40 p-6 pt-24"
     @click.self="closeChooser()" @keydown.escape.window="closeChooser()">
    <div class="flex max-h-full w-full max-w-md flex-col overflow-hidden rounded-xl bg-white shadow-2xl" role="dialog" aria-modal="true">
        <div class="flex items-center gap-3 border-b border-zinc-200 px-4 py-3">
            <h2 class="me-auto text-sm font-semibold" x-text="t.chooser_title"></h2>
            <button type="button" class="tr-icon-btn" @click="closeChooser()" :title="t.close">✕</button>
        </div>
        <div class="border-b border-zinc-200 p-3">
            <input type="search" class="tr-input" x-model="blockChooser.search" :placeholder="t.chooser_search"
                   @keydown.enter.prevent="pickChooserBlock(chooserResults[0])"
                   x-ref="chooserSearch">
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto p-2">
            <template x-for="block in chooserResults" :key="block.type">
                <button type="button" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-start text-sm hover:bg-zinc-100" @click="pickChooserBlock(block)">
                    <svg class="size-4 shrink-0 text-zinc-500" aria-hidden="true"><use :href="iconHref(block.icon)"/></svg>
                    <span x-text="block.label"></span>
                </button>
            </template>
            <p x-show="!chooserResults.length" class="py-8 text-center text-sm text-zinc-500" x-text="t.chooser_empty"></p>
        </div>
    </div>
</div>
