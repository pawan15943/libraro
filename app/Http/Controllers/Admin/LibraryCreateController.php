<?php

namespace App\Http\Controllers\Admin;

use App\Actions\RegisterLibrary;
use App\Http\Controllers\Controller;
use App\Models\Library;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Admin > Libraries > Add library.
 *
 * Uses the same RegisterLibrary action as public sign-up (slug, email OTP, referral code, LibraryRegistered
 * event that mails the OTP), so the new library is exactly like a self-registered one. Differences, admin only:
 * - the admin does not type a password: a strong one is generated and shown once on the library hub;
 * - only the fields the libraries table has (address and owner contact live on the branch);
 * - after saving, the admin lands on the new library's hub. The owner verifies the email with the OTP
 *   (the hub's "Send verification mail" can resend it).
 * The public /library/store route is not touched.
 */
class LibraryCreateController extends Controller
{
    public function create()
    {
        return view('administrator.libraries.create');
    }

    public function store(Request $request, RegisterLibrary $action)
    {
        $request->merge([
            'library_name' => trim(preg_replace('/\s+/', ' ', (string) $request->input('library_name'))),
            'email' => strtolower(trim((string) $request->input('email'))),
            'library_mobile' => preg_replace('/\D/', '', (string) $request->input('library_mobile')),
            'library_owner' => trim((string) $request->input('library_owner')) ?: null,
            'referral_code' => strtoupper(trim((string) $request->input('referral_code'))) ?: null,
        ]);

        $v = Validator::make($request->all(), [
            'library_name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', function ($attribute, $value, $fail) {
                $existing = \Illuminate\Support\Facades\DB::table('libraries')->where('email', $value)->first(['id', 'deleted_at', 'email_verified_at']);
                if ($existing) {
                    $fail($existing->deleted_at
                        ? 'A deleted library uses this email. Restore it from the libraries list instead.'
                        : ($existing->email_verified_at ? 'A library with this email already exists.' : 'This email is already registered and waiting for email verification.'));
                }
            }],
            'library_mobile' => ['required', 'digits:10'],
            'library_owner' => ['nullable', 'string', 'max:50'],
            'referral_code' => ['nullable', 'string', 'max:100'],
        ], [
            'library_name.required' => 'Enter the library name.',
            'email.required' => 'Enter the login email.',
            'email.email' => 'Enter a valid email address.',
            'library_mobile.required' => 'Enter the mobile number.',
            'library_mobile.digits' => 'The mobile number must be 10 digits.',
        ]);
        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }

        $password = $this->password();
        $data = $v->validated();
        $data['password'] = $password;
        $data['referral_type'] = 'code';
        if (empty($data['referral_code'])) {
            unset($data['referral_code']);
        }

        // sign-up hides a mail failure on purpose, so check here whether the code really went out
        $mailed = false;
        Event::listen(MessageSent::class, function () use (&$mailed) {
            $mailed = true;
        });

        try {
            $library = $action->handle($data);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'The library could not be created. Nothing was saved; please try again.');
        }

        $library->refresh();

        return redirect()->route('library.show', $library->id)
            ->with($mailed ? 'success' : 'warning', $mailed
                ? mb_strtoupper($library->library_name) . " created. A verification code was emailed to {$library->email}."
                : mb_strtoupper($library->library_name) . " created, but the verification mail could not be sent. OTP: {$library->email_otp}")
            ->with('new_library_password', ['id' => $library->id, 'email' => $library->email, 'password' => $password]);
    }

    /** 12 characters with upper, lower, digit and symbol (meets the sign-up password rule), no look-alike characters */
    private function password(): string
    {
        $sets = ['ABCDEFGHJKMNPQRSTUVWXYZ', 'abcdefghjkmnpqrstuvwxyz', '23456789', '@#$%&*!?'];
        $chars = array_map(fn ($s) => $s[random_int(0, strlen($s) - 1)], $sets);
        $all = implode('', $sets);
        while (count($chars) < 12) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}
