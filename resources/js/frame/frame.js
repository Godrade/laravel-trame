/*
 * Trame iframe bridge. Runs inside the preview document (host CSS, real
 * rendering) and talks to the editor through postMessage (same origin only):
 *   -> trame:ready | trame:select {id} | trame:action {action, id}
 *      trame:move {id, parentId, index} | trame:key {key, metaKey, ctrlKey, shiftKey}
 *      trame:drop {payload, parentId, index}   (drag from the editor palette)
 *      trame:inline {id, field, value}          (in-place text editing)
 *      trame:insert {parentId, index, rect}      ("+" between blocks)
 *      trame:canvas-ready                        (asks for trame:canvas-labels)
 *   <- trame:render {html, selected, locked, errors} | trame:select {id, scroll}
 *      trame:labels | trame:canvas-labels {labels} | trame:drag-end
 */
import Sortable from 'sortablejs';

const origin = window.location.origin;
const send = (message) => window.parent.postMessage(message, origin);

const COLORS = { section: '#6366f1', row: '#0ea5e9', column: '#10b981', block: '#f97316', global: '#d97706' };

let selectedId = null;
let hovered = null;
let sortables = [];
let editing = null; // { el, id, field, rich }
let pendingRender = null;
let dragging = false;
let errorIds = [];
let insertAt = null; // { parentId, index, rect }

/* ------------------------------------------------------------------ chrome */

