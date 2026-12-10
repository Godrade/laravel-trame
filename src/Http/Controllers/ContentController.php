<?php

namespace Godrade\Trame\Http\Controllers;

use Godrade\Trame\Document\DocumentNormalizer;
use Godrade\Trame\Document\DocumentValidator;
use Godrade\Trame\Models\Revision;
use Godrade\Trame\Models\TrameContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ContentController
{
    public function __construct(private readonly DocumentNormalizer $normalizer) {}

    public function show(TrameContent $content): JsonResponse
    {
        return $this->respond($content);
    }

    public function update(Request $request, TrameContent $content, DocumentValidator $validator): JsonResponse
    {
        $request->validate(['revision' => ['nullable', 'integer']]);
        $validator->validate($request->input('document'));
        $document = $this->normalizer->normalize($request->input('document'));

        return DB::transaction(function () use ($request, $content, $document): JsonResponse {
            // Optimistic locking: the row is locked while its revision is compared, so two
            // saves made from the same revision cannot both pass.
            $content = TrameContent::query()->lockForUpdate()->findOrFail($content->getKey());

            if ($request->filled('revision') && (int) $request->input('revision') !== $content->revision) {
                return response()->json([
                    'message' => __('trame::validation.conflict'),
                    'revision' => $content->revision,
                ], 409);
            }

            $content->document = $document;
            $content->revision++;
            $content->save();
            $content->recordRevision(Revision::SAVE, $request->user()?->getAuthIdentifier());

            return $this->respond($content, normalized: true);
        });
    }

    public function publish(Request $request, TrameContent $content): JsonResponse
    {
        DB::transaction(function () use ($request, $content): void {
            $content->publish();
            $content->recordRevision(Revision::PUBLISH, $request->user()?->getAuthIdentifier());
        });

        return $this->respond($content);
    }

    public function unpublish(TrameContent $content): JsonResponse
    {
        $content->unpublish();

        return $this->respond($content);
    }

    /** $normalized: the document was normalized just before being saved. */
    private function respond(TrameContent $content, bool $normalized = false): JsonResponse
    {
        return response()->json([
            'id' => $content->getKey(),
            'key' => $content->key,
            'revision' => $content->revision,
            'document' => $normalized ? $content->document : $this->normalizer->normalize($content->document),
            'published_at' => $content->published_at?->toIso8601String(),
            'has_unpublished_changes' => $content->hasUnpublishedChanges(),
        ]);
    }
}
