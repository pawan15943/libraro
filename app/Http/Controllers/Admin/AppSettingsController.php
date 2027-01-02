<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AppSettingsSchema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Admin > App Management > App settings (library app + learner app).
 *
 * Values are saved in app_settings and the apps' API reads them through App\Support\AppSettings,
 * so a save is live at once. Until a field is saved the API sends its server default.
 * Sample CSVs are files at fixed URLs; the old file is kept as a backup when one is replaced.
 */
class AppSettingsController extends Controller
{
    public function index(Request $request)
    {
        $app = array_key_exists($request->query('app'), AppSettingsSchema::APPS) ? $request->query('app') : 'library';
        $groups = AppSettingsSchema::groups($app);
        $stored = DB::table('app_settings')->where('app', $app)->get()->keyBy('key');

        $values = [];
        foreach (AppSettingsSchema::fields($app) as $key => $field) {
            $values[$key] = isset($stored[$key]) ? AppSettingsSchema::decode($field, $stored[$key]->value) : $field['default'];
        }
        $savedAt = $stored->max('updated_at');

        $samples = collect(AppSettingsSchema::SAMPLES)->map(function ($label, $name) {
            $path = public_path('sample/' . $name);
            $exists = File::exists($path);

            return [
                'name' => $name,
                'label' => $label,
                'exists' => $exists,
                'size' => $exists ? File::size($path) : 0,
                'updated' => $exists ? \Carbon\Carbon::createFromTimestamp(File::lastModified($path)) : null,
                'header' => $exists ? $this->headerOf($path) : null,
                'url' => asset('public/sample/' . $name),
            ];
        });

        return view('administrator.app.settings', compact('app', 'groups', 'values', 'stored', 'savedAt', 'samples'));
    }

    public function update(Request $request, string $app)
    {
        abort_unless(array_key_exists($app, AppSettingsSchema::APPS), 404);
        $fields = AppSettingsSchema::fields($app);

        // rows fields: drop rows left completely empty, every other cell is required
        foreach ($fields as $key => $field) {
            if ($field['type'] === 'rows') {
                $rows = collect($request->input($key))->filter(fn ($row) => is_array($row) && collect($row)->contains(fn ($v) => filled($v)));
                $request->merge([$key => $rows->values()->all()]);
            }
        }

        $rules = [];
        $messages = [];
        foreach ($fields as $key => $field) {
            $rules[$key] = match ($field['type']) {
                'version' => ['required', 'string', 'max:20', 'regex:/^\d+(\.\d+){0,3}$/'],
                'url' => ['nullable', 'url', 'max:255'],
                'bool' => ['nullable', 'in:0,1'],
                'list' => ['nullable', 'string', 'max:1000'],
                'text' => ['nullable', 'string', 'max:2000'],
                'rows' => ['nullable', 'array', 'max:100'],
                default => ['nullable', 'string', 'max:255'],
            };
            foreach ($field['columns'] ?? [] as $col => $colLabel) {
                $rules["{$key}.*.{$col}"] = ['required', 'string', 'max:1000'];
                $messages["{$key}.*.{$col}.required"] = "{$field['label']}, row :position: fill in {$colLabel}, or clear the whole row.";
                $messages["{$key}.*.{$col}.max"] = "{$field['label']}, row :position: {$colLabel} is too long.";
            }
            if ($field['type'] === 'version') {
                $messages[$key . '.regex'] = $field['label'] . ' must look like 1.2.3';
            }
        }
        $data = $request->validate($rules, $messages, collect($fields)->map(fn ($f) => $f['label'])->all());

        // list fields: one per line, each checked (emails must be emails)
        foreach ($fields as $key => $field) {
            if ($field['type'] !== 'list') {
                continue;
            }
            $items = collect(preg_split('/[\r\n,]+/', (string) ($data[$key] ?? '')))->map(fn ($v) => trim($v))->filter()->unique()->values();
            if (str_contains($key, 'email')) {
                $bad = $items->first(fn ($v) => ! filter_var($v, FILTER_VALIDATE_EMAIL));
                if ($bad) {
                    return back()->withInput()->withErrors([$key => "\"{$bad}\" is not a valid email."]);
                }
            } else {
                $bad = $items->first(fn ($v) => ! preg_match('/^\+?[0-9][0-9\- ]{6,18}$/', $v));
                if ($bad) {
                    return back()->withInput()->withErrors([$key => "\"{$bad}\" is not a valid phone number."]);
                }
            }
            $data[$key] = $items->all();
        }

        $now = now();
        $adminId = Auth::guard('web')->id();
        DB::transaction(function () use ($fields, $data, $app, $now, $adminId) {
            foreach ($fields as $key => $field) {
                $value = match ($field['type']) {
                    'bool' => ! empty($data[$key]) ? '1' : '0',
                    'list' => json_encode(array_values($data[$key] ?? [])),
                    'rows' => json_encode(collect($data[$key] ?? [])->map(fn ($row) => collect($field['columns'])->map(fn ($l, $col) => (string) $row[$col])->all())->values()->all(), JSON_UNESCAPED_UNICODE),
                    default => (string) ($data[$key] ?? ''),
                };
                $row = ['value' => $value, 'updated_by' => $adminId, 'updated_at' => $now];
                $updated = DB::table('app_settings')->where('app', $app)->where('key', $key)->update($row);
                if (! $updated && ! DB::table('app_settings')->where('app', $app)->where('key', $key)->exists()) {
                    DB::table('app_settings')->insert($row + ['app' => $app, 'key' => $key, 'created_at' => $now]);
                }
            }
        });

        return redirect()->route('admin.app.settings', ['app' => $app])->with('success', AppSettingsSchema::APPS[$app] . ' settings saved. The app gets them from now on.');
    }