const style = document.createElement('style');
style.textContent = `
    [data-trame-root] { min-height: 100vh; }
    [data-trame-root]:empty { min-height: 100vh; }
    [data-trame-node="column"] { min-height: 3.5rem; outline: 1px dashed rgba(16, 185, 129, .35); outline-offset: -1px; }
    [data-trame-node="row"]:empty, [data-trame-node="section"] > div:empty { min-height: 4rem; outline: 1px dashed rgba(14, 165, 233, .5); }
    [data-trame-node] a, [data-trame-node] button { cursor: default; }
    .trame-ghost { opacity: .6; outline: 2px dashed #6366f1 !important; outline-offset: -2px; background: rgba(99,102,241,.08) !important; }
    .trame-ghost > * { visibility: hidden; }
    .trame-chosen { box-shadow: 0 12px 28px rgba(0,0,0,.28); }
    .trame-drop-column { outline: 2px solid #10b981 !important; outline-offset: -2px; background-color: rgba(16,185,129,.08) !important; }
    [data-trame-field]:hover { cursor: text; }
    [data-trame-field][contenteditable]:not([contenteditable="false"]) { outline: 2px solid #f97316 !important; outline-offset: 2px; cursor: text; }
    /* Hidden on the previewed breakpoint (Tailwind defaults: md 48rem, lg 64rem): kept selectable, dimmed */
    @media (max-width: 47.999rem) { [data-trame-hide~="base"] { opacity: .35; background-image: repeating-linear-gradient(135deg, rgba(113,113,122,.12) 0 6px, transparent 6px 12px); } }
    @media (min-width: 48rem) and (max-width: 63.999rem) { [data-trame-hide~="md"] { opacity: .35; background-image: repeating-linear-gradient(135deg, rgba(113,113,122,.12) 0 6px, transparent 6px 12px); } }
    @media (min-width: 64rem) { [data-trame-hide~="lg"] { opacity: .35; background-image: repeating-linear-gradient(135deg, rgba(113,113,122,.12) 0 6px, transparent 6px 12px); } }
    #trame-drop { position: absolute; z-index: 2147483001; height: 3px; margin-top: -1.5px; border-radius: 2px; background: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.25); pointer-events: none; display: none; }
    #trame-drop span { position: absolute; left: 8px; top: -9px; padding: 3px 8px; border-radius: 999px; background: #6366f1; color: #fff; font: 600 10px/1 ui-sans-serif, system-ui, sans-serif; white-space: nowrap; }
    .trame-chosen { cursor: grabbing !important; }
    .trame-error { position: absolute; z-index: 2147482999; pointer-events: none; box-sizing: border-box; border: 2px dashed #e11d48; outline-offset: 2px; border-radius: 3px; }
    .trame-error span { position: absolute; right: -2px; top: -2px; transform: translateY(-100%); width: 16px; height: 16px; border-radius: 999px 999px 0 0; background: #e11d48; color: #fff; font: 700 11px/16px ui-sans-serif, system-ui, sans-serif; text-align: center; }
    #trame-insert { position: absolute; z-index: 2147483001; display: none; height: 0; pointer-events: none; }
    #trame-insert::before { content: ''; position: absolute; left: 0; right: 0; top: -1px; height: 2px; background: #6366f1; opacity: .6; }
    #trame-insert button { all: unset; box-sizing: border-box; pointer-events: auto; cursor: pointer; position: absolute; left: 50%; top: -11px; width: 22px; height: 22px; margin-left: -11px; border-radius: 999px; background: #6366f1; color: #fff; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 4px rgba(0,0,0,.3); }
    #trame-insert button:hover { background: #4f46e5; }
    #trame-rich { position: absolute; z-index: 2147483002; display: none; align-items: center; gap: 2px; padding: 3px; border-radius: 6px; background: #18181b; color: #fff; box-shadow: 0 4px 14px rgba(0,0,0,.35); font: 500 12px/1 ui-sans-serif, system-ui, sans-serif; }
    #trame-rich button { all: unset; box-sizing: border-box; cursor: pointer; width: 26px; height: 26px; border-radius: 4px; display: flex; align-items: center; justify-content: center; }
    #trame-rich button:hover { background: rgba(255,255,255,.2); }
    #trame-rich input { all: unset; box-sizing: border-box; width: 180px; height: 26px; padding: 0 8px; border-radius: 4px; background: #3f3f46; color: #fff; font: 12px/26px ui-sans-serif, system-ui, sans-serif; }
    #trame-rich [hidden] { display: none !important; }
    #trame-hover, #trame-selected { position: absolute; pointer-events: none; z-index: 2147483000; border: 2px solid; border-radius: 3px; display: none; box-sizing: border-box; }
    #trame-hover { border-style: dashed; }
    #trame-selected .trame-bar { position: absolute; left: -2px; bottom: 100%; display: flex; align-items: center; gap: 2px; padding: 2px; border-radius: 4px 4px 0 0; pointer-events: auto; font: 600 11px/1 ui-sans-serif, system-ui, sans-serif; color: #fff; white-space: nowrap; }
    #trame-selected.trame-flip .trame-bar { bottom: auto; top: 0; border-radius: 0 0 4px 0; }
    #trame-selected .trame-bar span { padding: 4px 6px; }
    #trame-selected .trame-bar button { all: unset; cursor: pointer; width: 22px; height: 20px; border-radius: 3px; display: inline-flex; align-items: center; justify-content: center; }
    #trame-selected .trame-bar button[hidden] { display: none; }
    #trame-selected .trame-bar button:hover { background: rgba(255,255,255,.25); }
    #trame-hover .trame-tag { position: absolute; right: -2px; top: -2px; transform: translateY(-100%); padding: 3px 6px; color: #fff; font: 600 10px/1 ui-sans-serif, system-ui, sans-serif; border-radius: 3px 3px 0 0; }
`;
document.head.append(style);

const ICONS = {
    parent: '<path d="M7 17 17 7M8 7h9v9"/>',
    up: '<path d="m18 15-6-6-6 6"/>',
    down: '<path d="m6 9 6 6 6-6"/>',
    duplicate: '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/>',
    delete: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/>',
    bold: '<path d="M7 5h6a3.5 3.5 0 0 1 0 7H7zM7 12h7a3.5 3.5 0 0 1 0 7H7z"/>',
    italic: '<path d="M19 4h-9M14 20H5M15 4 9 20"/>',
    link: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
    unlink: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1M4 4l16 16"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    check: '<path d="m5 12 5 5 9-10"/>',
};

const icon = (name) => `<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[name]}</svg>`;

