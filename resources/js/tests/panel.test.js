import { test } from 'node:test';
import assert from 'node:assert/strict';
import { assignTabs, normalizeHex, pathOf } from '../editor/features/panel.js';

const blockFields = [
    { name: 'text', type: 'text' },
    { name: 'level', type: 'select' },
    { name: 'tag', type: 'select', advanced: true },
    { name: 'align', type: 'select' },
    { name: 'margin_top', type: 'select', scope: 'settings', group: 'Espacement' },
    { name: 'margin_bottom', type: 'select', scope: 'settings' },
    { name: 'background', type: 'color', scope: 'settings', group: 'Apparence' },
    { name: 'radius', type: 'select', scope: 'settings' },
    { name: 'class', type: 'text', scope: 'settings', advanced: true },
];

test('assigns each field to a tab, groups continuing until the next heading', () => {
    assert.deepEqual(assignTabs(blockFields), [
        'content', 'content', 'style', 'style', 'advanced', 'advanced', 'style', 'style', 'advanced',
    ]);
});

test('the css class always goes to the advanced tab', () => {
    assert.deepEqual(assignTabs([{ name: 'class', group: 'Apparence' }]), ['advanced']);
});

test('normalizes hex colours and rejects invalid ones', () => {
    assert.equal(normalizeHex('#ABC'), '#aabbcc');
    assert.equal(normalizeHex(' 1A2b3C '), '#1a2b3c');
    assert.equal(normalizeHex('#12345'), null);
    assert.equal(normalizeHex('red'), null);
});

test('walks the flat tree up to the root to build the breadcrumb path', () => {
    const tree = [
        { id: 's1', kind: 'section', depth: 0 },
        { id: 'r1', kind: 'row', depth: 1 },
        { id: 'c1', kind: 'column', depth: 2 },
        { id: 'b1', kind: 'block', depth: 3 },
        { id: 'c2', kind: 'column', depth: 2 },
        { id: 'b2', kind: 'block', depth: 3 },
        { id: 's2', kind: 'section', depth: 0 },
    ];

    assert.deepEqual(pathOf(tree, 'b2').map((i) => i.id), ['s1', 'r1', 'c2', 'b2']);
    assert.deepEqual(pathOf(tree, 's2').map((i) => i.id), ['s2']);
    assert.deepEqual(pathOf(tree, 'nope'), []);
});
