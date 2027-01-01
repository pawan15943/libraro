<?php

namespace App\Services\Admin;

use App\Support\LibraryContact;
use App\Models\Library;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Admin panel: renewal reminders to library owners. Nothing is sent on its own — an admin opens the
 * drawer, checks the text and sends it by WhatsApp (wa.me, from the admin's own phone) or e-mail.
 * Only `library_renewal_reminders` is written.
 */
class RenewalReminderService
{
    /** A reminder can be sent from this many days before the plan ends, and any time after it ended. */
    public const WINDOW_DAYS = 10;

    private const TABLE = 'library_renewal_reminders';

    public static function isDue(?int $daysLeft): bool
    {
        return $daysLeft !== null && $daysLeft <= self::WINDOW_DAYS;
    }

    /** Last day of the library's paid plans (a renewal paid in advance counts), or null if it never paid. */
    public function planEnd(int $libraryId): ?Carbon
    {
        $end = DB::table('library_transactions')->where('library_id', $libraryId)->where('is_paid', 1)
            ->whereNull('deleted_at')->max('end_date');

        return $end ? Carbon::parse($end)->startOfDay() : null;
    }

    /** Everything the drawer shows. */
    public function payload(Library $library): array
    {
        $end = $this->planEnd($library->id);
        $days = $end ? (int) today()->diffInDays($end, false) : null;
        $plan = DB::table('subscriptions')->where('id', $library->library_type)->value('name');

        return [
            'name' => mb_strtoupper((string) $library->library_name),
            'plan' => $plan,
            'end' => $end?->format('d M Y'),
            'days' => $days,
            'due' => self::isDue($days),
            'mobile' => LibraryContact::mobile($this->mobile($library)),
            'email' => filter_var($library->email, FILTER_VALIDATE_EMAIL) ? LibraryContact::email($library->email) : null,
            'message' => $end ? $this->message($library, $plan, $end, $days) : '',
            'history' => $this->history($library->id),
        ];
    }

    /** *stars* are bold in WhatsApp; the e-mail turns them into bold too. */
    private function message(Library $library, ?string $plan, Carbon $end, int $days): string
    {
        $name = mb_strtoupper(trim((string) $library->library_name)) ?: 'LIBRARY OWNER';
        $plan = $plan ? "{$plan} plan" : 'plan';
        $plan = str_ireplace('plan plan', 'plan', $plan);
        $date = $end->format('d M Y');

        $line = match (true) {
            $days < 0 => "Your Libraro *{$plan}* ended on *{$date}*.",
            $days === 0 => "Your Libraro *{$plan}* ends *today* ({$date}).",
            default => "Your Libraro *{$plan}* ends on *{$date}* ({$days} ".($days === 1 ? 'day' : 'days').' left).',
        };
        $ask = $days < 0
            ? 'Renew now to start using your library panel again:'
            : 'Please renew before this date to keep using your library panel without a break:';

        return "Dear *{$name}*,\n\n{$line}\n\n{$ask}\n".route('login.library')
            ."\n\nNeed help with the renewal? Just reply to this message.\n— Team Libraro";
    }

    private function mobile(Library $library): ?string
    {
        $digits = substr(preg_replace('/\D+/', '', (string) $library->library_mobile), -10);

        return preg_match('/^[6-9]\d{9}$/', $digits) ? $digits : null;
    }

    public function sendMail(Library $library, string $message): bool
    {
        $end = $this->planEnd($library->id);
        $subject = $end && $end->lt(today())
            ? 'Your Libraro plan has ended — renew to continue'
            : 'Your Libraro plan ends on '.$end?->format('d M Y');

        try {
            Mail::send('email.renewal-reminder', ['body' => $message, 'loginUrl' => route('login.library')], function ($m) use ($library, $subject) {
                $m->to($library->email, $library->library_name)->subject($subject);
            });

            return true;
        } catch (\Throwable $e) {
            Log::error('Admin: renewal reminder mail failed', ['library_id' => $library->id, 'message' => $e->getMessage()]);

            return false;
        }
    }

    public function log(Library $library, int $userId, string $channel, string $message): void
    {
        if (! $this->ready()) {
            return;
        }
        DB::table(self::TABLE)->insert([
            'library_id' => $library->id,
            'user_id' => $userId,
            'channel' => $channel,
            'plan_end' => $this->planEnd($library->id)?->toDateString(),
            'message' => $message,
            'created_at' => now(),
        ]);
    }

    /** @return array<int, array{channel:string, when:string, by:string}> newest first */
    private function history(int $libraryId): array
    {
        if (! $this->ready()) {
            return [];
        }

        return DB::table(self::TABLE.' as r')->leftJoin('users as u', 'u.id', '=', 'r.user_id')
            ->where('r.library_id', $libraryId)->orderByDesc('r.id')->limit(5)
            ->get(['r.channel', 'r.created_at', 'u.name'])
            ->map(fn ($r) => [
                'channel' => $r->channel === 'email' ? 'E-mail' : 'WhatsApp',
                'when' => Carbon::parse($r->created_at)->format('d M Y, h:i A'),
                'by' => $r->name ?: 'Removed user',
            ])->all();
    }

    /** library_id => "today" / "2d ago" of the last reminder, for the lists. */
    public function lastSent(iterable $libraryIds): Collection
    {
        $ids = collect($libraryIds)->filter()->values();
        if ($ids->isEmpty() || ! $this->ready()) {
            return collect();
        }

        return DB::table(self::TABLE)->whereIn('library_id', $ids)
            ->groupBy('library_id')->selectRaw('library_id, MAX(created_at) AS at')->pluck('at', 'library_id')
            ->map(function ($at) {
                $d = Carbon::parse($at)->startOfDay()->diffInDays(today());

                return $d === 0 ? 'today' : $d.'d ago';
            });
    }

    /** The code may reach the server before the SQL: then reminders still go out, they are just not logged. */
    private function ready(): bool
    {
        static $ok;

        return $ok ??= Schema::hasTable(self::TABLE);
    }
}