const hoverBox = document.createElement('div');
hoverBox.id = 'trame-hover';
hoverBox.innerHTML = '<div class="trame-tag"></div>';

const selectedBox = document.createElement('div');
selectedBox.id = 'trame-selected';
selectedBox.innerHTML = `<div class="trame-bar">
    <span></span>
    <button type="button" data-action="parent" title="Parent" aria-label="Parent">${icon('parent')}</button>
    <button type="button" data-action="up" title="Up" aria-label="Up">${icon('up')}</button>
    <button type="button" data-action="down" title="Down" aria-label="Down">${icon('down')}</button>
    <button type="button" data-action="duplicate" title="Duplicate" aria-label="Duplicate">${icon('duplicate')}</button>
    <button type="button" data-action="delete" title="Delete" aria-label="Delete">${icon('delete')}</button>
</div>`;

const dropLine = document.createElement('div');
dropLine.id = 'trame-drop';
dropLine.innerHTML = '<span></span>';

const insertBox = document.createElement('div');
insertBox.id = 'trame-insert';
insertBox.innerHTML = `<button type="button">${icon('plus')}</button>`;

const errorLayer = document.createElement('div');

const richBar = document.createElement('div');
richBar.id = 'trame-rich';
richBar.innerHTML = `
    <button type="button" data-cmd="bold">${icon('bold')}</button>
    <button type="button" data-cmd="italic">${icon('italic')}</button>
    <button type="button" data-cmd="link">${icon('link')}</button>
    <button type="button" data-cmd="unlink">${icon('unlink')}</button>
    <span data-link-form hidden style="display:flex;gap:2px;align-items:center"><input type="text" spellcheck="false" autocomplete="off"><button type="button" data-cmd="apply">${icon('check')}</button></span>`;

document.body.append(hoverBox, selectedBox, dropLine, insertBox, errorLayer, richBar);

/** UI strings sent by the editor ("trame:canvas-labels"), English until then. */
let canvasLabels = {
    insert: 'Add a block', edit_hint: 'Double-click to edit', error: 'This block has an error',
    bold: 'Bold', italic: 'Italic', link: 'Link', unlink: 'Remove link', link_url: 'https://', apply: 'Apply',
    drop_here: 'Drop here',
};

selectedBox.querySelector('.trame-bar').addEventListener('click', (event) => {
    const button = event.target.closest('button[data-action]');

    if (button && selectedId) {
        event.preventDefault();
        event.stopPropagation();
        send({ type: 'trame:action', action: button.dataset.action, id: selectedId });
    }
});

/* ---------------------------------------------------------------- helpers */

const root = () => document.querySelector('[data-trame-root]');

/** Selectable node for an element: the outermost global wrapper wins (its inner ids are not in the page). */
function nodeFor(element) {
    let node = element?.closest?.('[data-trame-id]') ?? null;
    let global = element?.closest?.('[data-trame-node="global"]') ?? null;
    let outer = null;

    while (global) {
        outer = global;
        global = global.parentElement?.closest('[data-trame-node="global"]') ?? null;
    }

    return outer ?? node;
}

function find(id) {
    return id ? document.querySelector(`[data-trame-id="${CSS.escape(id)}"]`) : null;
}

function kindOf(element) {
    return element?.dataset.trameNode ?? 'block';
}

/** Sent by the editor ("trame:labels"): node and block names, action titles, in its language. */
let labels = { kinds: {}, blocks: {}, actions: {} };

function labelOf(element) {
    const kind = kindOf(element);

    if (kind === 'block') {
        const type = element.dataset.trameType ?? 'block';

        return labels.blocks[type] ?? type;
    }

    return labels.kinds[kind] ?? kind;
}

function place(box, element) {
    if (!element || !element.isConnected) {
        box.style.display = 'none';

        return;
    }

    const rect = element.getBoundingClientRect();
    const color = COLORS[kindOf(element)] ?? COLORS.block;

    Object.assign(box.style, {
        display: 'block',
        top: `${rect.top + window.scrollY}px`,
        left: `${rect.left + window.scrollX}px`,
        width: `${Math.max(rect.width, 8)}px`,
        height: `${Math.max(rect.height, 8)}px`,
        borderColor: color,
    });

    box.querySelectorAll('.trame-bar, .trame-tag').forEach((el) => (el.style.background = color));
    box.classList.toggle('trame-flip', rect.top < 26);
}