    /** replace a sample CSV the library app downloads; the same columns are required so imports keep working */
    public function replaceSample(Request $request, string $name)
    {
        abort_unless(array_key_exists($name, AppSettingsSchema::SAMPLES), 404);

        // errors come back as a toast: the upload is a small form inside a card, not a field page
        $v = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'sample' => ['required', 'file', 'max:2048', 'mimes:csv,txt'],
        ], [
            'sample.required' => 'Choose a CSV file.',
            'sample.uploaded' => 'The file could not be uploaded. Try again.',
            'sample.mimes' => 'The file must be a .csv file.',
            'sample.max' => 'The file must be 2 MB or smaller.',
        ]);
        if ($v->fails()) {
            return back()->with('error', $v->errors()->first());
        }

        $file = $request->file('sample');
        if (strtolower($file->getClientOriginalExtension()) !== 'csv') {
            return back()->with('error', 'The file must be a .csv file.');
        }

        $target = public_path('sample/' . $name);
        $newHeader = $this->headerOf($file->getRealPath());
        if (! $newHeader) {
            return back()->with('error', 'The file is empty. Upload a CSV with a header row.');
        }
        $exists = File::exists($target);
        if ($exists) {
            $oldHeader = $this->headerOf($target);
            if ($oldHeader && $this->normal($oldHeader) !== $this->normal($newHeader)) {
                return back()->with('error', "The columns of the new {$name} do not match the current file (" . implode(', ', $oldHeader) . '). Imports read these columns, so keep the same header row.');
            }
        }
        if (! is_writable($exists ? $target : public_path('sample'))) {
            return back()->with('error', "The server cannot write public/sample/{$name} (folder permission). Nothing was changed; ask the server admin to make public/sample writable.");
        }

        try {
            if ($exists) {
                $backupDir = storage_path('app/sample-backups');
                File::ensureDirectoryExists($backupDir);
                File::copy($target, $backupDir . '/' . pathinfo($name, PATHINFO_FILENAME) . '-' . now()->format('Ymd-His') . '.csv');
            }
            if (! File::copy($file->getRealPath(), $target)) {
                throw new \RuntimeException("copy to {$target} failed");
            }
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', "{$name} could not be saved on the server. The current file was not changed.");
        }

        return redirect()->route('admin.app.settings', ['app' => 'library'])->with('success', "{$name} replaced. The library app downloads the new file now.");
    }

    private function headerOf(string $path): ?array
    {
        $h = @fopen($path, 'r');
        if (! $h) {
            return null;
        }
        $row = fgetcsv($h);
        fclose($h);
        if (! $row || (count($row) === 1 && trim((string) $row[0]) === '')) {
            return null;
        }
        $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);

        return array_map(fn ($c) => trim((string) $c), $row);
    }

    private function normal(array $header): array
    {
        return array_map(fn ($c) => strtolower(preg_replace('/\s+/', ' ', $c)), $header);
    }
}
