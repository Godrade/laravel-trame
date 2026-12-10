/** Feature "library": media library (search, delete, drop upload) and save status. See features/index.js. */
export default function library({ cfg, api }) {
    const state = (icon, text, tone) => ({ icon, text, tone });

    return {
        mediaQuery: '',
        mediaPerPage: 30,
        mediaDragging: false,
        mediaConfirmId: null,
        mediaDeletingId: null,
        mediaSeq: 0,

        /** One indicator for the top bar: { icon, text, tone, spin } or null. */
        get saveState() {
            const t = this.t;

            if (this.errorCount > 0) {
                return { ...state('alert', t.lib_errors_to_fix.replace(':count', this.errorCount), 'error'), action: true };
            }

            if (this.readOnly) {
                return this.dirty ? state('alert', t.read_only_changes, 'warn') : null;
            }

            if (this.saving) {
                return { ...state(null, t.saving, 'muted'), spin: true };
            }

            if (this.dirty) {
                return state('alert', t.unsaved, 'warn');
            }

            if (this.templateMode) {
                return state('check', t.saved, 'ok');
            }

            if (!this.publishedAt) {
                return state('alert', t.lib_unpublished_draft, 'muted');
            }

            return this.hasUnpublished ? state('alert', t.lib_unpublished_changes, 'muted') : state('check', t.saved, 'ok');
        },

        get mediaLastPage() {
            return Math.max(1, Math.ceil(this.media.total / this.mediaPerPage));
        },

        /** Out-of-order answers (fast typing, quick paging) are dropped. */
        async loadMediaPage(page = 1) {
            const seq = ++this.mediaSeq;
            const params = new URLSearchParams({ page });
            const query = this.mediaQuery.trim();

            if (query) {
                params.set('q', query);
            }

            this.media.loading = true;

            try {
                const result = await api.get(`${cfg.endpoints.media}?${params}`);

                if (seq !== this.mediaSeq) {
                    return;
                }

                this.media.items = result.data;
                this.media.total = result.total;
                this.media.page = page;
                this.mediaPerPage = result.per_page ?? this.mediaPerPage;
                this.mediaConfirmId = null;
                result.data.forEach((item) => (this.mediaCache[item.id] = item));
            } catch (error) {
                if (seq === this.mediaSeq) {
                    this.fail(error);
                }
            } finally {
                if (seq === this.mediaSeq) {
                    this.media.loading = false;
                }
            }
        },

        searchMedia() {
            return this.loadMediaPage(1);
        },

        async uploadMedia(files) {
            this.mediaQuery = '';
            await this.upload(files);
        },

        dropMedia(event) {
            this.mediaDragging = false;

            if (this.readOnly) {
                return;
            }

            const files = [...(event.dataTransfer?.files ?? [])].filter((file) => file.type.startsWith('image/'));

            if (files.length) {
                this.uploadMedia(files);
            }
        },

        async deleteMedia(item) {
            if (this.denyWrite() || this.mediaDeletingId) {
                return;
            }

            this.mediaDeletingId = item.id;

            try {
                await api.delete(cfg.endpoints.mediaShow.replace('__ID__', encodeURIComponent(item.id)));
                delete this.mediaCache[item.id];
                this.media.items = this.media.items.filter((other) => other.id !== item.id);
                this.media.total = Math.max(0, this.media.total - 1);
                this.mediaConfirmId = null;

                // Refill the page, or step back when the last item of the last page is gone.
                await this.loadMediaPage(Math.min(this.media.page, this.mediaLastPage));
            } catch (error) {
                this.fail(error);
            } finally {
                this.mediaDeletingId = null;
            }
        },
    };
}