function draw() {
    const selected = find(selectedId);
    place(selectedBox, selected);
    selectedBox.querySelector('.trame-bar span').textContent = selected ? labelOf(selected) : '';

    const hover = hovered && hovered !== selected ? hovered : null;
    place(hoverBox, hover);
    hoverBox.querySelector('.trame-tag').textContent = hover ? labelOf(hover) : '';

    const frozen = Boolean(selected?.closest('[data-trame-locked]') || selected?.parentElement?.closest('[data-trame-node="global"]'));
    selectedBox.querySelectorAll('[data-action]').forEach((button) => {
        button.hidden = frozen && button.dataset.action !== 'parent';
    });

    drawErrors();
    placeRichBar();
}

function drawErrors() {
    errorLayer.replaceChildren();

    errorIds.forEach((id) => {
        const element = find(id);

        if (!element) {
            return;
        }

        const rect = element.getBoundingClientRect();
        const box = document.createElement('div');
        box.className = 'trame-error';
        box.title = canvasLabels.error;
        box.innerHTML = '<span>!</span>';
        Object.assign(box.style, {
            top: `${rect.top + window.scrollY}px`,
            left: `${rect.left + window.scrollX}px`,
            width: `${Math.max(rect.width, 8)}px`,
            height: `${Math.max(rect.height, 8)}px`,
        });
        errorLayer.append(box);
    });
}

let frame = null;
const redraw = () => {
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(draw);
};

/* ----------------------------------------------------------- drag & drop */

let dropColumn = null;

function markDropColumn(column) {
    if (column !== dropColumn) {
        dropColumn?.classList.remove('trame-drop-column');
        column?.classList.add('trame-drop-column');
        dropColumn = column;
    }
}

function initSortables() {
    sortables.forEach((sortable) => sortable.destroy());
    sortables = [];

    const container = root();

    if (!container) {
        return;
    }

    // Nothing moves inside a global template or a locked section (simple mode).
    const insideGlobal = (el) => Boolean(el.closest('[data-trame-node="global"], [data-trame-locked]'));

    const create = (el, group, options = {}) => {
        sortables.push(
            Sortable.create(el, {
                ...options,
                group,
                draggable: '[data-trame-id]',
                animation: 150,
                fallbackOnBody: true,
                swapThreshold: 0.65,
                invertSwap: true,
                emptyInsertThreshold: 24,
                onMove: (event) => {
                    markDropColumn(event.to.matches('[data-trame-node="column"]') ? event.to : null);
                },
                ghostClass: 'trame-ghost',
                chosenClass: 'trame-chosen',
                onStart: () => {
                    dragging = true;
                    hideInsert();
                    hovered = null;
                    selectedBox.style.display = 'none';
                    hoverBox.style.display = 'none';
                },
                onEnd: (event) => {
                    dragging = false;
                    markDropColumn(null);

                    if (event.from === event.to && event.oldDraggableIndex === event.newDraggableIndex) {
                        redraw();

                        return;
                    }

                    const parent = event.to === container ? null : event.to.closest('[data-trame-id]');

                    send({
                        type: 'trame:move',
                        id: event.item.dataset.trameId,
                        parentId: parent?.dataset.trameId ?? null,
                        index: event.newDraggableIndex,
                    });
                },
            }),
        );
    };

    // A locked section stays in place; clicks still select it.
    create(container, 'trame-sections', { filter: '[data-trame-locked]', preventOnFilter: false });

    container.querySelectorAll('[data-trame-node="section"]').forEach((section) => {
        const inner = section.firstElementChild;

        if (inner && !insideGlobal(section)) {
            create(inner, 'trame-rows');
        }
    });

    container.querySelectorAll('[data-trame-node="row"]').forEach((row) => {
        if (!insideGlobal(row)) {
            create(row, `trame-columns-${row.dataset.trameId}`);
        }
    });

    container.querySelectorAll('[data-trame-node="column"]').forEach((column) => {
        if (!insideGlobal(column)) {
            create(column, 'trame-blocks');
        }
    });
}

