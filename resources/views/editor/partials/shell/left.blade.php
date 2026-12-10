            <aside class="flex w-72 shrink-0 flex-col border-e border-zinc-200 bg-white">
                <nav class="flex border-b border-zinc-200 px-2">
                    <template x-for="tab in ['add', 'structure', 'templates']" :key="tab">
                        <button type="button" @click="panel = tab"
                                class="-mb-px border-b-2 px-3 py-2.5 text-sm font-medium transition"
                                :class="panel === tab ? 'border-indigo-600 text-zinc-900' : 'border-transparent text-zinc-500 hover:text-zinc-800'"
                                x-text="t['tab_' + tab]"></button>
                    </template>
                </nav>

                <div class="min-h-0 flex-1 overflow-y-auto p-3">

                    {{-- Add --}}
                    <div x-show="panel === 'add'" class="space-y-5">
                        <section x-show="!doc?.sections?.length && !readOnly" x-cloak class="space-y-3 rounded-lg border border-dashed border-indigo-300 bg-indigo-50/40 p-3">
                            <div>
                                <h3 class="text-sm font-semibold text-zinc-900" x-text="t.lib_start_title"></h3>
                                <p class="mt-0.5 text-xs leading-relaxed text-zinc-500" x-text="t.lib_start_help"></p>
                            </div>
                            <div class="space-y-2">
                                <template x-for="pattern in patternList" :key="pattern.key">
                                    <button type="button" @click="insertPattern(pattern)"
                                            class="block w-full rounded-md border border-zinc-200 bg-white px-3 py-3 text-start shadow-sm transition hover:border-indigo-400 hover:bg-indigo-50">
                                        <span class="block text-sm font-semibold text-zinc-800" x-text="pattern.label"></span>
                                        <span class="mt-0.5 block text-xs text-zinc-500" x-text="pattern.description"></span>
                                    </button>
                                </template>
                            </div>
                            <button type="button" class="tr-btn-ghost w-full justify-center text-xs" @click="addSection(presets[0])" x-text="t.lib_start_empty"></button>
                        </section>
                        <div x-show="doc?.sections?.length">
                            @include('trame::editor.partials.features.palette-top')
                        </div>
                        <section class="space-y-2">
                            <h3 class="tr-heading" x-text="t.sections"></h3>
                            <div class="grid grid-cols-3 gap-2">
                                <template x-for="preset in presets" :key="preset.key">
                                    <button type="button" @click="addSection(preset, selectedId)" :title="preset.spans.join(' / ')"
                                            draggable="true" @dragstart="dragStart($event, { kind: 'section', spans: preset.spans })" @dragend="dragEnd()"
                                            class="flex h-10 cursor-grab gap-0.5 rounded-md border border-zinc-200 p-1.5 transition hover:border-indigo-400 hover:bg-indigo-50">
                                        <template x-for="(span, i) in preset.spans" :key="i">
                                            <span class="rounded-sm bg-zinc-300" :style="`flex-grow: ${span}`"></span>
                                        </template>
                                    </button>
                                </template>
                            </div>
                        </section>

                        <template x-for="category in [...new Set(paletteBlocks.map(b => b.category))]" :key="category">
                            <section class="space-y-2">
                                <h3 class="tr-heading" x-text="t.categories?.[category] ?? category"></h3>
                                <div class="grid grid-cols-2 gap-2">
                                    <template x-for="block in paletteBlocks.filter(b => b.category === category)" :key="block.type">
                                        <button type="button" @click="addBlock(block.type)"
                                                draggable="true" @dragstart="dragStart($event, { kind: 'block', type: block.type })" @dragend="dragEnd()"
                                                class="flex cursor-grab items-center gap-2 rounded-md border border-zinc-200 px-2 py-2 text-start text-sm transition hover:border-indigo-400 hover:bg-indigo-50">
                                            <span class="flex size-6 shrink-0 items-center justify-center rounded bg-zinc-100 text-zinc-600">
                                                <svg class="size-4" aria-hidden="true"><use :href="iconHref(block.icon)"/></svg>
                                            </span>
                                            <span class="truncate" x-text="block.label"></span>
                                        </button>
                                    </template>
                                </div>
                            </section>
                        </template>

                        <p class="text-xs leading-relaxed text-zinc-500" x-text="t.add_block_help"></p>
                        <p class="text-xs leading-relaxed text-zinc-500" x-text="t.inline_help"></p>
                    </div>

                    {{-- Structure --}}
                    <div x-show="panel === 'structure'" class="space-y-px">
                        <template x-for="item in tree" :key="item.id">
                            <button type="button" @click="select(item.id, true)"
                                    class="flex w-full items-center gap-1.5 rounded px-1.5 py-1 text-start text-sm transition"
                                    :class="selectedId === item.id ? 'bg-indigo-50 text-indigo-900' : 'text-zinc-700 hover:bg-zinc-100'"
                                    :style="`padding-inline-start: ${0.375 + item.depth * 0.875}rem`">
                                <svg class="size-4 shrink-0" aria-hidden="true"
                                     :class="{ section: 'text-indigo-500', row: 'text-sky-500', column: 'text-emerald-500', block: 'text-orange-500', global: 'text-amber-500' }[item.kind]"><use :href="iconHref(item.kind)"/></svg>
                                <span class="truncate" x-text="item.label"></span>
                                @include('trame::editor.partials.features.tree-badges')
                                <span x-show="item.error" class="ms-auto size-2 shrink-0 rounded-full bg-rose-500"></span>
                            </button>
                        </template>
                        <p x-show="!tree.length" class="text-sm text-zinc-500" x-text="t.empty_text"></p>
                    </div>

                    {{-- Templates --}}
                    <div x-show="panel === 'templates'" class="space-y-4">
                        <p x-show="!templates.length" class="text-sm leading-relaxed text-zinc-500" x-text="t.no_templates"></p>
                        <template x-for="kind in ['section', 'row', 'block']" :key="kind">
                            <section class="space-y-1.5" x-show="templatesOf(kind).length">
                                <h3 class="tr-heading" x-text="t[kind]"></h3>
                                <template x-for="template in templatesOf(kind)" :key="template.id">
                                    <div class="group flex cursor-grab items-center gap-2 rounded-md border border-zinc-200 px-2 py-1.5"
                                         draggable="true" @dragstart="dragStart($event, { kind: 'template', id: template.id })" @dragend="dragEnd()">
                                        <span x-show="template.is_global" class="text-amber-500" :title="t.global">◆</span>
                                        <span class="min-w-0 flex-1 truncate text-sm" x-text="template.name"></span>
                                        <button type="button" class="tr-btn-ghost px-1.5 py-0.5 text-xs" @click="insertTemplate(template)" x-text="t.insert" x-show="!templateMode"></button>
                                        <button type="button" class="tr-btn-ghost px-1.5 py-0.5 text-xs" @click="editTemplate(template)" x-text="t.edit" x-show="!templateMode && !simple"></button>
                                        <button type="button" class="tr-icon-btn size-6 opacity-0 group-hover:opacity-100" @click="deleteTemplate(template)" :title="t.delete" x-show="!readOnly && !simple">✕</button>
                                    </div>
                                </template>
                            </section>
                        </template>
                    </div>
                </div>
            </aside>
