/** Feature "panel": settings tabs, collapsible groups, breadcrumb and colour picker helpers. See features/index.js. */

export const TABS = ['content', 'style', 'advanced'];

const SPACING_GROUP = /espac|spacing|margin/i;
const ALIGNMENT_FIELD = /^(text_?)?(align|alignment|justify)/i;

/**
 * Tab of each field, in the same order as `fields`.
 * A group heading applies to every following field until the next heading, so shared settings
 * keep together even when a field carries no heading itself.
 */
export function assignTabs(fields) {
    let group = null;

    return fields.map((field) => {
        if (field.group) {
            group = field.group;
        }

        if (field.name === 'class' || (group && SPACING_GROUP.test(group))) {
            return 'advanced';
        }

        if (group || field.advanced || ALIGNMENT_FIELD.test(field.name ?? '')) {
            return 'style';
        }

        return 'content';
    });
}

export function normalizeHex(text) {
    const match = /^#?([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(String(text ?? '').trim());

    if (!match) {
        return null;
    }

    const digits = match[1].length === 3 ? [...match[1]].map((c) => c + c).join('') : match[1];

    return `#${digits.toLowerCase()}`;
}

/** Path from the root to the entry, using the flat document-order tree (parent = nearest previous shallower item). */
export function pathOf(tree, id) {
    let at = tree.findIndex((item) => item.id === id);

    if (at === -1) {
        return [];
    }

    const path = [tree[at]];

    for (let depth = tree[at].depth; at >= 0 && depth > 0; at--) {
        if (tree[at].depth < depth) {
            depth = tree[at].depth;
            path.unshift(tree[at]);
        }
    }

    return path;
}

const MAX_CRUMB_CHARS = 34;

export default function panel() {
    return {
        pnlTabByKind: {},
        pnlGroupOpen: {},

        get pnlItems() {
            const fields = this.panelFields;
            const tabs = assignTabs(fields);

            return fields.map((field, i) => ({ field, tab: tabs[i] }));
        },

        get pnlExtras() {
            const entry = this.selected;

            return {
                advanced: this.canHide || (entry?.kind === 'section' && !this.simple),
            };
        },

        get panelTabs() {
            const items = this.pnlItems;

            return TABS.map((id) => {
                const own = items.filter((item) => item.tab === id);

                return {
                    id,
                    label: this.t[`tab_${id}`],
                    filled: own.length > 0 || this.pnlExtras[id] === true,
                    error: own.some((item) => this.fieldErrors(item.field).length > 0),
                };
            }).filter((tab) => tab.filled);
        },

        get pnlSingle() {
            return this.simple || this.panelTabs.length < 2;
        },

        get pnlActiveTab() {
            const tabs = this.panelTabs;
            const remembered = this.pnlTabByKind[this.selected?.kind];

            return tabs.find((tab) => tab.id === remembered)?.id ?? tabs[0]?.id ?? 'content';
        },

        pnlShows(tab) {
            return this.pnlSingle || this.pnlActiveTab === tab;
        },

        pnlSetTab(id) {
            this.pnlTabByKind = { ...this.pnlTabByKind, [this.selected.kind]: id };
        },

        pnlTabKey(event) {
            const tabs = this.panelTabs;
            const at = tabs.findIndex((tab) => tab.id === this.pnlActiveTab);
            const next = {
                ArrowRight: (at + 1) % tabs.length,
                ArrowLeft: (at - 1 + tabs.length) % tabs.length,
                Home: 0,
                End: tabs.length - 1,
            }[event.key];

            if (next === undefined) {
                return;
            }

            event.preventDefault();
            this.pnlSetTab(tabs[next].id);
            this.$nextTick(() => document.getElementById(`tr-pnl-tab-${tabs[next].id}`)?.focus());
        },

        /** Headings and fields of the active tab, minus the fields of collapsed groups. */
        get pnlEntries() {
            const entries = [];
            let closed = false;

            for (const { field, tab } of this.pnlItems) {
                if (!this.pnlShows(tab)) {
                    continue;
                }

                if (field.group) {
                    const open = this.pnlIsGroupOpen(field.group);
                    closed = !open;
                    entries.push({ key: `group:${field.group}`, heading: field.group, open });
                }

                if (!closed) {
                    entries.push({ key: `${this.selectedId}:${this.scopeOf(field)}:${field.name}`, field });
                }
            }

            return entries;
        },

        pnlIsGroupOpen(group) {
            return this.pnlGroupOpen[group] ?? /apparence|appearance/i.test(group);
        },

        pnlToggleGroup(group) {
            this.pnlGroupOpen = { ...this.pnlGroupOpen, [group]: !this.pnlIsGroupOpen(group) };
        },

        /** Ancestors are always layout nodes, so their label is their kind. */
        get pnlCrumbs() {
            const entry = this.selected;

            if (!entry) {
                return [];
            }

            const path = pathOf(this.tree, this.selectedId);
            const crumbs = path.map((item, i) => ({
                id: item.id,
                label: i === path.length - 1 ? this.kindLabel(entry) : this.t[item.kind] ?? item.kind,
                current: i === path.length - 1,
            }));
            const total = crumbs.reduce((sum, crumb) => sum + crumb.label.length, 0);

            if (crumbs.length <= 3 || total <= MAX_CRUMB_CHARS) {
                return crumbs;
            }

            const hidden = crumbs.slice(1, -1);

            return [
                crumbs[0],
                { id: hidden.at(-1).id, label: '…', title: hidden.map((crumb) => crumb.label).join(' › '), ellipsis: true },
                crumbs.at(-1),
            ];
        },

        pnlColorLabel(field, value) {
            if (value === null || value === undefined || value === '') {
                return field.required ? this.t.color_default : this.t.none;
            }

            return String(value).startsWith('#') ? String(value).toUpperCase() : String(value);
        },

        pnlSwatchStyle(value) {
            if (value === null || value === undefined || value === '') {
                return 'background: transparent';
            }

            return `background: ${String(value).startsWith('#') ? value : this.swatch(value)}`;
        },

        pnlHex(text) {
            return normalizeHex(text);
        },

        pnlHexOf(value) {
            return String(value ?? '').startsWith('#') ? value : '#000000';
        },

        pnlFocusSwatch(grid) {
            const cells = [...grid.querySelectorAll('[data-pnl-swatch]')];
            (cells.find((cell) => cell.getAttribute('aria-selected') === 'true') ?? cells[0])?.focus();
        },

        pnlGridKey(event, columns = 8) {
            const cells = [...event.currentTarget.querySelectorAll('[data-pnl-swatch]')];
            const at = cells.indexOf(document.activeElement);
            const step = { ArrowRight: 1, ArrowLeft: -1, ArrowDown: columns, ArrowUp: -columns }[event.key];

            if (at === -1 || step === undefined) {
                return;
            }

            event.preventDefault();
            cells[Math.min(Math.max(at + step, 0), cells.length - 1)].focus();
        },
    };
}