/* ---------------------------------------------------- "+" between blocks */

function hideInsert() {
    insertBox.style.display = 'none';
    insertAt = null;
}

/** Closest boundary (before item `index`) of the column under the pointer, within `reach` px. */
function insertSpot(x, y, reach = 12) {
    const column = document.elementFromPoint(x, y)?.closest('[data-trame-node="column"]');

    if (!column || !outsideGlobal(column)) {
        return null;
    }

    const box = column.getBoundingClientRect();
    const items = [...column.children].filter((child) => child.hasAttribute('data-trame-id'));
    const rects = items.map((item) => item.getBoundingClientRect());
    const lines = [];

    if (!items.length) {
        lines.push({ index: 0, top: box.top + box.height / 2 });
    } else {
        lines.push({ index: 0, top: Math.max(box.top, rects[0].top - 1) });
        rects.forEach((rect, i) => {
            const next = rects[i + 1];
            lines.push({ index: i + 1, top: next ? (rect.bottom + next.top) / 2 : Math.min(box.bottom, rect.bottom + 1) });
        });
    }

    const best = lines.reduce((acc, line) => (Math.abs(line.top - y) < Math.abs(acc.top - y) ? line : acc));

    if (Math.abs(best.top - y) > (items.length ? reach : 20)) {
        return null;
    }

    return { column, index: best.index, top: best.top, left: box.left, width: box.width };
}

document.addEventListener('mousemove', (event) => {
    if (dragging || editing || event.buttons) {
        hideInsert();

        return;
    }

    if (insertBox.contains(event.target)) {
        return;
    }

    const spot = insertSpot(event.clientX, event.clientY);

    if (!spot) {
        hideInsert();

        return;
    }

    insertAt = { parentId: spot.column.dataset.trameId, index: spot.index, rect: { top: spot.top, left: spot.left, width: spot.width } };
    Object.assign(insertBox.style, {
        display: 'block',
        top: `${spot.top + window.scrollY}px`,
        left: `${spot.left + window.scrollX}px`,
        width: `${Math.max(spot.width, 24)}px`,
    });
});

insertBox.addEventListener('click', (event) => {
    event.preventDefault();
    event.stopPropagation();

    if (insertAt) {
        send({ type: 'trame:insert', ...insertAt });
        hideInsert();
    }
});

insertBox.querySelector('button').addEventListener('mousedown', (event) => event.preventDefault());

/* ----------------------------------------------------------------- events */

document.addEventListener(
    'mouseover',
    (event) => {
        if (selectedBox.contains(event.target) || insertBox.contains(event.target)) {
            return;
        }

        const node = nodeFor(event.target);

        if (node !== hovered) {
            hovered = node;
            redraw();
        }
    },
    true,
);

document.addEventListener('mouseleave', () => {
    hideInsert();
    hovered = null;
    redraw();
});

document.addEventListener(
    'click',
    (event) => {
        if (selectedBox.contains(event.target) || insertBox.contains(event.target) || richBar.contains(event.target)) {
            return;
        }

        // Links, buttons and forms are inert while editing.
        event.preventDefault();
        event.stopPropagation();

        const node = nodeFor(event.target);
        selectedId = node?.dataset.trameId ?? null;
        redraw();
        send({ type: 'trame:select', id: selectedId });
    },
    true,
);

document.addEventListener('submit', (event) => event.preventDefault(), true);

