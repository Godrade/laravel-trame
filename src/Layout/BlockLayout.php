<?php

namespace Godrade\Trame\Layout;

use Godrade\Trame\Fields\Field;
use Godrade\Trame\Support\Tokens;

/**
 * Settings shared by every block, stored in the block's "settings" next to
 * "hide" (its own fields live in "data"). Unset values are not stored.
 */
final class BlockLayout
{
    /** @var array<string, array<int, Field>> */
    private static array $schemas = [];

    /** @return array<int, Field> */
    public static function schema(): array
    {
        // Built once per locale (labels are translated), not once per node.
        return self::$schemas[app()->getLocale()] ??= [
            Field::select('margin_top')->options(Tokens::SPACE)->responsive()->group(__('trame::fields.group_spacing'))->preview('space')->advanced(),
            Field::select('margin_bottom')->options(Tokens::SPACE)->responsive()->preview('space')->advanced(),
            ...Box::fields(),
        ];
    }

    /**
     * Margin classes only; appearance classes come from Box::classes().
     *
     * @param  array<string, mixed>  $settings
     */
    public static function classes(array $settings): string
    {
        return Tokens::join(
            isset($settings['margin_top']) ? Tokens::responsive(Tokens::MARGIN_TOP_RESPONSIVE, $settings['margin_top'], 'none') : '',
            isset($settings['margin_bottom']) ? Tokens::responsive(Tokens::MARGIN_BOTTOM_RESPONSIVE, $settings['margin_bottom'], 'none') : '',
        );
    }
}
