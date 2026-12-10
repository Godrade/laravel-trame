<?php

namespace Godrade\Trame\Fields;

use Godrade\Trame\Links\LinkResolver;
use Godrade\Trame\Support\HtmlSanitizer;
use Godrade\Trame\Support\Localizer;

/**
 * Operations on a list of fields (a block schema or layout settings).
 */
final class Schema
{
    /**
     * @param  array<int, Field>  $fields
     * @return array<string, array<int, mixed>>
     */
    public static function rules(array $fields, Localizer $localizer): array
    {
        $rules = [];
        $locales = $localizer->locales();
        $fallback = $localizer->fallback();

        foreach ($fields as $field) {
            $rules = [...$rules, ...$field->validationRules($locales, $fallback)];
        }

        return $rules;
    }

    /**
     * Fill defaults, coerce values and drop unknown keys.
     *
     * @param  array<int, Field>  $fields
     * @return array<string, mixed>
     */
    public static function normalize(array $fields, mixed $data, Localizer $localizer, HtmlSanitizer $sanitizer): array
    {
        $data = is_array($data) ? $data : [];
        $out = [];
        $locales = $localizer->locales();
        $fallback = $localizer->fallback();

        foreach ($fields as $field) {
            $out[$field->name] = array_key_exists($field->name, $data)
                ? $field->normalize($data[$field->name], $locales, $sanitizer, $fallback)
                : $field->defaultFor($fallback);
        }

        return $out;
    }

    /**
     * Resolve translatable values for a locale.
     * Returns null when the block must be hidden ("hide" mode, missing required translation).
     *
     * @param  array<int, Field>  $fields
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public static function resolve(array $fields, array $data, string $locale, Localizer $localizer): ?array
    {
        $out = [];

        foreach ($fields as $field) {
            $value = $data[$field->name] ?? null;

            if ($field->type === 'repeater') {
                $out[$field->name] = self::resolveItems($field, $value, $locale, $localizer);

                continue;
            }

            if (! $field->isTranslatable()) {
                $out[$field->name] = self::resolveLink($field, $value, $locale);

                continue;
            }

            $resolved = $localizer->resolve($value, $locale);

            if ($resolved === null && $field->isRequired() && $localizer->mode() === 'hide') {
                return null;
            }

            $out[$field->name] = self::resolveLink($field, $resolved, $locale);
        }

        return $out;
    }

    /** Internal references ("page:12") of url fields become real URLs; unresolvable ones become "#". */
    private static function resolveLink(Field $field, mixed $value, string $locale): mixed
    {
        if ($field->type !== 'url' || ! is_string($value) || ! preg_match('/^page:\d+$/D', $value)) {
            return $value;
        }

        return app(LinkResolver::class)->resolve($value, $locale) ?? '#';
    }

    /**
     * Resolve each repeater item for a locale. In "hide" mode an item missing a
     * required translation is dropped (the block stays).
     *
     * @return array<int, array<string, mixed>>
     */
    private static function resolveItems(Field $field, mixed $items, string $locale, Localizer $localizer): array
    {
        $out = [];

        foreach (is_array($items) ? $items : [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $resolved = self::resolve($field->childFields(), $item, $locale, $localizer);

            if ($resolved !== null) {
                $out[] = ['id' => $item['id'] ?? null, ...$resolved];
            }
        }

        return $out;
    }
}