document.addEventListener('keydown', (event) => {
    const key = event.key.toLowerCase();
    const mod = event.metaKey || event.ctrlKey;

    if (editing) {
        if (key === 'escape' || (key === 'enter' && !editing.rich && !event.shiftKey)) {
            event.preventDefault();
            editing.el.blur();
        } else if (mod && key === 's') {
            event.preventDefault();
            editing.el.blur();
            send({ type: 'trame:key', key: event.key, metaKey: event.metaKey, ctrlKey: event.ctrlKey, shiftKey: event.shiftKey });
        }

        return;
    }

    // Copy stays native when text is selected in the page.
    if (mod && key === 'c' && window.getSelection()?.isCollapsed === false) {
        return;
    }

    if ((mod && ['s', 'z', 'y', 'd', 'c', 'v'].includes(key)) || ['delete', 'backspace', 'escape', '?'].includes(key)) {
        event.preventDefault();
        send({ type: 'trame:key', key: event.key, metaKey: event.metaKey, ctrlKey: event.ctrlKey, shiftKey: event.shiftKey });
    }
});

window.addEventListener('scroll', () => {
    hideInsert();
    redraw();
}, { passive: true });
window.addEventListener('resize', redraw);
new ResizeObserver(redraw).observe(document.body);

/* ---------------------------------------------------------- render sync */

function applyRender(message) {
    const template = document.createElement('template');
    template.innerHTML = String(message.html ?? '').trim();
    const next = template.content.querySelector('[data-trame-root]');
    const current = root();

    if (next && current) {
        current.replaceWith(next);
    }

    selectedId = message.selected ?? selectedId;
    hovered = null;
    markLocked(message.locked ?? []);
    markEditable();
    errorIds = message.errors ?? errorIds;
    hideInsert();
    initSortables();
    redraw();
}

/** Sections whose structure is locked in the editor's simple mode (sent with each render). */
function markLocked(ids) {
    const locked = new Set(ids);

    root()?.querySelectorAll('[data-trame-node="section"]').forEach((section) => {
        section.toggleAttribute('data-trame-locked', locked.has(section.dataset.trameId));
    });
}

/** Plain title attribute: the least intrusive hint that a field is editable in place. */
function markEditable() {
    root()?.querySelectorAll('[data-trame-field]').forEach((el) => {
        if (!el.closest('[data-trame-node="global"]')) {
            el.title = canvasLabels.edit_hint;
        }
    });
}

/* ----------------------------------------------------- in-place editing */

function startEditing(el) {
    const block = el.closest('[data-trame-id]');

    if (!block || editing?.el === el) {
        return;
    }

    const rich = el.hasAttribute('data-trame-rich');
    editing = { el, id: block.dataset.trameId, field: el.dataset.trameField, rich };
    selectedId = editing.id;
    send({ type: 'trame:select', id: selectedId });

    sortables.forEach((sortable) => sortable.option('disabled', true));
    el.setAttribute('contenteditable', rich ? 'true' : 'plaintext-only');
    el.focus();
    hideInsert();
    redraw();
}

const SAFE_URL = /^(https?:\/\/|\/(?!\/)|#|mailto:|tel:)/i;
let savedRange = null;

function sendInline() {
    send({ type: 'trame:inline', id: editing.id, field: editing.field, value: editedValue() });
    redraw();
}

function placeRichBar() {
    if (!editing?.rich) {
        richBar.style.display = 'none';

        return;
    }

    const selection = window.getSelection();
    const range = selection.rangeCount && !selection.isCollapsed && editing.el.contains(selection.anchorNode) ? selection.getRangeAt(0) : null;
    const rect = (range ?? savedRange ?? document.createRange()).getBoundingClientRect?.();
    const anchor = rect && rect.width ? rect : editing.el.getBoundingClientRect();

    richBar.style.display = 'flex';
    const height = richBar.offsetHeight;
    const top = anchor.top - height - 6 < 0 ? anchor.bottom + 6 : anchor.top - height - 6;

    Object.assign(richBar.style, {
        top: `${top + window.scrollY}px`,
        left: `${Math.max(4, anchor.left + window.scrollX)}px`,
    });
}

function closeLinkForm() {
    richBar.querySelector('[data-link-form]').hidden = true;
}

function applyLink() {
    const input = richBar.querySelector('input');
    const url = input.value.trim();

    closeLinkForm();
    editing.el.focus();

    if (savedRange) {
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(savedRange);
    }

    if (SAFE_URL.test(url)) {
        document.execCommand('createLink', false, url);
        sendInline();
    }

    placeRichBar();
}

richBar.addEventListener('mousedown', (event) => {
    if (event.target.tagName !== 'INPUT') {
        event.preventDefault();
    }
});

richBar.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-cmd]');

    if (!button || !editing) {
        return;
    }

    const command = button.dataset.cmd;

    if (command === 'link') {
        const selection = window.getSelection();
        savedRange = selection.rangeCount ? selection.getRangeAt(0).cloneRange() : null;
        const form = richBar.querySelector('[data-link-form]');
        form.hidden = false;
        richBar.querySelector('input').value = '';
        richBar.querySelector('input').focus();
    } else if (command === 'apply') {
        applyLink();
    } else {
        document.execCommand(command, false);
        sendInline();
    }
});

