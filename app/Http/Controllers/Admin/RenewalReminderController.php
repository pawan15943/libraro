<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Library;
use App\Services\Admin\RenewalReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Renewal reminder drawer of the admin panel (Libraries list, library page, dashboard). */
class RenewalReminderController extends Controller
{
    public function __construct(private RenewalReminderService $reminders)
    {
    }

    public function show(int $id): JsonResponse
    {
        return response()->json($this->reminders->payload(Library::findOrFail($id)));
    }

    /** E-mail: sent here. WhatsApp: already opened in the browser, this only records it. */
    public function send(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'channel' => ['required', 'in:whatsapp,email'],
            'message' => ['required', 'string', 'max:2000'],
        ]);
        $library = Library::findOrFail($id);
        $info = $this->reminders->payload($library);

        if ($data['channel'] === 'whatsapp' && ! \App\Support\LibraryContact::seesMobile()) {
            return response()->json(['message' => 'Only a super admin can send on WhatsApp. Use e-mail.'], 403);
        }
        if (! $info['due']) {
            return response()->json(['message' => 'This plan is not ending soon, so no reminder is needed.'], 422);
        }
        if ($data['channel'] === 'email') {
            if (! $info['email']) {
                return response()->json(['message' => 'This library has no valid e-mail address.'], 422);
            }
            if (! $this->reminders->sendMail($library, $data['message'])) {
                return response()->json(['message' => 'The e-mail could not be sent. Please try again later.'], 502);
            }
        }
        $this->reminders->log($library, (int) auth('web')->id(), $data['channel'], $data['message']);

        return response()->json(['message' => $data['channel'] === 'email' ? "Reminder e-mailed to {$info['email']}." : 'WhatsApp opened. Press send there.']);
    }
}
