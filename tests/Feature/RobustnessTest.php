<?php

use Godrade\Trame\Document\DocumentNormalizer;
use Godrade\Trame\Facades\Trame;
use Godrade\Trame\Models\Page;
use Godrade\Trame\Models\Template;
use Godrade\Trame\Models\TrameContent;

it('keeps rich text longer than 20 000 bytes whole', function () {
    $html = '<p>'.str_repeat('a', 30_000).'</p>';

    $doc = app(DocumentNormalizer::class)->normalize(trameDoc([['type' => 'text', 'data' => ['content' => ['fr' => $html]]]]));

    expect($doc['sections'][0]['rows'][0]['columns'][0]['blocks'][0]['data']['content']['fr'])->toBe($html);
});

it('renders a preview when a select holds an array instead of a value', function () {
    $html = (string) Trame::render(trameDoc([['type' => 'callout', 'data' => ['content' => ['fr' => '<p>Note</p>'], 'tone' => ['x']]]]), 'fr', editing: true);

    expect($html)->toContain('Note');
});

it('keeps nodes that render nothing selectable in the editor only', function () {
    $doc = trameDoc([
        ['id' => 'blk_unknown', 'type' => 'removed-block', 'data' => []],
        ['id' => 'blk_ref', 'type' => 'global', 'ref' => 999],
        ['id' => 'blk_callout', 'type' => 'callout', 'data' => ['content' => []]],
    ]);

    expect((string) Trame::render($doc, 'fr', editing: true))
        ->toContain('data-trame-id="blk_unknown" data-trame-node="block"')
        ->toContain('data-trame-id="blk_ref" data-trame-node="global"')
        ->toMatch('/data-trame-id="blk_callout"[^>]*>\s*<div style="border:1px dashed/');

    expect((string) Trame::render($doc, 'fr'))->not->toContain('dashed')->not->toContain('data-trame');
});

it('does not create a content row when rendering a model without one', function () {
    $page = Page::query()->create(['title' => ['fr' => 'Vide'], 'slug' => ['fr' => 'vide']]);

    expect((string) $page->renderTrame())->toBe('')
        ->and(TrameContent::query()->count())->toBe(0);
});

it('invalidates cached pages for global templates only', function () {
    $version = fn () => app(\Godrade\Trame\Trame::class)->cacheVersion();
    $before = $version();

    $copy = Template::query()->create(['name' => 'Copie', 'kind' => 'block', 'content' => heading(['fr' => 'X']), 'is_global' => false]);
    expect($version())->toBe($before);

    $copy->update(['is_global' => true]);
    expect($version())->toBe($before + 1);

    $copy->delete();
    expect($version())->toBe($before + 2);
});