richBar.querySelector('input').addEventListener('keydown', (event) => {
    if (event.key === 'Enter' || event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();

        if (event.key === 'Enter') {
            applyLink();
        } else {
            closeLinkForm();
            editing.el.focus();
        }
    }
});

document.addEventListener('selectionchange', () => {
    if (editing?.rich && richBar.querySelector('[data-link-form]').hidden) {
        placeRichBar();
    }
});

function editedValue() {
    if (!editing) {
        return '';
    }

    return editing.rich
        ? editing.el.innerHTML.trim()
        // textContent, not innerText: innerText applies CSS text-transform (uppercase labels).
        : editing.el.textContent.replace(/\s+/g, ' ').trim();
}

document.addEventListener(
    'dblclick',
    (event) => {
        const el = event.target.closest?.('[data-trame-field]');

        if (!el || el.closest('[data-trame-node="global"]')) {
            return;
        }

        event.preventDefault();
        startEditing(el);
    },
    true,
);

document.addEventListener(
    'input',
    (event) => {
        if (editing && editing.el.contains(event.target)) {
            sendInline();
        }
    },
    true,
);

document.addEventListener(
    'focusout',
    (event) => {
        if (!editing || event.target !== editing.el || richBar.contains(event.relatedTarget)) {
            return;
        }

        editing.el.setAttribute('contenteditable', 'false');
        editing = null;
        savedRange = null;
        closeLinkForm();
        richBar.style.display = 'none';
        sortables.forEach((sortable) => sortable.option('disabled', false));

        if (pendingRender) {
            const message = pendingRender;
            pendingRender = null;
            applyRender(message);
        } else {
            redraw();
        }
    },
    true,
);

// Rich fields: paste as plain text (the server sanitizer would strip most markup anyway).
document.addEventListener(
    'paste',
    (event) => {
        if (editing?.rich) {
            event.preventDefault();
            document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
        }
    },
    true,
);

/* ------------------------------------------- drop from the editor palette */

const TRAME_TYPE = 'application/x-trame';

function draggedLevel(event) {
    const types = [...(event.dataTransfer?.types ?? [])];

    if (!types.includes(TRAME_TYPE)) {
        return null;
    }

    const marker = types.find((type) => type.startsWith(`${TRAME_TYPE}-level-`));

    return marker ? marker.slice(`${TRAME_TYPE}-level-`.length) : null;
}

const outsideGlobal = (el) => el && !el.closest('[data-trame-node="global"], [data-trame-locked]');

/** Where a node of `level` would land under the pointer: { container, parentId, index, items }. */
function dropTarget(level, x, y) {
    const el = document.elementFromPoint(x, y);
    let container = null;
    let parentId = null;

    if (level === 'section') {
        container = root();
    } else if (level === 'row') {
        const section = el?.closest('[data-trame-node="section"]');
        container = outsideGlobal(section) ? section.firstElementChild : null;
        parentId = section?.dataset.trameId ?? null;
    } else if (level === 'block') {
        const column = el?.closest('[data-trame-node="column"]');
        container = outsideGlobal(column) ? column : null;
        parentId = column?.dataset.trameId ?? null;
    }

    if (!container) {
        return null;
    }

    const items = [...container.children].filter((child) => child.hasAttribute('data-trame-id'));
    const index = items.filter((item) => {
        const rect = item.getBoundingClientRect();

        return rect.top + rect.height / 2 < y;
    }).length;

    return { container, parentId, index, items };
}

