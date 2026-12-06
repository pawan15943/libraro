<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Learner;
use App\Models\LearnerDetail;
use App\Models\Library;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DPDP Act, 2023 (docs/DPDP.md).
 *
 * - The library (Data Fiduciary) accepts the data-protection terms once per VERSION (Settings → Data protection);
 *   each acceptance is a row in library_dpdp_acceptances (who, when, IP).
 * - After that the owner / staff download a pre-filled consent form per learner, get it signed (and by a
 *   parent or guardian for a learner under 18) and keep the signed copy.
 *
 * Bump VERSION when the terms or the form change in substance: libraries then accept again.
 */
class DpdpService
{
    public const VERSION = '1.0';

    /** The library's acceptance of the current version, or null. */
    public static function acceptance(?int $libraryId = null)
    {
        $libraryId = $libraryId ?: (int) getLibraryId();
        if (! $libraryId || ! self::ready()) {
            return null;
        }

        return DB::table('library_dpdp_acceptances')
            ->where('library_id', $libraryId)
            ->where('version', self::VERSION)
            ->orderByDesc('id')
            ->first();
    }

    public static function accepted(?int $libraryId = null): bool
    {
        return self::acceptance($libraryId) !== null;
    }

    public static function accept(int $libraryId, string $name, ?string $role, ?string $ip, ?string $userAgent): void
    {
        DB::table('library_dpdp_acceptances')->insert([
            'library_id' => $libraryId,
            'version' => self::VERSION,
            'accepted_name' => mb_substr(trim($name), 0, 150),
            'accepted_role' => $role ? mb_substr($role, 0, 50) : null,
            'ip' => $ip ? mb_substr($ip, 0, 45) : null,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            'accepted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Table present (the live SQL may not have run yet). */
    public static function ready(): bool
    {
        static $ready = null;

        return $ready ??= Schema::hasTable('library_dpdp_acceptances');
    }

    /** Everything the consent form PDF prints for a learner of the signed-in library. */
    public static function consentPayload(Learner $learner): array
    {
        $library = Library::withoutGlobalScopes()->find($learner->library_id);
        $branch = Branch::withoutGlobalScopes()->find($learner->branch_id);
        $detail = LearnerDetail::withoutGlobalScopes()->with(['plan', 'planType'])
            ->where('learner_id', $learner->id)->orderByDesc('status')->orderByDesc('id')->first();

        $dob = null;
        $age = null;
        if (! empty($learner->dob)) {
            try {
                $dob = Carbon::parse($learner->dob);
                $age = $dob->age;
            } catch (\Throwable $e) {
                $dob = null;
            }
        }

        // only the last 4 characters of the ID number go on paper
        $idNo = trim((string) ($learner->id_proof_number ?? ''));
        $idMasked = $idNo === '' ? '' : str_repeat('X', max(0, mb_strlen($idNo) - 4)) . mb_substr($idNo, -4);

        $acceptance = self::acceptance((int) $learner->library_id);

        return [
            'version' => self::VERSION,
            'form_no' => 'DPDP-' . ($learner->learner_no ?: $learner->id),
            'generated_at' => now(),
            'library_name' => $library->library_name ?? '',
            'library_no' => $library->library_no ?? '',
            'library_owner' => $library->library_owner ?? '',
            'branch_name' => $branch ? ($branch->display_name ?: $branch->name) : '',
            'branch_address' => $branch->library_address ?? '',
            'branch_logo' => receiptTemplateLogoPath($branch->library_logo ?? ''),
            'contact_mobile' => ($branch->mobile ?? '') ?: ($library->library_mobile ?? ''),
            'contact_email' => ($branch->email ?? '') ?: ($library->email ?? ''),
            'learner_name' => $learner->name ?? '',
            'learner_no' => $learner->learner_no ?? '',
            'mobile' => $learner->mobile ?? '',
            'alternate_mobile' => $learner->alternate_mobile ?? '',
            'email' => $learner->email ?? '',
            'dob' => $dob ? $dob->format('d M Y') : '',
            'age' => $age,
            // under 18, or no birthday on record: print the parent / guardian block
            'needs_guardian' => $age === null || $age < 18,
            'is_minor' => $age !== null && $age < 18,
            'father_name' => $learner->father_name ?? '',
            'address' => $learner->address ?? '',
            'id_proof_name' => [1 => 'Aadhaar Card', 2 => 'Driving Licence', 3 => 'Other', 4 => 'PAN Card', 5 => 'Voter ID'][(int) ($learner->id_proof_name ?? 0)] ?? '',
            'id_proof_masked' => $idMasked,
            'has_photo' => ! empty($learner->profile_picture),
            'seat_no' => $detail ? receiptSeatDisplay($detail->seat_no) : '',
            'plan' => $detail ? trim((optional($detail->plan)->name ?? '') . ' · ' . (optional($detail->planType)->name ?? ''), ' ·') : '',
            'joined' => optional($learner->created_at)->format('d M Y'),
            'accepted_by' => $acceptance->accepted_name ?? '',
        ];
    }
}
