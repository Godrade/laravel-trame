        <header class="flex h-12 shrink-0 items-center gap-2 border-b border-zinc-200 bg-white px-2">
            <a :href="cfg.returnUrl" class="tr-btn-ghost" :title="t.back">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.8 4.2a.75.75 0 0 1 0 1.06L8.06 10l4.74 4.74a.75.75 0 1 1-1.06 1.06l-5.27-5.27a.75.75 0 0 1 0-1.06l5.27-5.27a.75.75 0 0 1 1.06 0Z"/></svg>
                <span x-text="t.back"></span>
            </a>
            <div class="min-w-0">
                <div class="truncate text-sm font-semibold" x-text="cfg.title"></div>
            </div>

            <div class="mx-auto flex items-center gap-3">
                {{-- Locales --}}
                <div class="tr-seg" x-show="defs.locales.length > 1">
                    <template x-for="code in defs.locales" :key="code">
                        <button type="button" class="inline-flex items-center gap-1 whitespace-nowrap uppercase" :aria-pressed="locale === code" @click="locale = code"
                                :title="missingCount(code) ? t.check_untranslated_count.replace(':count', missingCount(code)).replace(':locale', code.toUpperCase()) : null">
                            <span x-text="code"></span>
                            <span x-show="missingCount(code)" class="ms-0.5 rounded-full bg-amber-100 px-1 text-[10px] font-semibold text-amber-800" x-text="missingCount(code)"></span>
                        </button>
                    </template>
                </div>

                {{-- Breakpoints --}}
                <div class="tr-seg">
                    <template x-for="bp in breakpoints" :key="bp">
                        <button type="button" :aria-pressed="breakpoint === bp" @click="breakpoint = bp" :title="t.breakpoints[bp]">
                            <svg x-show="bp === 'base'" class="mx-auto size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18.5h2"/></svg>
                            <svg x-show="bp === 'md'" class="mx-auto size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="2.5" width="16" height="19" rx="2"/><path d="M11 18.5h2"/></svg>
                            <svg x-show="bp === 'lg'" class="mx-auto size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2.5" y="4" width="19" height="12.5" rx="1.5"/><path d="M8 20h8M12 16.5V20"/></svg>
                        </button>
                    </template>
                </div>

                {{-- Simple / advanced mode (only with the "trame.advanced" gate) --}}
                <div class="tr-seg" x-show="canAdvanced" :title="t.mode_help">
                    <button type="button" :aria-pressed="mode === 'simple'" @click="setMode('simple')" x-text="t.mode_simple"></button>
                    <button type="button" :aria-pressed="mode === 'advanced'" @click="setMode('advanced')" x-text="t.mode_advanced"></button>
                </div>

                <div class="flex items-center">
                    <button type="button" class="tr-icon-btn" :disabled="!history.length" @click="undo()" :title="t.undo + ' (⌘Z)'">
                        <svg class="size-4" aria-hidden="true"><use href="#tr-i-undo"/></svg>
                    </button>
                    <button type="button" class="tr-icon-btn" :disabled="!future.length" @click="redo()" :title="t.redo + ' (⇧⌘Z)'">
                        <svg class="size-4" aria-hidden="true"><use href="#tr-i-redo"/></svg>
                    </button>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <template x-if="saveState?.action">
                    <button type="button" class="tr-status" data-tone="error" @click="panel = 'structure'" :title="saveState.text">
                        <svg class="size-4 shrink-0" aria-hidden="true"><use href="#tr-i-alert"/></svg>
                        <span class="whitespace-nowrap" x-text="saveState.text"></span>
                    </button>
                </template>
                <template x-if="saveState && !saveState.action">
                    <span class="tr-status" :data-tone="saveState.tone" :title="autosaveLabel || saveState.text" role="status">
                        <svg x-show="saveState.icon" class="size-4 shrink-0" aria-hidden="true"><use :href="iconHref(saveState.icon || 'check')"/></svg>
                        <span x-show="saveState.spin" class="tr-spinner" aria-hidden="true"></span>
                        <span class="hidden whitespace-nowrap lg:inline" x-text="saveState.text"></span>
                    </span>
                </template>
                @include('trame::editor.partials.features.toolbar-status')
                <span x-show="readOnly" x-cloak class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-medium text-sky-800" :title="t.read_only_banner" x-text="t.read_only_badge"></span>
                <template x-if="!templateMode && !readOnly">
                    <div class="flex items-center gap-2">
                        @include('trame::editor.partials.features.toolbar-actions')
                        <button type="button" class="tr-btn-ghost text-xs" x-show="publishedAt" @click="unpublish()" x-text="t.unpublish"></button>
                        <button type="button" class="tr-btn-outline" :disabled="saving || !dirty" @click="save()" x-text="saving ? t.saving : t.save"></button>
                        <button type="button" class="tr-btn-primary" :disabled="publishing || saving || (!dirty && publishedAt && !hasUnpublished)" @click="publish()" x-text="t.publish"></button>
                    </div>
                </template>
                <template x-if="templateMode">
                    <div class="flex items-center gap-2">
                        <button type="button" class="tr-btn-outline" @click="leaveTemplate()" x-text="t.back_to_page"></button>
                        <button type="button" class="tr-btn-primary" x-show="!readOnly" :disabled="saving || !dirty" @click="saveTemplateContent()" x-text="saving ? t.saving : t.save_template"></button>
                    </div>
                </template>
            </div>
        </header>