function showDropLine(target) {
    if (!target) {
        dropLine.style.display = 'none';
        markDropColumn(null);

        return;
    }

    markDropColumn(target.container.matches('[data-trame-node="column"]') ? target.container : null);
    dropLine.firstElementChild.textContent = canvasLabels.drop_here;

    const box = target.container.getBoundingClientRect();
    const before = target.items[target.index];
    const after = target.items[target.index - 1];
    const top = before
        ? before.getBoundingClientRect().top
        : after
          ? after.getBoundingClientRect().bottom
          : box.top + Math.min(box.height / 2, 16);

    Object.assign(dropLine.style, {
        display: 'block',
        top: `${top + window.scrollY}px`,
        left: `${box.left + window.scrollX}px`,
        width: `${Math.max(box.width, 24)}px`,
    });
}

// Capture on window so SortableJS never sees foreign drags.
window.addEventListener(
    'dragover',
    (event) => {
        const level = draggedLevel(event);

        if (!level) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        dragging = true;
        hideInsert();
        const target = dropTarget(level, event.clientX, event.clientY);
        event.dataTransfer.dropEffect = target ? 'copy' : 'none';
        showDropLine(target);
    },
    true,
);

window.addEventListener(
    'drop',
    (event) => {
        const level = draggedLevel(event);

        if (!level) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        dragging = false;
        showDropLine(null);

        const target = dropTarget(level, event.clientX, event.clientY);
        let payload = null;

        try {
            payload = JSON.parse(event.dataTransfer.getData(TRAME_TYPE));
        } catch {
            return;
        }

        if (target && payload) {
            send({ type: 'trame:drop', payload, parentId: target.parentId, index: target.index });
        }
    },
    true,
);

window.addEventListener(
    'dragleave',
    (event) => {
        if (draggedLevel(event) && !event.relatedTarget) {
            showDropLine(null);
        }
    },
    true,
);

/* ----------------------------------------------------------------- inbox */

window.addEventListener('message', (event) => {
    if (event.origin !== origin || event.source !== window.parent) {
        return;
    }

    const message = event.data ?? {};

    if (message.type === 'trame:render') {
        // Never replace the DOM under the caret: apply once editing ends.
        if (editing) {
            pendingRender = message;
        } else {
            applyRender(message);
        }
    }

    if (message.type === 'trame:labels') {
        labels = { kinds: {}, blocks: {}, actions: {}, ...message.labels };
        selectedBox.querySelectorAll('[data-action]').forEach((button) => {
            const title = labels.actions?.[button.dataset.action];

            if (title) {
                button.title = title;
                button.setAttribute('aria-label', title);
            }
        });
        redraw();
    }

    if (message.type === 'trame:select') {
        selectedId = message.id ?? null;
        redraw();

        if (message.scroll) {
            find(selectedId)?.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    }

    if (message.type === 'trame:drag-end') {
        dragging = false;
        showDropLine(null);
    }

    if (message.type === 'trame:canvas-labels') {
        canvasLabels = { ...canvasLabels, ...message.labels };
        insertBox.querySelector('button').title = canvasLabels.insert;
        insertBox.querySelector('button').setAttribute('aria-label', canvasLabels.insert);
        richBar.querySelectorAll('[data-cmd]').forEach((button) => {
            const text = canvasLabels[button.dataset.cmd];

            if (text) {
                button.title = text;
                button.setAttribute('aria-label', text);
            }
        });
        richBar.querySelector('input').placeholder = canvasLabels.link_url;
        markEditable();
        redraw();
    }
});

initSortables();
send({ type: 'trame:ready' });
send({ type: 'trame:canvas-ready' });
