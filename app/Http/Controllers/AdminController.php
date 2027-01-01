<?php

namespace App\Http\Controllers;

use App\Models\DemoRequest;
use App\Models\Inquiry;
use App\Models\Library;
use App\Models\LibraryTransaction;
use App\Models\Subscription;
use Illuminate\Http\Request;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class AdminController extends Controller
{
     public function index(Request $request)
    {
        // withTrashed: the list's "Deleted" filter needs soft-deleted libraries (hidden by default in the view) for Restore
        $query = Library::withTrashed()->leftJoin('library_transactions', 'libraries.id', '=', 'library_transactions.library_id')
           
            ->select(
                'libraries.id', 
                'libraries.library_type', 
                'libraries.status', 
                'libraries.library_name', 
                'libraries.library_mobile', 
                'libraries.email',
                'libraries.email_otp',
                'libraries.referral_code',
                'libraries.is_app_verified',
                'libraries.app_verification_code',
                'libraries.email_verified_at',
                'libraries.library_owner',
                'libraries.created_at',
                'libraries.deleted_at',
                // the latest PAID transaction; an abandoned online attempt (unpaid) must not hide it
                DB::raw('COALESCE(MAX(CASE WHEN library_transactions.is_paid = 1 THEN library_transactions.id END), MAX(library_transactions.id)) as latest_transaction_id')
            )
            ->groupBy(
                'libraries.id', 
                'libraries.library_type', 
                'libraries.status', 
                'libraries.library_name', 
                'libraries.library_mobile', 
                'libraries.email',
                'libraries.email_otp',
                'libraries.referral_code',
                'libraries.is_app_verified',
                'libraries.app_verification_code',
                'libraries.email_verified_at',
                'libraries.library_owner',
                'libraries.created_at',
                'libraries.deleted_at'
            )->orderByDesc('libraries.id');
    
          


        // Filter by Plan
        if ($request->filled('plan_id')) {
            $query->where('libraries.library_type', $request->plan_id);
        }
    
        // Filter by Payment Status
        if ($request->filled('is_paid')) {
            // paid = has at least one paid transaction (same meaning as the Paid / Unpaid label in the list)
            $paidIds = DB::table('library_transactions')->where('is_paid', 1)->whereNotNull('library_id')->select('library_id');
            (string) $request->is_paid === '1'
                ? $query->whereIn('libraries.id', $paidIds)
                : $query->whereNotIn('libraries.id', $paidIds);
        }
    
        // Filter by Active/Expired
        if ($request->filled('status')) {
            if ($request->status == 'active') {
                $query->where('libraries.status', 1);
            } elseif ($request->status == 'expired') {
                $query->where('libraries.status', 0);
            }
        }
    
        // Search by Name, Mobile, or Email
        if (is_string($request->search) && $request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('libraries.library_name', 'LIKE', "%{$search}%");
                // no guessing of a hidden number or e-mail by searching for parts of it
                if (\App\Support\LibraryContact::seesMobile()) {
                    $q->orWhere('libraries.library_mobile', 'LIKE', "%{$search}%");
                }
                if (\App\Support\LibraryContact::seesEmail()) {
                    $q->orWhere('libraries.email', 'LIKE', "%{$search}%");
                }
            });
        }
        
        $libraries = $query->get();
        $planslibrary = Subscription::get();

        // display data loaded once (instead of 2 queries per row in the view)
        $latestTx = \App\Models\LibraryTransaction::withoutGlobalScopes()
            ->whereIn('id', $libraries->pluck('latest_transaction_id')->filter())
            ->get()->keyBy('id');
        $branchStats = DB::table('branches')->whereNull('deleted_at')
            ->whereIn('library_id', $libraries->pluck('id'))
            ->select('library_id', DB::raw('COUNT(*) AS n'), DB::raw('MIN(id) AS first_id'))->groupBy('library_id')
            ->get()->keyBy('library_id');
        $branchCounts = $branchStats->map(fn ($r) => (int) $r->n);
        $firstBranchIds = $branchStats->map(fn ($r) => (int) $r->first_id); // ⋮ menu: Shifts / Plans links

        return view('administrator.index', compact('libraries', 'planslibrary', 'latestTx', 'branchCounts', 'firstBranchIds'));
    }

    public function selectLibrary($id, Request $request)
    {
        \Log::info("library_id " . $id);
        // Validate and store selected library ID in session
        if (Library::find($id)) {
            $request->session()->put('selected_library_id', $id);
        }

        return redirect()->back()->with('success', 'Library selected successfully!');
    }
    public function contactInqueryGet(){
        $data=Inquiry::get();
        return view('administrator.inquery-list',compact('data'));
    }
    public function demoRequestGet(){
        $data=DemoRequest::get();
        return view('administrator.demo-request-list',compact('data'));
    }

    public function libraryPayment($library_id){
            
            $data = Library::where('id', $library_id)
            ->with('subscription.permissions')  
            ->first();
            $subscriptionPlans=Subscription::pluck('name','id');
            
            return view('administrator.library-payment',compact('subscriptionPlans','library_id'));
    }

    public function libraryPaymentStore(Request $request)
    {
         $request->validate([
            'library_id'        => 'required|integer|exists:libraries,id',
            'library_type'      => 'required|string',
            'payment'           => 'required|in:new,renew,pre,pending',
            'month'             => 'nullable|in:monthly,yearly',
            'amount'            => 'required|numeric|min:0',
            'paid_amount'       => 'required|numeric|min:0',
            'transaction_id'    => 'nullable|string|max:255',
            'transaction_date'  => 'required|date',
        ]);
        $library_id = (int) trim($request->library_id);

        $subscription = $request->library_type;
        Log::info('library_id',['library_id'=>$request->library_id]);
        $library_tra =LibraryTransaction::withoutGlobalScopes()->where('library_id', $request->library_id)->whereNotNull('end_date')
            ->orderBy('id', 'DESC')
            ->first();
        Log::info('NEW payment detected, updating status',['library_tra'=>$library_tra]);
        $status = 1; // Default status
        $month = null;
        $start_date = Carbon::now()->format('Y-m-d'); // Default start date
    
        if ($request->payment == 'new') {
            if ($library_tra &&  Library::withoutGlobalScopes()->where('id', $request->library_id)->where('status',1)->exists()) {
                return redirect()->back()->with('error', 'You can not pay new transaction');
            }
            if ($request->month == 'monthly') {
                $end_date = Carbon::now()->addMonth()->format('Y-m-d');
                $month = 1;
            } elseif ($request->month == 'yearly') {
                $end_date = Carbon::now()->addYear()->format('Y-m-d');
                $month = 12;
            } else {
                $end_date = null;
            }
        }
    
        if ($request->payment == 'renew') {
            if (!$library_tra || !$library_tra->end_date) {
                return redirect()->back()->with('error', 'Please select the right payment.');
            }
           
            if (LibraryTransaction::where('library_id', $library_tra->library_id)
                ->where('status', 1)->exists()) {

                $last = LibraryTransaction::where('library_id', $library_tra->library_id)
                    ->where('status', 1)
                    ->latest()
                    ->first();

                $start = Carbon::parse($last->end_date)->addDay();
            
            } else {
                $start = now();
            
            }
            if ($request->month == 'monthly') {
                $end_date = Carbon::parse($start_date)->addMonth()->format('Y-m-d');
                $month = 1;
            } elseif ($request->month == 'yearly') {
                $end_date = Carbon::parse($start_date)->addYear()->format('Y-m-d');
                $month = 12;
            }
    
            // Set status based on start date
             if ($start->copy()->startOfDay() <= now()->startOfDay()) {
                $status = 1;
            } else {
                $status = 0;
            }
        }
    
        if ($request->payment == 'pre') {
            if (!$library_tra || !$library_tra->end_date) {
                return redirect()->back()->with('error', 'Previous transaction not found.');
            }
            $start_date = Carbon::parse($library_tra->end_date)->addDay()->format('Y-m-d');
    
            if ($request->month == 'monthly') {
                $end_date = Carbon::parse($start_date)->addMonth()->format('Y-m-d');
                $month = 1;
            } elseif ($request->month == 'yearly') {
                $end_date = Carbon::parse($start_date)->addYear()->format('Y-m-d');
                $month = 12;
            }
    
            $status = 0;
        }
    
        if ($request->payment == 'pending') {
            if (!$library_tra) {
                return redirect()->back()->with('error', 'No previous transaction found.');
            }
            $start_date = $library_tra->start_date;
            $end_date = $library_tra->end_date;
            $month = $library_tra->month;
            $status = $library_tra->status;
        }
    
        $data = [
            'library_id' => $request->library_id,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'month' => $month,
            'subscription' => $subscription,
            'transaction_id' => $request->transaction_id,
            'payment_mode' => 2,
            'amount' => $request->amount, // Amount should be passed correctly
            'paid_amount' => $request->paid_amount, // Correct paid amount
            'transaction_date' => $request->transaction_date,
            'is_paid' => 1,
            'status' => $status,
        ];
       
        if ($library_tra && in_array($request->payment, ['pending', 'new'])) {
           Log::info('Updating existing library transaction', ['transaction_id' => $library_tra->id, 'data' => $data]);
            $library_tra->update($data);
        } else {
            Log::info('Creating new library transaction', ['data' => $data]);
            LibraryTransaction::create($data);
        }

        if($start_date==Carbon::now()->format('Y-m-d')){
            $status=1;
        }
    
        if ($request->payment == 'new') {
            Log::info('NEW payment detected, updating status');
            Library::where('id', $request->library_id)->update([
                'library_type' => $subscription,
                'is_paid' => 1,
            ]);
        }

        if ($request->payment == 'renew') {
            Log::info('Renewal payment detected, updating status');
            Library::where('id', $request->library_id)->update([
                'library_type' => $subscription,
                'is_paid' => 1,
                'status' => $status,
            ]);
        }
    
        return redirect()->back()->with('success', 'Library payment updated successfully.');
    }


    public function getSubscriptionFees(Request $request){
     
        if(isset($request->library_type) && isset($request->month) && !empty($request->library_type) && !empty($request->month)){
        
            $data=Subscription::where('id',$request->library_type)->first();
            $feeColumn = [
                'monthly' => 'monthly_fees', '1' => 'monthly_fees', '3' => 'three_monthly_fees', '6' => 'six_monthly_fees',
                'yearly' => 'yearly_fees', '12' => 'yearly_fees', '24' => 'two_yearly_fees',
            ][is_scalar($request->month) ? (string) $request->month : ''] ?? null;
            if (!$data || !$feeColumn) {
                return response()->json(['status' => 'error', 'message' => 'Choose a valid plan and duration.'], 422);
            }
            $amount = (float) $data->{$feeColumn};

            $gst_discount = DB::table('gst_discount')->first(); 

            if ($gst_discount) {
                $gst = $gst_discount->gst ?? 0;       
                $discount = $gst_discount->discount ?? 0; 
            } else {
                $gst = 0;
                $discount = 0;
            }
           
            //First Apply Discount, Then GST
            $discount_amount=$amount*($discount/100);
            $price_after_discount=$amount-$discount_amount;
            $gst_amount=$price_after_discount*($gst/100);
            $final_price=$price_after_discount+$gst_amount;

            return response()->json([
                'status' => 'success',
                'fees' => $amount,
                'gst' => $gst,
                'discount' => $discount,
                'paid_amount' => $final_price,
            ]);
        }

        
    }

    /** Old "upgrade" link: plans are sold and renewed on the library's payment page. */
    public function libraryUpgrade($id = null)
    {
        return $id && Library::whereKey($id)->exists()
            ? redirect()->route('library.payment', $id)
            : redirect()->route('library');
    }

    public function libraryVerify(Request $request)
    {
       
        // the set-up card sends the id (the e-mail may be masked on the page)
        if ($request->filled('library_id')) {
            $request->merge(['email' => Library::whereKey($request->library_id)->value('email')]);
        }
        // Validate the input
        $request->validate([
            'email' => 'required|email',
            'email_otp' => 'required|string',
        ]);

        // at most 5 wrong codes per email in 10 minutes
        $attemptKey = 'admin-library-otp:' . strtolower((string) $request->email);
        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            return redirect()->back()->withErrors(['email_otp' => 'Too many wrong codes. Try again in ' . ceil(RateLimiter::availableIn($attemptKey) / 60) . ' minute(s).']);
        }

        // Find the library by email
        $library = Library::where('email', $request->email)->first();

        if (!$library) {
            return redirect()->back()->withErrors(['email' => 'Library not found']);
        }
        
        // Check if the OTP matches
        if ($library->email_otp && hash_equals((string) $library->email_otp, (string) $request->email_otp)) {
            RateLimiter::clear($attemptKey);
            // Mark email as verified
            $library->email_verified_at = now();
            $library->save();
           
            if ($library && !$library->hasRole('admin', 'library')) {
                // Assign the 'admin' role to the user under the 'library' guard
                $library->assignRole('admin');
            }

            // Redirect to dashboard or wherever you want
            return redirect()->route('library.show', $library->id)->with('success', "{$library->library_name}: email verified.");
        } else {
            RateLimiter::hit($attemptKey, 600);

            return redirect()->back()->withErrors(['email_otp' => 'Invalid OTP. Please try again.']);
        }
    }

    public function generateAppVerificationCode($id, Request $request)
    {
        $library = Library::findOrFail($id);

        // Generate 6 digit code
        $code = (string) rand(100000, 999999);
        $library->app_verification_code = $code;
        $library->save();

        if ($request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'App Verification Code generated successfully.',
                'verification_code' => $code,
                'referral_code' => $library->referral_code
            ]);
        }

        return redirect()->back()->with('success', "Verification Code for {$library->library_name} generated: {$code} (Account Code: {$library->referral_code})");
    }

    public function toggleAppVerification($id, Request $request)
    {
        $library = Library::findOrFail($id);
        $library->is_app_verified = !$library->is_app_verified;

        if ($library->is_app_verified) {
            $library->app_verification_code = null;
        }

        $library->save();

        $statusText = $library->is_app_verified ? 'Verified' : 'Unverified';

        if ($request->wantsJson()) {
            return response()->json([
                'status' => true,
                'is_app_verified' => $library->is_app_verified,
                'message' => "Mobile App status updated to {$statusText}."
            ]);
        }

        return redirect()->back()->with('success', "Mobile App status for {$library->library_name} updated to {$statusText}.");
    }
}
