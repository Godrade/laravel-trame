/**
 * Feature "checks": translations missing in the edited locale and accessibility issues,
 * shown in the structure tree, on the locale switcher and in the right panel when
 * nothing is selected. See ../checks.js for the rules.
 */
import { accessibilityIssues, missingTranslations } from '../checks.js';

export default function checks() {
    // The templates call these for every tree row and locale button: each result is
    // computed once per document version.
    let cachedVersion = null;
    let cache = new Map();

    const memo = (version, key, compute) => {
        if (cachedVersion !== version) {
            cachedVersion = version;
            cache = new Map();
        }

        if (!cache.has(key)) {
            cache.set(key, compute());
        }

        return cache.get(key);
    };

    return {
        /** Map blockId => field names missing in `locale` (default: the edited locale). */
        missingIn(locale = this.locale) {
            if (!this.defs) {
                return new Map();
            }

            return memo(this.version, `missing:${locale}`, () => missingTranslations(this.doc, this.blockDefs, locale, this.fallback));
        },

        /** Number of blocks to translate into `locale` (0 for the fallback locale). */
        missingCount(locale) {
            return this.missingIn(locale).size;
        },

        isUntranslated(id) {
            return this.missingIn().has(id);
        },

        get checkIssues() {
            if (!this.defs) {
                return [];
            }

            return memo(this.version, `issues:${this.locale}`, () => accessibilityIssues(this.doc, this.locale, this.fallback).map((issue) => ({
                ...issue,
                message: this.t[`check_${issue.code}`]
                    ?.replace(':count', issue.params.count ?? '')
                    .replace(':from', issue.params.from ?? '')
                    .replace(':to', issue.params.to ?? ''),
            })));
        },

        hasIssue(id) {
            return memo(this.version, `issueIds:${this.locale}`, () => new Set(this.checkIssues.map((issue) => issue.id))).has(id);
        },

        /** Blocks to translate in the edited locale, with their label, for the checks panel. */
        get untranslatedBlocks() {
            return memo(this.version, `untranslated:${this.locale}`, () => {
                const labels = new Map(this.tree.map((item) => [item.id, item.label]));

                return [...this.missingIn().keys()].map((id) => ({ id, label: labels.get(id) ?? id }));
            });
        },
    };
}
