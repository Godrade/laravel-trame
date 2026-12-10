        <div x-show="media.open" x-cloak class="fixed inset-0 z-40 flex items-center justify-center bg-zinc-900/40 p-6" @click.self="media.open = false">
            <div class="flex max-h-full w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
                <div class="flex items-center gap-3 border-b border-zinc-200 px-4 py-3">
                    <h2 class="me-auto text-sm font-semibold" x-text="t.media_library"></h2>
                    <label class="tr-btn-primary cursor-pointer" x-show="!readOnly">
                        <span x-text="media.uploading ? t.uploading : t.upload"></span>
                        <input type="file" accept="image/jpeg,image/png,image/gif,image/webp,image/avif" multiple class="hidden"
                               @change="upload([...$event.target.files]); $event.target.value = ''" :disabled="media.uploading">
                    </label>
                    <button type="button" class="tr-icon-btn" @click="media.open = false" :title="t.close">✕</button>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto p-4">
                    <p x-show="!media.loading && !media.items.length" class="py-10 text-center text-sm text-zinc-500" x-text="t.no_media"></p>
                    <div class="grid grid-cols-3 gap-3 sm:grid-cols-4">
                        <template x-for="item in media.items" :key="item.id">
                            <button type="button" @click="pickMedia(item)" class="group overflow-hidden rounded-md border border-zinc-200 text-start hover:border-indigo-500">
                                <img :src="item.url" :alt="item.name" class="aspect-square w-full bg-zinc-50 object-cover" loading="lazy">
                                <span class="block truncate px-2 py-1 text-xs text-zinc-600" x-text="item.name"></span>
                            </button>
                        </template>
                    </div>
                </div>
                <div class="flex items-center justify-between border-t border-zinc-200 px-4 py-2 text-xs text-zinc-500" x-show="media.total > media.items.length || media.page > 1">
                    <button type="button" class="tr-btn-ghost" :disabled="media.page <= 1" @click="loadMedia(media.page - 1)" x-text="t.previous"></button>
                    <span x-text="media.page"></span>
                    <button type="button" class="tr-btn-ghost" :disabled="media.page * 30 >= media.total" @click="loadMedia(media.page + 1)" x-text="t.next"></button>
                </div>
            </div>
        </div>
