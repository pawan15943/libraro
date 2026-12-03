<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Library;

/**
 * Simple start: a library that registers now sees only seat, plan, payment, renew, dues and receipts at
 * first; everything else is switched off (FeatureToggles::basicHidden) and the owner switches it on from
 * More features (Setup → Show / Hide Options). Libraries that registered earlier (simple_start = 0) keep
 * their options exactly as they were.
 */
class SimpleStart
{
    /**
     * Call before a NEW branch is saved. First branch of a library: basic options + mark the library.
     * Later branch of a Simple start library: same options as its first branch.
     */
    public static function prepareNewBranch(Branch $branch, int $libraryId, int $branchCount, ?bool $hadBranches = null): void
    {
        $library = Library::withoutGlobalScopes()->find($libraryId);
        if (! $library) {
            return;
        }

        // a library that once had branches (deleted since) is not new: leave it as it was
        // (withoutGlobalScopes also drops the soft-delete scope, so deleted branches count)
        // ($hadBranches is passed by callers whose branch is already saved, e.g. the CSV import)
        $hadBranches ??= Branch::withoutGlobalScopes()->where('library_id', $libraryId)->exists();

        if ($branchCount === 0 && ! $hadBranches) {
            $branch->hide_field = FeatureToggles::basicHideField();
            if ((int) $library->simple_start !== 1) {
                $library->simple_start = 1;
                $library->save();
            }

            return;
        }

        if ((int) $library->simple_start === 1 && $branch->hide_field === null) {
            $branch->hide_field = Branch::where('library_id', $libraryId)
                ->orderBy('id')
                ->value('hide_field');
        }
    }
}
