<?php

namespace App\Http\Controllers;

use App\Models\Learner;
use App\Services\DpdpService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * DPDP Act (docs/DPDP.md): the data-protection page the library owner accepts, and the pre-filled consent
 * form per learner that the library prints, gets signed and keeps.
 */
class DpdpController extends Controller
{
    /** Settings → Data protection: what the Act asks of the library, and the owner's acceptance. */
    public function index()
    {
        $library = getLibrary();

        return view('dpdp.index', [
            'acceptance' => DpdpService::acceptance(),
            'version' => DpdpService::VERSION,
            'canAccept' => Auth::guard('library')->check(),
            'ready' => DpdpService::ready(),
            'ownerName' => $library->library_owner ?? '',
            'libraryName' => $library->library_name ?? '',
        ]);
    }

    /** The owner accepts the current version (checkbox + their name). Staff cannot accept for the library. */
    public function accept(Request $request)
    {
        abort_unless(Auth::guard('library')->check(), 403);
        if (! DpdpService::ready()) {
            return back()->with('error', __('Data protection is not set up yet. Please try again later.'));
        }

        $request->validate([
            'agree' => 'accepted',
            'accepted_name' => 'required|string|min:2|max:150',
        ], [
            'agree.accepted' => __('Tick the box to confirm you have read and agree to these terms.'),
            'accepted_name.required' => __('Enter your full name.'),
        ]);

        if (! DpdpService::accepted()) {
            DpdpService::accept((int) getLibraryId(), (string) $request->input('accepted_name'), 'owner', $request->ip(), (string) $request->userAgent());
        }

        return redirect()->route('dpdp.index')->with('success', __('Thank you. Data protection terms accepted.'));
    }

    /** Pre-filled consent form (PDF) of one learner of this library, to print and get signed. */
    public function consentForm($learnerId)
    {
        $learner = Learner::withTrashed()->where('library_id', getLibraryId())->find($learnerId);
        abort_unless($learner, 404);

        if (! DpdpService::accepted()) {
            return redirect()->route('dpdp.index')->with('error', __('Accept the data protection terms first, then download consent forms.'));
        }

        $data = DpdpService::consentPayload($learner);
        $file = 'consent-form-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($learner->learner_no ?: $learner->id)) . '.pdf';

        return Pdf::loadView('dpdp.consent-form', $data)->setPaper('a4')->download($file);
    }
}
