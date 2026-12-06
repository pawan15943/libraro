<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * learner_no is the learner's login id, so it must be unique across all libraries.
 *
 * Until 2026-12-06 generateLearnerCode() took the last row's code + 1; a demo code (LNDEMO020)
 * made it restart at LN000001, so ~98 codes were given out twice and those learners could not
 * log in. This migration:
 *   1. keeps each repeated code with the learner who is active (oldest active one when several are),
 *      or the oldest learner when none is active, and gives every other learner a fresh code;
 *   2. writes every change to learner_no_changes (old -> new), so a library can tell its learners;
 *   3. adds a unique index so a code can never be repeated again.
 * Same steps as section 5 of db/libraro_live_db_changes_2026-12-06.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('learner_no_changes')) {
            Schema::create('learner_no_changes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('learner_id');
                $table->unsignedBigInteger('library_id')->nullable();
                $table->string('old_learner_no', 50);
                $table->string('new_learner_no', 50);
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->index('learner_id');
                $table->index('library_id');
            });
        }

        DB::transaction(function () {
            $max = (int) DB::table('learners')
                ->whereRaw("learner_no REGEXP '^LN[0-9]+$'")
                ->max(DB::raw('CAST(SUBSTRING(learner_no, 3) AS UNSIGNED)'));

            $repeated = DB::table('learners')
                ->whereNotNull('learner_no')
                ->groupBy('learner_no')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('learner_no');

            foreach ($repeated as $no) {
                $rows = DB::table('learners')->where('learner_no', $no)->orderBy('id')->get(['id', 'library_id', 'status', 'deleted_at']);
                $keep = $rows->first(fn ($r) => (int) $r->status === 1 && $r->deleted_at === null) ?? $rows->first();

                foreach ($rows as $r) {
                    if ($r->id === $keep->id) {
                        continue;
                    }
                    do {
                        $new = 'LN'.str_pad(++$max, 6, '0', STR_PAD_LEFT);
                    } while (DB::table('learners')->where('learner_no', $new)->exists());

                    DB::table('learners')->where('id', $r->id)->update(['learner_no' => $new]);
                    DB::table('learner_no_changes')->insert([
                        'learner_id' => $r->id,
                        'library_id' => $r->library_id,
                        'old_learner_no' => $no,
                        'new_learner_no' => $new,
                        'created_at' => now(),
                    ]);
                }
            }
        });

        $hasIndex = collect(DB::select("SHOW INDEX FROM learners WHERE Key_name = 'learners_learner_no_unique'"))->isNotEmpty();
        if (! $hasIndex) {
            Schema::table('learners', function (Blueprint $table) {
                $table->unique('learner_no');
            });
        }
    }

    public function down(): void
    {
        // Only the index is dropped: the old (repeated) codes are not restored,
        // they are kept in learner_no_changes.
        $hasIndex = collect(DB::select("SHOW INDEX FROM learners WHERE Key_name = 'learners_learner_no_unique'"))->isNotEmpty();
        if ($hasIndex) {
            Schema::table('learners', function (Blueprint $table) {
                $table->dropUnique('learners_learner_no_unique');
            });
        }
    }
};
