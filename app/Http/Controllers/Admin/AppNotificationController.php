<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Notifications\CustomNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Admin > App Management > Notifications for library owners, learners or the public website banner.
 * They show in the apps and on the web (library panel banner/bell/list, learner portal bell, libraro.in ticker, admin bell).
 *
 * Same table, same row shape and same `data` JSON keys as before (notification_type, title, description,
 * link, image, guard), so the apps' API reads them exactly as it always has. What is new is admin-only:
 * - audience: everyone or chosen libraries (learners: of chosen libraries); deleted accounts are skipped
 * - after sending, the audience is fixed; edit changes the content, dates and status of the whole batch
 * - image: upload (saved under public/upload/notifications, stored as a full URL) or paste a URL
 * - the list shows admin batches only (rows with a batch_id); system notifications (orders) are left out
 */
class AppNotificationController extends Controller
{
    public const TYPES = [
        'important' => ['Important', 'triangle-alert', 'red'],
        'offers' => ['Offer', 'sparkles', 'teal'],
        'wishes' => ['Wishes', 'party-popper', 'amber'],
        'maintenance' => ['Maintenance', 'settings', 'navy'],
    ];

    /** guard => [label, icon, where it shows] (read from the existing app API and web views; nothing there is changed) */
    public const AUDIENCES = [
        'library' => ['Library owners', 'building-2', ['Library app', 'Library web panel: top banner, bell and Notifications page']],
        'learner' => ['Learners', 'users', ['Learner app', 'Learner web portal: bell']],
        'web' => ['Website banner', 'globe', ['libraro.in: ticker at the top for every visitor', 'Admin panel bell']],
    ];

    private const UPLOAD_DIR = 'upload/notifications';

    public function index()
    {
        $batches = DB::table('notifications')->whereNotNull('batch_id')
            ->select(
                'batch_id',
                DB::raw('MIN(guard) AS guard'),
                DB::raw('MIN(data) AS data'),
                DB::raw('MIN(status) AS status'),
                DB::raw('MIN(start_date) AS start_date'),
                DB::raw('MAX(end_date) AS end_date'),
                DB::raw('COUNT(*) AS total_recipients'),
                DB::raw('COUNT(read_at) AS read_count'),
                DB::raw('MIN(created_at) AS created_at')
            )
            ->groupBy('batch_id')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($b) {
                $b->payload = json_decode((string) $b->data, true) ?: [];
                $b->state = $this->stateOf($b);

                return $b;
            });

        $audienceTotals = $this->audienceTotals();

