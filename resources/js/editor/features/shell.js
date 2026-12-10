/**
 * Feature "shell": theme, collapsible and resizable side panels, keyboard shortcuts help,
 * copy and paste of nodes, small-screen notice. See features/index.js.
 */
const STORAGE = 'trame.editor.shell';
const CLIPBOARD = 'trame.editor.clipboard';
const PANEL_LIMITS = { left: [220, 420], right: [280, 520] };

function stored() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE) ?? '{}') ?? {};
    } catch {
        return {};
    }
}

export default function shell({ D }) {
    const saved = stored();

    return {
        theme: ['light', 'dark'].includes(saved.theme) ? saved.theme : 'system',
        leftCollapsed: saved.leftCollapsed === true,
        rightCollapsed: saved.rightCollapsed === true,
        leftWidth: Number(saved.leftWidth) || 288,
        rightWidth: Number(saved.rightWidth) || 320,
        shortcutsOpen: false,
        smallScreenDismissed: false,

        get darkTheme() {
            return this.theme === 'dark' || (this.theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        },

        get shortcutList() {
            const mod = /Mac|iPhone|iPad/.test(navigator.platform) ? '⌘' : 'Ctrl';

            return [
                [`${mod} S`, this.t.shortcut_save],
                [`${mod} Z`, this.t.shortcut_undo],
                [`${mod} ⇧ Z`, this.t.shortcut_redo],
                [`${mod} D`, this.t.shortcut_duplicate],
                [`${mod} C`, this.t.shortcut_copy],
                [`${mod} V`, this.t.shortcut_paste],
                ['⌫', this.t.shortcut_delete],
                [this.t.shortcut_key_escape, this.t.shortcut_parent],
                [this.t.shortcut_key_double_click, this.t.shortcut_inline],
                ['?', this.t.shortcut_help],
            ];
        },

        persistShell() {
            try {
                localStorage.setItem(STORAGE, JSON.stringify({
                    theme: this.theme,
                    leftCollapsed: this.leftCollapsed,
                    rightCollapsed: this.rightCollapsed,
                    leftWidth: this.leftWidth,
                    rightWidth: this.rightWidth,
                }));
            } catch {
                // Storage unavailable (private window): the layout lasts for this page only.
            }
        },

        applyTheme() {
            document.documentElement.dataset.theme = this.darkTheme ? 'dark' : 'light';
        },

        toggleTheme() {
            this.theme = this.darkTheme ? 'light' : 'dark';
            this.applyTheme();
            this.persistShell();
        },

        togglePanel(side) {
            this[`${side}Collapsed`] = !this[`${side}Collapsed`];
            this.persistShell();
        },

        /** Drag a panel edge; the canvas refits through its ResizeObserver. */
        resizePanel(side, event) {
            const startX = event.clientX;
            const startWidth = this[`${side}Width`];
            const [min, max] = PANEL_LIMITS[side];
            const direction = (side === 'left' ? 1 : -1) * (document.dir === 'rtl' ? -1 : 1);
            // The iframe would swallow pointer events as soon as the pointer enters it.
            document.body.classList.add('tr-resizing');

            const move = (e) => {
                this[`${side}Width`] = Math.max(min, Math.min(max, startWidth + (e.clientX - startX) * direction));
            };
            const stop = () => {
                document.body.classList.remove('tr-resizing');
                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', stop);
                this.persistShell();
            };

            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', stop);
        },

        resizePanelBy(side, delta) {
            const [min, max] = PANEL_LIMITS[side];

            this[`${side}Width`] = Math.max(min, Math.min(max, this[`${side}Width`] + delta));
            this.persistShell();
        },

        /** Copies the selected node; localStorage so it can be pasted into another page. */
        copyNode() {
            const entry = this.selected;

            if (!entry || entry.level === 'column') {
                return false;
            }

            try {
                localStorage.setItem(CLIPBOARD, JSON.stringify({ kind: entry.level, content: entry.node }));
            } catch {
                return false;
            }

            this.notify(this.t.copied.replace(':name', this.kindLabel(entry)), 'success');

            return true;
        },

        pasteNode() {
            let clip = null;

            try {
                clip = JSON.parse(localStorage.getItem(CLIPBOARD) ?? 'null');
            } catch {
                clip = null;
            }

            if (!D.isObject(clip) || !['section', 'row', 'block'].includes(clip.kind) || !D.isObject(clip.content)) {
                return false;
            }

            // A block type copied from another site may not exist here.
            if (clip.kind === 'block' && clip.content.type !== 'global' && !this.blockDefs[clip.content.type]) {
                this.notify(this.t.paste_unknown, 'error');

                return true;
            }

            this.insertTemplate({ kind: clip.kind, content: clip.content, is_global: false });

            return true;
        },

        init() {
            this.applyTheme();
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => this.applyTheme());
        },
    };
}
