        <div x-show="media.open" x-cloak class="fixed inset-0 z-40 flex items-center justify-center bg-zinc-900/40 p-6" @click.self="media.open = false"
             x-effect="media.open || (mediaQuery = '', mediaConfirmId = null, mediaDragging = false)">
            <div class="relative flex max-h-full w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl"
                 @dragover.prevent="!readOnly && (mediaDragging = true)" @dragleave.self="mediaDragging = false" @drop.prevent="dropMedia($event)">
                <div class="flex items-center gap-3 border-b border-zinc-200 px-4 py-3">
                    <h2 class="me-auto text-sm font-semibold" x-text="t.media_library"></h2>
                    <div class="relative">
                        <svg class="pointer-events-none absolute start-2 top-1/2 size-4 -translate-y-1/2 text-zinc-400" aria-hidden="true"><use href="#tr-i-search"/></svg>
                        <input type="search" class="tr-input ps-8" x-model="mediaQuery" @input.debounce.300ms="searchMedia()" :placeholder="t.lib_media_search" :aria-label="t.lib_media_search">
                    </div>
                    <label class="tr-btn-primary cursor-pointer" x-show="!readOnly">
                        <svg class="size-4" aria-hidden="true"><use href="#tr-i-upload"/></svg>
                        <span x-text="media.uploading ? t.uploading : t.upload"></span>
                        <input type="file" accept="image/jpeg,image/png,image/gif,image/webp,image/avif" multiple class="hidden"
                               @change="uploadMedia([...$event.target.files]); $event.target.value = ''" :disabled="media.uploading">
                    </label>
                    <button type="button" class="tr-icon-btn" @click="media.open = false" :title="t.close">
                        <svg class="size-4" aria-hidden="true"><use href="#tr-i-close"/></svg>
                    </button>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto p-4" :aria-busy="media.loading || media.uploading">
                    <p x-show="media.loading && !media.items.length" class="py-10 text-center text-sm text-zinc-500" x-text="t.lib_media_loading"></p>
                    <div x-show="!media.loading && !media.items.length" class="py-10 text-center text-sm text-zinc-500">
                        <p x-text="mediaQuery.trim() ? t.lib_media_no_results : t.no_media"></p>
                        <p x-show="!mediaQuery.trim() && !readOnly" class="mt-1 text-xs text-zinc-400" x-text="t.lib_media_drop_hint"></p>
                    </div>
                    <div class="grid grid-cols-3 gap-3 transition-opacity sm:grid-cols-4" :class="media.loading && 'opacity-60'">
                        <template x-for="item in media.items" :key="item.id">
                            <div class="group relative overflow-hidden rounded-md border border-zinc-200 hover:border-indigo-500">
                                <button type="button" @click="pickMedia(item)" class="block w-full text-start">
                                    <img :src="item.url" :alt="item.name" class="aspect-square w-full bg-zinc-50 object-cover" loading="lazy">
                                    <span class="block truncate px-2 py-1 text-xs text-zinc-600" x-text="item.name"></span>
                                </button>
                                <template x-if="!readOnly">
                                    <div>
                                        <button type="button" x-show="mediaConfirmId !== item.id" @click.stop="mediaConfirmId = item.id"
                                                class="tr-icon-btn absolute end-1 top-1 bg-white/90 opacity-0 shadow-sm group-hover:opacity-100 focus:opacity-100" :title="t.lib_media_delete">
                                            <svg class="size-4" aria-hidden="true"><use href="#tr-i-delete"/></svg>
                                        </button>
                                        <div x-show="mediaConfirmId === item.id" x-cloak class="absolute inset-0 flex flex-col justify-center gap-2 bg-white/95 p-2 text-center" @keydown.escape.stop="mediaConfirmId = null">
                                            <p class="text-[11px] leading-snug text-zinc-600" x-text="t.lib_media_delete_warning"></p>
                                            <button type="button" class="inline-flex items-center justify-center rounded-md bg-rose-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-rose-700 disabled:opacity-50" :disabled="mediaDeletingId === item.id" @click="deleteMedia(item)" x-text="t.lib_media_delete_confirm"></button>
                                            <button type="button" class="tr-btn-ghost justify-center text-xs" @click="mediaConfirmId = null" x-text="t.cancel"></button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="flex items-center justify-between border-t border-zinc-200 px-4 py-2 text-xs text-zinc-500" x-show="media.total > mediaPerPage || media.page > 1">
                    <button type="button" class="tr-btn-ghost" :disabled="media.page <= 1 || media.loading" @click="loadMediaPage(media.page - 1)" x-text="t.previous"></button>
                    <span x-text="t.lib_media_page_of.replace(':page', media.page).replace(':last', mediaLastPage)"></span>
                    <button type="button" class="tr-btn-ghost" :disabled="media.page >= mediaLastPage || media.loading" @click="loadMediaPage(media.page + 1)" x-text="t.next"></button>
                </div>

                <div x-show="mediaDragging" x-cloak class="tr-media-drop">
                    <svg class="size-8" aria-hidden="true"><use href="#tr-i-upload"/></svg>
                    <span class="text-sm font-medium" x-text="t.lib_media_drop"></span>
                </div>
            </div>
        </div>
