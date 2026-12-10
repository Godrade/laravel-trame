            <main x-ref="stage" class="relative min-w-0 flex-1 overflow-hidden bg-zinc-200/70">
                <div class="absolute inset-6 flex justify-center">
                    <div class="overflow-hidden rounded-md bg-white shadow-lg ring-1 ring-zinc-900/5"
                         :style="`width: ${frameWidth * scale}px; height: ${frameHeight * scale}px`">
                        <iframe x-ref="frame" :src="frameSrc" :title="t.preview_title"
                                class="origin-top-left border-0 bg-white"
                                :style="`width: ${frameWidth}px; height: ${frameHeight}px; transform: scale(${scale})`"></iframe>
                    </div>
                </div>

                <div x-show="frameReady && !doc.sections.length" x-cloak class="absolute inset-0 flex items-center justify-center p-6">
                    <div class="w-full max-w-md space-y-4 rounded-xl bg-white p-6 text-center shadow-lg ring-1 ring-zinc-900/5">
                        <div>
                            <h2 class="text-base font-semibold" x-text="t.empty_title"></h2>
                            <p class="mt-1 text-sm text-zinc-500" x-text="t.empty_text"></p>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="preset in presets" :key="preset.key">
                                <button type="button" @click="addSection(preset)"
                                        class="flex h-12 gap-1 rounded-md border border-zinc-200 p-2 transition hover:border-indigo-400 hover:bg-indigo-50">
                                    <template x-for="(span, i) in preset.spans" :key="i">
                                        <span class="rounded-sm bg-zinc-300" :style="`flex-grow: ${span}`"></span>
                                    </template>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </main>