        return view('administrator.app.notifications.index', compact('batches', 'audienceTotals'));
    }

    public function create()
    {
        return view('administrator.app.notifications.form', [
            'batch' => null,
            'payload' => [],
            'libraries' => $this->libraryOptions(),
            'audienceTotals' => $this->audienceTotals(),
            'recipients' => null,
        ]);
    }

    public function edit($id = null)
    {
        $batch = $id ? $this->batchSummary((int) $id) : null;
        if (! $batch) {
            return redirect()->route('admin.notifications.index')->with('error', 'Notification not found.');
        }

        return view('administrator.app.notifications.form', [
            'batch' => $batch,
            'payload' => json_decode((string) $batch->data, true) ?: [],
            'libraries' => collect(),
            'audienceTotals' => $this->audienceTotals(),
            'recipients' => $this->recipientsOf($batch),
        ]);
    }

    public function send(Request $request)
    {
        $request->validate([
            'end_date' => ['required', 'date', 'after_or_equal:start_date', 'after_or_equal:today'], // already over = nobody would see it
        ] + $this->contentRules() + [
            'guard' => ['required', Rule::in(array_keys(self::AUDIENCES))],
            'scope' => ['required', 'in:all,selected'],
            'library_ids' => ['nullable', 'array'],
            'library_ids.*' => ['integer'],
        ], $this->messages());

        $libraryIds = collect($request->input('library_ids', []))->map(fn ($v) => (int) $v)->filter()->unique()->values();
        if ($request->guard !== 'web' && $request->scope === 'selected' && $libraryIds->isEmpty()) {
            return back()->withInput()->withErrors(['library_ids' => 'Choose at least one library.']);
        }

        [$type, $ids] = $this->recipientIds($request->guard, $request->guard !== 'web' && $request->scope === 'selected' ? $libraryIds : null);
        if ($ids->isEmpty()) {
            return back()->withInput()->withErrors(['library_ids' => 'Nobody matches this audience (the chosen libraries have no learners).']);
        }

        $image = $this->imageUrl($request);
        if ($image === false) {
            return back()->withInput()->with('error', 'The image could not be saved on the server. Nothing was sent.');
        }

        $batchId = $this->newBatchId();
        $data = json_encode($this->payload($request, $image));
        $now = now();

        DB::transaction(function () use ($ids, $type, $data, $request, $batchId, $now) {
            foreach ($ids->chunk(500) as $chunk) {
                DB::table('notifications')->insert($chunk->map(fn ($id) => [
                    'id' => Str::uuid()->toString(),
                    'type' => CustomNotification::class,
                    'notifiable_type' => $type,
                    'notifiable_id' => $id,
                    'data' => $data,
                    'guard' => $request->guard,
                    'start_date' => $request->start_date,
                    'end_date' => $request->end_date,
                    'status' => (int) $request->status,
                    'batch_id' => $batchId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->values()->all());
            }
        });

        if ($request->guard === 'web') {
            return redirect()->route('admin.notifications.index')->with('success', 'Notification published on the website banner (and the admin bell).');
        }
        $who = number_format($ids->count()) . ' ' . str(strtolower(self::AUDIENCES[$request->guard][0]))->singular()->plural($ids->count());

        return redirect()->route('admin.notifications.index')->with('success', "Notification sent to {$who}.");
    }

    public function update(Request $request)
    {
        $request->validate($this->contentRules() + ['batch_id' => ['required', 'integer']], $this->messages());

        $batch = $this->batchSummary((int) $request->batch_id);
        if (! $batch) {
            return redirect()->route('admin.notifications.index')->with('error', 'Notification not found.');
        }

        $old = json_decode((string) $batch->data, true) ?: [];
        $image = $this->imageUrl($request, $old['image'] ?? null);
        if ($image === false) {
            return back()->withInput()->with('error', 'The image could not be saved on the server. Nothing was changed.');
        }

        $startDate = $request->start_date;
        $endDate = $request->end_date;
        // same rule as before: activating an expired notification without new dates runs it from today for 7 days
        if ((int) $request->status === 1 && $endDate < now()->toDateString()) {
            $startDate = now()->toDateString();
            $endDate = now()->addDays(7)->toDateString();
        }

        $payload = $this->payload($request, $image);
        $payload['guard'] = $batch->guard; // the audience is fixed once sent

        DB::table('notifications')->where('batch_id', $batch->batch_id)->update([
            'data' => json_encode($payload),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => (int) $request->status,
            'updated_at' => now(),
        ]);

        if (($old['image'] ?? null) && $old['image'] !== $image) {
            $this->deleteUploaded($old['image']);
        }

        $note = $startDate !== $request->start_date ? ' It was expired, so it now runs from today for 7 days.' : '';

        return redirect()->route('admin.notifications.index')->with('success', 'Notification updated.' . $note);
    }

    public function destroy($batchId)
    {
        $batch = $this->batchSummary((int) $batchId);
        if (! $batch) {
            return redirect()->route('admin.notifications.index')->with('error', 'Notification not found.');
        }
        $payload = json_decode((string) $batch->data, true) ?: [];
        DB::table('notifications')->where('batch_id', $batch->batch_id)->delete();
        if (! empty($payload['image'])) {
            $this->deleteUploaded($payload['image']);
        }

        return redirect()->route('admin.notifications.index')->with('success', 'Notification deleted for all ' . number_format($batch->total_recipients) . ' recipients.');
    }

    /* ---------------- helpers ---------------- */

    private function contentRules(): array
    {
        return [
            'notification_type' => ['required', Rule::in(array_keys(self::TYPES))],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'link' => ['nullable', 'url', 'max:500'],
            'image' => ['nullable', 'url', 'max:500'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:0,1'],
        ];
    }

    private function messages(): array
    {
        return [
            'notification_type.required' => 'Choose the notification type.',
            'title.required' => 'Enter a title.',
            'description.required' => 'Enter the message.',
            'image_file.max' => 'The image must be 2 MB or smaller.',
            'image_file.image' => 'Choose a JPG, PNG or WEBP image.',
            'end_date.after_or_equal' => 'The end date must be today or later, and not before the start date.',
            'start_date.required' => 'Choose the start date.',
            'end_date.required' => 'Choose the end date.',
        ];
    }

    /** the same data keys the apps read */
    private function payload(Request $request, ?string $image): array
    {
        return [
            'notification_type' => $request->notification_type,
            'title' => $request->title,
            'description' => $request->description,
            'link' => $request->link,
            'image' => $image,
            'guard' => $request->guard,
        ];
    }

    /** @return string|null|false URL to store, null for none, false when an upload could not be saved */
    private function imageUrl(Request $request, ?string $current = null)
    {
        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $name = now()->format('YmdHis') . '-' . Str::lower(Str::random(8)) . '.' . strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
            try {
                File::ensureDirectoryExists(public_path(self::UPLOAD_DIR));
                $file->move(public_path(self::UPLOAD_DIR), $name);
            } catch (\Throwable $e) {
                report($e);

                return false;
            }

            return asset('public/' . self::UPLOAD_DIR . '/' . $name);
        }

        if ($request->boolean('remove_image')) {
            return null;
        }

        return $request->filled('image') ? (string) $request->input('image') : ($request->has('image') ? null : $current);
    }

    /** remove a file this page uploaded, once no batch uses it */
    private function deleteUploaded(string $url): void
    {
        $marker = '/public/' . self::UPLOAD_DIR . '/';
        $pos = strpos($url, $marker);
        if ($pos === false || DB::table('notifications')->where('data', 'like', '%' . addcslashes(basename($url), '%_') . '%')->exists()) {
            return;
        }
        File::delete(public_path(self::UPLOAD_DIR . '/' . basename(substr($url, $pos + strlen($marker)))));
    }

    /** @return array{0:string,1:\Illuminate\Support\Collection<int,int>} notifiable_type + ids */
    private function recipientIds(string $guard, $libraryIds): array
    {
        return match ($guard) {
            'library' => [\App\Models\Library::class, DB::table('libraries')->whereNull('deleted_at')
                ->when($libraryIds, fn ($q) => $q->whereIn('id', $libraryIds))->orderBy('id')->pluck('id')],
            'learner' => [\App\Models\Learner::class, DB::table('learners')->whereNull('deleted_at')
                ->when($libraryIds, fn ($q) => $q->whereIn('library_id', $libraryIds))->orderBy('id')->pluck('id')],
            'web' => [\App\Models\User::class, DB::table('users')->orderBy('id')->pluck('id')],
        };
    }

    private function newBatchId(): int
    {
        do {
            $id = random_int(100000, 999999);
        } while (DB::table('notifications')->where('batch_id', $id)->exists());

        return $id;
    }

    private function batchSummary(int $batchId)
    {
        if ($batchId <= 0) {
            return null;
        }
        $b = DB::table('notifications')->where('batch_id', $batchId)
            ->select('batch_id', DB::raw('MIN(guard) AS guard'), DB::raw('MIN(data) AS data'), DB::raw('MIN(status) AS status'),
                DB::raw('MIN(start_date) AS start_date'), DB::raw('MAX(end_date) AS end_date'), DB::raw('COUNT(*) AS total_recipients'),
                DB::raw('COUNT(read_at) AS read_count'), DB::raw('MIN(created_at) AS created_at'))
            ->groupBy('batch_id')->first();
        if ($b) {
            $b->state = $this->stateOf($b);
        }

        return $b;
    }

    /** who a sent batch went to, for the edit page */
    private function recipientsOf($batch): array
    {
        $total = $this->audienceTotals()[$batch->guard] ?? 0;
        $libs = collect();
        if ($batch->guard === 'library') {
            $libs = DB::table('notifications AS n')->join('libraries AS l', 'l.id', '=', 'n.notifiable_id')
                ->where('n.batch_id', $batch->batch_id)->orderBy('l.library_name')->limit(60)
                ->get(['l.library_name AS name', DB::raw('NULL AS n')]);
        } elseif ($batch->guard === 'learner') {
            $libs = DB::table('notifications AS n')->join('learners AS s', 's.id', '=', 'n.notifiable_id')
                ->leftJoin('libraries AS l', 'l.id', '=', 's.library_id')
                ->where('n.batch_id', $batch->batch_id)
                ->groupBy('s.library_id', 'l.library_name')->orderByDesc(DB::raw('COUNT(*)'))->limit(60)
                ->get([DB::raw("COALESCE(l.library_name, 'Unknown library') AS name"), DB::raw('COUNT(*) AS n')]);
        }

        return ['total' => (int) $batch->total_recipients, 'everyone' => (int) $batch->total_recipients >= $total, 'libraries' => $libs];
    }

    private function libraryOptions()
    {
        $learners = DB::table('learners')->whereNull('deleted_at')->select('library_id', DB::raw('COUNT(*) AS n'))
            ->groupBy('library_id')->pluck('n', 'library_id');

        return DB::table('libraries')->whereNull('deleted_at')->orderBy('library_name')
            ->get(['id', 'library_name', 'email', 'library_mobile', 'is_paid'])
            ->map(fn ($l) => (object) [
                'id' => $l->id,
                'name' => $l->library_name ?: 'Library #' . $l->id,
                'meta' => implode(' · ', array_filter([\App\Support\LibraryContact::email($l->email), \App\Support\LibraryContact::mobile($l->library_mobile)])),
                'learners' => (int) ($learners[$l->id] ?? 0),
                'paid' => (bool) $l->is_paid,
            ]);
    }

    private function audienceTotals(): array
    {
        return [
            'library' => DB::table('libraries')->whereNull('deleted_at')->count(),
            'learner' => DB::table('learners')->whereNull('deleted_at')->count(),
            'web' => DB::table('users')->count(),
        ];
    }

    /** Live / Scheduled / Ended / Off */
    private function stateOf($b): string
    {
        $today = now()->toDateString();
        if (! (int) $b->status) {
            return 'off';
        }
        if ($b->start_date > $today) {
            return 'scheduled';
        }
        if ($b->end_date < $today) {
            return 'ended';
        }

        return 'live';
    }
}
