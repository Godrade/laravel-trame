/** Feature "canvas": see features/index.js. Block chooser opened by the "+" drawn between blocks in the frame. */
export default function canvas() {
    return {
        blockChooser: { open: false, search: '', parentId: null, index: 0 },

        get chooserResults() {
            const term = this.blockChooser.search.trim().toLowerCase();

            return term
                ? this.paletteBlocks.filter((block) => `${block.label} ${block.type}`.toLowerCase().includes(term))
                : this.paletteBlocks;
        },

        closeChooser() {
            this.blockChooser.open = false;
        },

        pickChooserBlock(block) {
            if (!block) {
                return;
            }

            const { parentId, index } = this.blockChooser;
            this.closeChooser();
            this.dropNode({ kind: 'block', type: block.type }, parentId, index);
        },

        sendCanvasLabels() {
            this.postFrame({
                type: 'trame:canvas-labels',
                labels: {
                    insert: this.t.chooser_title,
                    edit_hint: this.t.canvas_edit_hint,
                    error: this.t.canvas_error,
                    bold: this.t.canvas_bold,
                    italic: this.t.canvas_italic,
                    link: this.t.canvas_link,
                    unlink: this.t.canvas_unlink,
                    link_url: this.t.canvas_link_url,
                    apply: this.t.canvas_apply,
                    drop_here: this.t.canvas_drop_here,
                },
            });
        },

        init() {
            // The canvas usually announces itself before the editor has loaded its data.
            if (this.frameReady) {
                this.sendCanvasLabels();
            }

            window.addEventListener('trame:frame-message', (event) => {
                const message = event.detail ?? {};

                if (message.type === 'trame:canvas-ready') {
                    this.sendCanvasLabels();
                }

                if (message.type === 'trame:insert') {
                    this.blockChooser = { open: true, search: '', parentId: message.parentId, index: message.index };
                    // The click happened inside the iframe, which still holds the keyboard focus,
                    // and the modal is not displayed yet when Alpine's next tick runs.
                    setTimeout(() => {
                        window.focus();
                        this.$refs.chooserSearch?.focus();
                    }, 50);
                }
            });
        },
    };
}
