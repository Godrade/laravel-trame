        <div x-show="templateDialog.open" x-cloak class="fixed inset-0 z-40 flex items-center justify-center bg-zinc-900/40 p-6" @click.self="templateDialog.open = false">
            <form class="w-full max-w-sm space-y-4 rounded-xl bg-white p-5 shadow-2xl" @submit.prevent="saveTemplate()">
                <h2 class="text-sm font-semibold" x-text="t.save_as_template"></h2>
                <div class="space-y-1.5">
                    <label class="tr-label" x-text="t.template_name"></label>
                    <input type="text" class="tr-input" x-model="templateDialog.name" maxlength="120" required>
                </div>
                <label class="flex items-start gap-2">
                    <input type="checkbox" class="mt-0.5 accent-indigo-600" x-model="templateDialog.global">
                    <span>
                        <span class="block text-sm font-medium" x-text="t.template_global"></span>
                        <span class="block text-xs text-zinc-500" x-text="t.template_global_help"></span>
                    </span>
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" class="tr-btn-ghost" @click="templateDialog.open = false" x-text="t.cancel"></button>
                    <button type="submit" class="tr-btn-primary" x-text="t.confirm"></button>
                </div>
            </form>
        </div>
