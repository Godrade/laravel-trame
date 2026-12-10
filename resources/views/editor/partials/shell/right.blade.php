            <aside class="flex w-80 shrink-0 flex-col border-s border-zinc-200 bg-white">
                <template x-if="!selected">
                    <div class="p-6 text-center">
                        <p class="text-sm font-medium" x-text="t.nothing_selected"></p>
                        <p class="mt-1 text-xs leading-relaxed text-zinc-500" x-text="t.nothing_selected_help"></p>
                    </div>
                </template>
                <template x-if="!selected">
                    <div class="min-h-0 flex-1 overflow-y-auto border-t border-zinc-100 p-3">
                        @include('trame::editor.partials.features.panel-checks')
                    </div>
                </template>

                <template x-if="selected">
                    <div class="flex min-h-0 flex-1 flex-col">
                        {{-- Header + actions --}}
                        <div class="flex items-center gap-1 border-b border-zinc-200 px-3 py-2">
                            <span class="size-2.5 rounded-sm"
                                  :class="{ section: 'bg-indigo-500', row: 'bg-sky-500', column: 'bg-emerald-500', block: 'bg-orange-500', global: 'bg-amber-500' }[selected.kind]"></span>
                            <span class="me-auto truncate text-sm font-semibold" x-text="kindLabel(selected)"></span>
                            <button type="button" class="tr-icon-btn" x-show="selected.parentId" @click="selectParent()" :title="t.select_parent">↖</button>
                            <span x-show="isLocked(selectedId)" class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800" :title="t.locked_notice" x-text="t.locked_badge"></span>
                            <button type="button" class="tr-icon-btn" x-show="!isLocked(selectedId)" :disabled="selected.position === 0" @click="move(selectedId, -1)" :title="t.move_up">↑</button>
                            <button type="button" class="tr-icon-btn" x-show="!isLocked(selectedId)" :disabled="selected.position === selected.list.length - 1" @click="move(selectedId, 1)" :title="t.move_down">↓</button>
                            <button type="button" class="tr-icon-btn" x-show="!isLocked(selectedId)" @click="duplicate(selectedId)" :title="t.duplicate">⧉</button>
                            <button type="button" class="tr-icon-btn" x-show="canTemplate(selected) && !readOnly && !simple" @click="openTemplateDialog(selectedId)" :title="t.save_as_template">◆</button>
                            <button type="button" class="tr-icon-btn hover:text-rose-600" x-show="!isLocked(selectedId)" @click="remove(selectedId)" :title="t.delete">✕</button>
                        </div>

                        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-3">
                            <template x-for="(message, i) in nodeErrors" :key="i + message">
                                <p class="rounded-md bg-rose-50 px-2.5 py-1.5 text-xs text-rose-700" x-text="message"></p>
                            </template>

                            {{-- Global reference --}}
                            <template x-if="selected.kind === 'global'">
                                <div class="space-y-3">
                                    <p class="text-sm font-medium" x-text="templateName(selected.node.ref)"></p>
                                    <p class="text-xs leading-relaxed text-zinc-500" x-text="t.global_help"></p>
                                    <button type="button" class="tr-btn-primary w-full" x-show="!templateMode && !simple" @click="editTemplate(templates.find(t => t.id === selected.node.ref))" x-text="t.edit_template"></button>
                                    <button type="button" class="tr-btn-outline w-full" x-show="!simple" @click="detach(selectedId)" x-text="t.detach"></button>
                                </div>
                            </template>

                            {{-- Section: add row --}}
                            {{-- Section: structure lock, set in advanced mode, applied in simple mode --}}
                            <template x-if="selected.kind === 'section' && !simple">
                                <div class="flex items-start justify-between gap-3 rounded-md bg-zinc-50 p-2.5">
                                    <div>
                                        <p class="text-sm font-medium" x-text="t.lock_structure"></p>
                                        <p class="mt-0.5 text-xs leading-relaxed text-zinc-500" x-text="t.lock_structure_help"></p>
                                    </div>
                                    <button type="button" role="switch" :aria-checked="selected.node.settings?.locked === true" @click="toggleLocked(selectedId)"
                                            class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition"
                                            :class="selected.node.settings?.locked === true ? 'bg-indigo-600' : 'bg-zinc-300'">
                                        <span class="inline-block size-4 rounded-full bg-white shadow transition" :class="selected.node.settings?.locked === true ? 'translate-x-4.5' : 'translate-x-0.5'"></span>
                                    </button>
                                </div>
                            </template>

                            <template x-if="selected.kind === 'section' && !isLocked(selectedId)">
                                <div class="space-y-2">
                                    <h3 class="tr-heading" x-text="t.add_row"></h3>
                                    <div class="grid grid-cols-3 gap-2">
                                        <template x-for="preset in presets" :key="preset.key">
                                            <button type="button" @click="addRow(preset)" class="flex h-8 gap-0.5 rounded-md border border-zinc-200 p-1.5 hover:border-indigo-400 hover:bg-indigo-50">
                                                <template x-for="(span, i) in preset.spans" :key="i">
                                                    <span class="rounded-sm bg-zinc-300" :style="`flex-grow: ${span}`"></span>
                                                </template>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            {{-- Row: layout presets --}}
                            <template x-if="selected.kind === 'row' && !isLocked(selectedId)">
                                <div class="space-y-2">
                                    <h3 class="tr-heading" x-text="t.layout"></h3>
                                    <div class="grid grid-cols-3 gap-2">
                                        <template x-for="preset in presets" :key="preset.key">
                                            <button type="button" @click="applyPreset(selectedId, preset)" class="flex h-8 gap-0.5 rounded-md border border-zinc-200 p-1.5 hover:border-indigo-400 hover:bg-indigo-50">
                                                <template x-for="(span, i) in preset.spans" :key="i">
                                                    <span class="rounded-sm bg-zinc-300" :style="`flex-grow: ${span}`"></span>
                                                </template>
                                            </button>
                                        </template>
                                    </div>
                                    <button type="button" class="tr-btn-outline w-full" @click="addColumn(selectedId)" x-text="t.add_column"></button>
                                </div>
                            </template>

                            {{-- Column: span for the current breakpoint --}}
                            <template x-if="selected.kind === 'column' && !simple">
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <h3 class="tr-heading" x-text="t.column_width + ' · ' + t.breakpoints[breakpoint]"></h3>
                                        <button type="button" class="text-xs text-indigo-600 hover:underline"
                                                x-show="breakpoint !== 'base' && !spanIsInherited()" @click="setSpan(null)" x-text="t.reset"></button>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <input type="range" min="1" max="12" step="1" class="flex-1 accent-indigo-600"
                                               :value="spanValue()" @input="setSpan($event.target.value)">
                                        <span class="w-12 text-end text-sm tabular-nums" x-text="spanValue() + '/12'"></span>
                                    </div>
                                    <p x-show="spanIsInherited()" class="text-xs text-zinc-400" x-text="t.inherited"></p>
                                </div>
                            </template>

                            {{-- Fields --}}
                            <template x-for="field in panelFields" :key="selectedId + ':' + scopeOf(field) + ':' + field.name">
                                <div class="space-y-1.5" :class="field.group && 'border-t border-zinc-100 pt-4'">
                                    <h3 x-show="field.group" class="tr-heading" x-text="field.group"></h3>
                                    <div class="flex items-center justify-between gap-2">
                                        <label class="tr-label" x-text="field.label + (field.required ? ' *' : '')"></label>
                                        <span x-show="field.translatable" class="rounded bg-zinc-100 px-1.5 py-0.5 text-[10px] font-semibold text-zinc-500 uppercase" x-text="locale"></span>
                                        <span x-show="field.responsive && !simple" class="ms-auto flex items-center gap-2">
                                            <button type="button" class="text-xs text-indigo-600 hover:underline"
                                                    x-show="breakpoint !== 'base' && !isInherited(field)" @click="setValue(field, null)" x-text="t.reset"></button>
                                            <span class="rounded bg-zinc-100 px-1.5 py-0.5 text-[10px] font-semibold text-zinc-500" x-text="t.breakpoints[breakpoint]"></span>
                                        </span>
                                    </div>
                                    <p x-show="isInherited(field)" class="text-xs text-zinc-400" x-text="t.inherited"></p>
                                    <p x-show="field.help" class="text-xs leading-relaxed text-zinc-500" x-text="field.help"></p>

                                    {{-- Simple mode does not overwrite a value set per screen in the advanced mode. --}}
                                    <p x-show="isLockedResponsive(field)" class="rounded-md bg-zinc-50 px-2.5 py-1.5 text-xs text-zinc-500" x-text="t.per_screen_locked"></p>
                                    <template x-if="!isLockedResponsive(field)">
                                        <div>
                                            @include('trame::editor.partials.field-control', ['f' => 'field', 'c' => '', 'nested' => false])
                                        </div>
                                    </template>

                                    <template x-for="(message, i) in fieldErrors(field)" :key="i + message">
                                        <p class="text-xs text-rose-600" x-text="message"></p>
                                    </template>
                                </div>
                            </template>

                            {{-- Visibility per breakpoint --}}
                            <template x-if="canHide">
                                <div class="space-y-1.5 border-t border-zinc-100 pt-4">
                                    <h3 class="tr-heading" x-text="t.visibility"></h3>
                                    <p class="text-xs text-zinc-500" x-text="t.hide_on"></p>
                                    <div class="tr-seg">
                                        <template x-for="bp in breakpoints" :key="bp">
                                            <button type="button" :aria-pressed="isHidden(bp)" @click="toggleHidden(bp)" x-text="t.breakpoints[bp]"></button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </aside>
