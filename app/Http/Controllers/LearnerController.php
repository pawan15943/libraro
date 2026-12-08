<?php

namespace App\Http\Controllers;

use App\DTO\LearnerOperationDTO;
use App\Models\Attendance;
use App\Models\Hour;
use App\Models\Learner;
use App\Models\LearnerDetail;
use App\Models\LearnerTransaction;
use App\Models\Plan;
use App\Models\Library;
use App\Models\Blog;
use App\Models\Branch;
use App\Models\PlanPrice;
use App\Models\PlanType;
use App\Models\Seat;
use App\Models\Suggestion;
use App\Models\LearnerFeedback;
use App\Models\Complaint;
use App\Models\Floor;
use App\Models\LearnerTransactionActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use DB;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use App\Services\LearnerService;
use Exception;
use App\Traits\LearnerQueryTrait;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Log;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use App\Http\Controllers\NotificationSentController;
use App\Http\Requests\LearnerOperationRequest;
use App\Http\Requests\StoreLearnerRequest;
use App\Models\Category;
use App\Services\LearnerOperationService;
use App\Services\LibraryService;
use App\Services\PlanService;
use App\Services\LearnerGiftDaysService;
use App\Services\LearnerLifecycleService;
use App\Services\ReceiptService;
use App\Services\LearnerSeatSwapService;
use App\Services\AttendanceService;
use App\Services\SeatAvailabilityService;
use App\Services\ShiftTimingService;
use App\Services\CustomPlanService;
use App\Services\DashboardService;
use App\Helpers\HelperService;


class LearnerController extends Controller
{
    use LearnerQueryTrait;
    protected $learnerService;

    public function __construct(
        LearnerService $learnerService,
        protected LearnerLifecycleService $learnerLifecycleService,
        protected LearnerGiftDaysService $learnerGiftDaysService
    ) {
        $this->learnerService = $learnerService;
    }

    protected function validateCustomer(Request $request, array $additionalRules = [])
    {

        $baseRules = [

            'email' => [
                'nullable',
                'email',
                Rule::unique('learners')->where(function ($query) use ($request) {
                    return $query->where('branch_id', getCurrentBranch());
                }),
            ],
            'name' => 'required',
            'id_proof_file' => 'nullable|file|mimes:jpg,png,jpeg,webp|max:200',
            'profile_picture' => 'nullable|file|mimes:jpg,png,jpeg,webp|max:200',
            'mobile' => 'required|digits:10',
            'dob' => 'nullable|date',
            'father_name' => 'nullable|string|max:255',
            'alternate_mobile' => 'nullable|digits:10',
            'address' => 'nullable|string|max:500',
            'remark' => 'nullable|string|max:1000',
            'exam_id' => 'nullable|exists:exams,id',
            'plan_start_date' => 'nullable|date',
            'plan_id' => 'required',
            'plan_type_id' => 'required',
            'plan_price_id' => 'required|numeric|min:0',

            'discount_amount' => 'nullable|numeric|min:0',
            'locker_amount' => [
                'nullable',
                'required_if:toggleFieldCheckbox,yes',
                'numeric'
            ],

            'locker_no' => [
                'nullable',
                'required_if:toggleFieldCheckbox,yes',
                'numeric'
            ],
            'due_date' => [
                'nullable',
                'date',
                function ($attribute, $value, $fail) use ($request) {
                    $planPrice = (float) $request->input('plan_price_id', 0);
                    $paid = (float) $request->input('paid_amount', 0);
                    $locker = (float) $request->input('locker_amount', 0);
                    $discount = (float) $request->input('discount_amount', 0);

                    $effectivePaid = $planPrice + $locker - $discount;
                    $pending =  $effectivePaid - $paid;

                    if ($pending > 0 && empty($value)) {
                        $fail('Due date is required if there is any pending amount.');
                    }
                }
            ],


        ];


        $rules = array_merge($baseRules, $additionalRules);

        return Validator::make($request->all(), $rules);
    }

    public function dataUpdate()
    {
        $today = Carbon::today();
        $futureCheckDate = $today->copy()->addDays(5);
        $extend_day = getExtendDays();
        // ---- Case 1: Renewed Learners ----
        $renewedLearners = LearnerDetail::select('learner_id')
            ->groupBy('learner_id')
            ->havingRaw('
                SUM(CASE WHEN plan_end_date <= ? THEN 1 ELSE 0 END) > 0 
                AND 
                SUM(CASE WHEN plan_end_date > ? AND status = 0 THEN 1 ELSE 0 END) > 0
            ', [$today->copy()->addDays(5), $today->copy()->addDays(5)])
            ->pluck('learner_id');

        // ---- Case 2: Expired Learners ----
        $expiredLearners = LearnerDetail::whereDate(
            DB::raw("DATE_ADD(plan_end_date, INTERVAL $extend_day DAY)"),
            '<=',
            $today
        )
            ->pluck('learner_id');

        // ---- Case 3: Active Future Booked Learners ----
        $futureLearners = LearnerDetail::where('status', 0)
            ->where('plan_start_date', '<=', $today)
            ->where('plan_end_date', '>', $today)
            ->pluck('learner_id');

        // ---- Merge All Unique Learners ----
        $learnerIds = $renewedLearners
            ->merge($expiredLearners)
            ->merge($futureLearners)
            ->unique();


        $customerdatas = LearnerDetail::whereIn('learner_id', $learnerIds)->get();

        foreach ($customerdatas as $customerdata) {
            $branchId = $customerdata->branch_id;
            $branch = $branchId ? Branch::find($branchId) : null;
            $extend_day = $branch ? $branch->extend_days : 0;

            $planEndDateWithExtension = Carbon::parse($customerdata->plan_end_date)->addDays($extend_day);

            $hasFuturePlan = LearnerDetail::where('learner_id', $customerdata->learner_id)
                ->where('plan_end_date', '>', $futureCheckDate)
                ->where('status', 0)
                ->exists();

            $hasPastPlan = LearnerDetail::where('learner_id', $customerdata->learner_id)
                ->where('plan_end_date', '<', $futureCheckDate)
                ->exists();

            $isRenewed = $hasFuturePlan && $hasPastPlan;

            if ($isRenewed) {
                LearnerDetail::where('learner_id', $customerdata->learner_id)
                    ->where('plan_start_date', '<=', $today)
                    ->where('plan_end_date', '>', $futureCheckDate)
                    ->update(['status' => 1]);

                LearnerDetail::where('learner_id', $customerdata->learner_id)
                    ->where('plan_end_date', '<', $today)
                    ->update(['status' => 0]);
            }
            elseif ($planEndDateWithExtension->lt($today)) {
                Learner::where('id', $customerdata->learner_id)
                    ->where('status', '!=', 0)
                    ->update(['status' => 0]);

                $customerdata->update(['status' => 0]);
            }  else {
                Learner::where('id', $customerdata->learner_id)
                    ->where('status', '!=', 1)
                    ->update(['status' => 1]);

                LearnerDetail::where('learner_id', $customerdata->learner_id)
                    ->where('status', 0)
                    ->where('plan_start_date', '<=', $today)
                    ->where('plan_end_date', '>', $today)
                    ->update(['status' => 1]);
            }
        }
    }

    public function learnerStatusUpdate($learnerIds){
         $customerdatas = LearnerDetail::where('learner_id', $learnerIds)->get();

        foreach ($customerdatas as $customerdata) {
           $today = Carbon::today();
            $futureCheckDate = $today->copy()->addDays(5);
            $extend_day = getExtendDays();

            $planEndDateWithExtension = Carbon::parse($customerdata->plan_end_date)->addDays($extend_day);

            $hasFuturePlan = LearnerDetail::where('learner_id', $customerdata->learner_id)
                ->where('plan_end_date', '>', $futureCheckDate)
                ->where('status', 0)
                ->exists();

            $hasPastPlan = LearnerDetail::where('learner_id', $customerdata->learner_id)
                ->where('plan_end_date', '<', $futureCheckDate)
                ->exists();

            $isRenewed = $hasFuturePlan && $hasPastPlan;

            if ($planEndDateWithExtension->lte($today)) {
                Learner::where('id', $customerdata->learner_id)
                    ->where('status', '!=', 0)
                    ->update(['status' => 0]);

                $customerdata->update(['status' => 0]);
            } elseif ($isRenewed) {
                LearnerDetail::where('learner_id', $customerdata->learner_id)
                    ->where('plan_start_date', '<=', $today)
                    ->where('plan_end_date', '>', $futureCheckDate)
                    ->update(['status' => 1]);

                LearnerDetail::where('learner_id', $customerdata->learner_id)
                    ->where('plan_end_date', '<', $today)
                    ->update(['status' => 0]);
            } else {
                Learner::where('id', $customerdata->learner_id)
                    ->where('status', '!=', 1)
                    ->update(['status' => 1]);

                LearnerDetail::where('learner_id', $customerdata->learner_id)
                    ->where('status', 0)
                    ->where('plan_start_date', '<=', $today)
                    ->where('plan_end_date', '>', $today)
                    ->update(['status' => 1]);
            }
        }
    }

    public function index()
    {
        // $this->dataUpdate();
        $users = $this->getLearnersByLibrary()->where('learners.status', 1)->where('learner_detail.library_id', getLibraryId());

        $count_fullday = $this->getLearnersByLibrary()->leftJoin('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')->where('plan_types.day_type_id', 1)->where('learners.status', 1)->count();
        $count_firstH = $this->getLearnersByLibrary()->leftJoin('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')->where('plan_types.day_type_id', 2)->where('learners.status', 1)->count();
        $count_secondH = $this->getLearnersByLibrary()->leftJoin('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')->where('plan_types.day_type_id', 3)->where('learners.status', 1)->count();
        $count_hourly = $this->getLearnersByLibrary()->leftJoin('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')->whereIn('plan_types.day_type_id', [4, 5, 6, 7])->where('learners.status', 1)->count();

        $not_available = getUnavailableSeatCount();
        $available = getAvailableSeatCount();
        $availableseats = $this->learnerService->getAvailableSeats();
        $floors = Floor::where('branch_id', getCurrentBranch())->orderBy('floor_no')->get();


        return view('learner.seat', compact('availableseats', 'users',  'count_fullday', 'count_firstH', 'count_secondH', 'available', 'not_available', 'count_hourly', 'floors'));
    }
    /** Page shown right after a new booking: receipt summary + share options. */
    public function bookingDone($detailId)
    {
        $detail = LearnerDetail::where('id', (int) $detailId)
            ->where('library_id', getLibraryId())
            ->when(getCurrentBranch(), fn ($q) => $q->where('branch_id', getCurrentBranch()))
            ->firstOrFail();

        $receipt = $this->bookingReceiptPayload((int) $detail->id);
        abort_unless($receipt, 404);

        return view('learner.booking-done', [
            'receipt' => $receipt,
            'learnerId' => (int) $detail->learner_id,
        ]);
    }

    /** Summary shown on the booking success screen (receipt card + share text). */
    private function bookingReceiptPayload(int $detailId): ?array
    {
        try {
            $detail = LearnerDetail::with(['learner', 'plan', 'planType'])->find($detailId);
            if (!$detail || !$detail->learner) {
                return null;
            }
            $tx = LearnerTransaction::where('learner_detail_id', $detail->id)->orderByDesc('id')->first();

            $receiptUrl = null;
            if ($tx && $tx->is_paid) {
                try {
                    $receiptUrl = app(\App\Services\ReceiptService::class)->receiptOpenLink((int) $tx->id);
                } catch (\Throwable $e) {
                    $receiptUrl = null;
                }
            }

            $fmt = fn ($d) => $d ? Carbon::parse($d)->format('d M Y') : null;
            $modes = [1 => 'Online', 2 => 'Offline', 3 => 'Pay later'];
            $multiShift = app(\App\Services\MultiShiftService::class)->describe(
                $detail,
                $detail->seat_no ? (string) (getSeatDisplayShortFloorName($detail->seat_no) ?? $detail->seat_no) : '',
                (string) (optional($detail->planType)->name ?? '')
            );

            return [
                'name' => (string) $detail->learner->name,
                'mobile' => (string) ($detail->learner->mobile ?? ''),
                'uid' => (string) ($detail->learner->learner_no ?? ('#' . $detail->learner->id)),
                'seat' => $detail->seat_no ? 'Seat ' . $multiShift['seats'] : 'General seat',
                'plan' => optional($detail->plan)->name ?? 'Plan',
                'shift' => $multiShift['shifts'],
                'start' => $fmt($detail->plan_start_date),
                'end' => $fmt($detail->plan_end_date),
                'total' => (float) ($tx->total_amount ?? 0),
                'paid' => (float) ($tx->paid_amount ?? 0),
                'pending' => (float) ($tx->pending_amount ?? 0),
                // paid over the bill: kept as the learner's advance (docs/LEARNER_ADVANCE.md)
                'advance' => (float) ($tx->refund ?? 0),
                'due_date' => $fmt($tx->due_date ?? null),
                'mode' => $modes[(int) $detail->payment_mode] ?? '',
                'receipt_no' => $tx->transaction_id ?? null,
                'receipt_url' => $receiptUrl,
                'library' => (string) (getCurrentBranchName() ?: ''),
                'learner_id' => (int) $detail->learner_id,
                'booked_at' => $fmt($detail->created_at),
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    //learner store seat and without seat
    public function learnerStore(StoreLearnerRequest $request, LearnerService $service)
    {


        try {

            $processData = $request->prepareData();
         
            $result = $service->processLearnerStore($processData);

            if (!empty($result['success'])) {
                try {
                    \Illuminate\Support\Facades\Cache::flush();
                } catch (\Throwable $e) {}

                if (!empty($result['learner_detail_id'])) {
                    $result['receipt'] = $this->bookingReceiptPayload((int) $result['learner_detail_id']);
                    $result['done_url'] = route('learners.booking.done', $result['learner_detail_id']);
                }
            }

            if ($request->expectsJson()) {
                return response()->json($result);
            }

            if ($result['success']) {
                return redirect()->route('learners')
                    ->with('success',$result['message']);
            }

            return redirect()->back()
                ->with('error',$result['message']);

        } catch (\Exception $e) {

            \Log::error("Learner Create Error: ".$e->getMessage(),[
                'line'=>$e->getLine(),
                'file'=>$e->getFile()
            ]);

            return response()->json([
                'success'=>false,
                'message'=>__('Something went wrong while creating learner!')
            ],500);
        }
    }
    //learner  change plan 
    public function changePlanUpdate(LearnerOperationRequest $request, LearnerOperationService $service)
    {
        if (!Gate::allows('has-permission', 'Change Plan')) {
            return redirect()->back()->with('error', __('You do not have permission to renew the seat.'));
        }

     

        $dto = LearnerOperationDTO::fromRequest($request);
       
       
        $result = $service->process($dto);
      

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        if ($result['status']) {
            return redirect()->route('learners')
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
       
    }

     //upgrade form view
    public function getLearner(Request $request, $id = null)
    {
        $routeName = $request->route()->getName();
        $today = Carbon::today()->format('Y-m-d');
        $customerId = $request->id ?? $id;
        $hasFuturePlan = LearnerDetail::where('learner_id', $customerId)
            ->where('plan_end_date', '>', $today)
            ->exists();
        $hasPastPlan = LearnerDetail::where('learner_id', $customerId)
            ->where('plan_end_date', '<=', $today)
            ->exists();
        $isalreadyRenew = LearnerDetail::where('learner_id', $customerId)
            ->where('plan_end_date', '>', $today)
            ->where('status', 0)
            ->exists();

        $is_renew = $hasFuturePlan && $hasPastPlan; // 3rd learner detail condition fail


        $available_seat = $this->learnerService->getAvailableSeats();

        $customer = $this->fetchCustomerData($customerId, $is_renew, $status = 1, $detailStatus = 1, $perPage = 10, $paginate = false);
        $customer_detail = LearnerDetail::where('learner_id', $customerId)->orderBy('id', 'Desc')->first();

        // Change Plan window of the branch (Branches → "Change Plan"), counted from the plan start
        $changePlanDays = changePlanDays($customer->branch_id ?? null);
        $changePlanOpen = planStartWindowOpen($customer->plan_start_date, $changePlanDays);
        $showButton = ! $changePlanOpen;
        $plantype = PlanType::get();
        $otherPlantype = LearnerDetail::where('learner_id', '!=', $customerId)
            ->where('seat_no', $customer_detail->seat_no)
            ->where('status', 1)
            ->pluck('plan_type_id');

        if ($customer_detail->seat_no) {
            $filteredPlanTypes = filterPlantypeFromseat($customer_detail->seat_no, $customerId);
        } else {
            $filteredPlanTypes = PlanType::generalSeatModes()->select('id', 'name')->get();
        }

        $currentTransaction = currentTransaction($customer->learner_detail_id);
        $lockerAmount = (float) (optional($currentTransaction)->locker_amount ?? 0);
        $hasLocker = $lockerAmount > 0 ? 'yes' : 'no';
        // change plan edits this booking and keeps its whole discount; renew / upgrade start a new
        // booking and carry only the manual part, never an old global offer (docs/GLOBAL_DISCOUNT.md)
        $discountAmount = $currentTransaction
            ? ($routeName === 'learner.change.plan' ? $currentTransaction->discount_amount : ($currentTransaction->manualDiscount() ?: null))
            : null;
        $selectedDiscountType = $discountAmount ? 'amount' : '';
        $today = \Carbon\Carbon::now();
        if($hasLocker === 'yes'){
            $locker_amt=$lockerAmount;
        }else{
            $locker_amt=0;
        }

        $view = $routeName === 'learner.change.plan' ? 'learner.changePlanUpgrade' : 'learner.upgradePlan';

        return view($view, compact('customer',  'available_seat', 'showButton', 'is_renew', 'filteredPlanTypes', 'isalreadyRenew','hasLocker','discountAmount','selectedDiscountType','today','locker_amt','changePlanDays','changePlanOpen'));
    }
   
    //renew and learner  Upgrade
     public function learnerUpgradeRenew(LearnerOperationRequest $request, LearnerOperationService $service)
    {
        // same permissions as the Renew / Upgrade buttons in the action menu
        $needs = ($request->payment_type ?? 'RENEW') === 'UPGRADE' ? 'Upgrade Seat Plan' : 'Renew Seat';
        if (! Gate::allows('has-permission', $needs)) {
            $msg = $needs === 'Renew Seat' ? __('You do not have permission to renew the seat.') : __('You do not have permission to upgrade the seat.');
            return $request->expectsJson() ? response()->json(['status' => false, 'message' => $msg], 403) : redirect()->back()->with('error', $msg);
        }

        $dto = LearnerOperationDTO::fromRequest($request);
     
       
        $result = $service->process($dto);

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        if ($result['status']) {
            return redirect()->route('learners')
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);



    }
    // reactive learner get
    public function reactiveUser(Request $request, $id = null)
    {

        $customerId = $request->id ?? $id;

        $is_renew = $this->learnerService->getRenewalStatus($customerId);
        $available_seat = $this->learnerService->getAvailableSeats();

        $customer = $this->fetchCustomerData($customerId, false, $status = 0, $detailStatus = 0, $perPage = 10, $paginate = false);

        $customer_detail = LearnerDetail::withTrashed()->where('learner_id', $customerId)->orderBy('id', 'Desc')->first();
        
        $currentTransaction = currentTransaction($customer->learner_detail_id);
        $lockerAmount = (float) (optional($currentTransaction)->locker_amount ?? 0);
        $hasLocker = $lockerAmount > 0 ? 'yes' : 'no';
        // reactivate is a new booking: only the manual discount carries forward (docs/GLOBAL_DISCOUNT.md)
        $discountAmount = $currentTransaction ? ($currentTransaction->manualDiscount() ?: null) : null;
        $selectedDiscountType = $discountAmount ? 'amount' : '';
        $today = \Carbon\Carbon::now();
        if($hasLocker === 'yes'){
            $locker_amt=$lockerAmount;
        }else{
            $locker_amt=0;
        }

        if ($request->expectsJson() || $request->has('id')) {

            return response()->json($customer);
        } else {

            return view('learner.reactive', compact('customer', 'available_seat','hasLocker','discountAmount','selectedDiscountType','today','locker_amt'));
        }
    }

 

      public function reactiveLearner(LearnerOperationRequest $request, LearnerOperationService $service)
    {
        if (! Gate::allows('has-permission', 'Reactive Seat')) {
            $msg = __('You do not have permission to reactivate the seat.');
            return $request->expectsJson() ? response()->json(['status' => false, 'message' => $msg], 403) : redirect()->back()->with('error', $msg);
        }

        $dto = LearnerOperationDTO::fromRequest($request);
       
        $result = $service->process($dto);

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        if ($result['status']) {
            return redirect()->route('learners')
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);



    }

    public function learnerUpdate(LearnerOperationRequest $request, LearnerOperationService $service, $id = null)
    {
        $dto = LearnerOperationDTO::fromRequest($request);

        if ($id && ! $dto->learner_id) {
            $dto->learner_id = (int) $id;
        }

        if($dto->operation == 'EDITLEARNER'){
            try {
                $service->updateLearner($dto);
            } catch (\Throwable $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()
                ->route('learners')
                ->with('success',__('Learner updated successfully'));
        }

        $dto->operation = 'EDIT';

        $result = $service->process($dto);

        if($result['status']==false){
            return redirect()->back()->with('error',$result['message']);
        }

        if(!empty($result['start_date_blocked'])){
            return redirect()
                ->route('learners')
                ->with('success',__('Learner updated successfully. Start date could not be updated due to seat availability.'));
        }

        return redirect()
            ->route('learners')
            ->with('success',__('Learner updated successfully'));
    }

     //learner  update
    // public function learnerUpdate(Request $request, $id = null)
    // {

    //     $validator = $this->validateCustomer($request);
    //     if ($validator->fails()) {

    //         if ($request->expectsJson()) {
    //             return response()->json([
    //                 'success' => false,
    //                 'errors' => $validator->errors()
    //             ], 422);
    //         } else {
    //             return redirect()->back()->withErrors($validator)->withInput();
    //         }
    //     }
        
       
    //     // Determine user_id based on $id or request input
    //     $user_id = $id ?: $request->input('user_id');


    //     $customer = Learner::findOrFail($user_id);

    //     // Handle the profile picture upload
    //     if ($request->hasFile('profile_picture')) {
    //         $this->validate($request, ['profile_picture' => 'mimes:webp,png,jpg,jpeg|max:200']);
    //         $profile_picture = $request->profile_picture;
    //         $profile_pictureNewName = "profile_picture" . time() . $profile_picture->getClientOriginalName();
    //         $profile_picture->move('public/uploade/', $profile_pictureNewName);
    //         $profile_picturePath = 'public/uploade/' . $profile_pictureNewName;
    //         $customer->profile_picture = $profile_picturePath;
    //     }

    //     // Handle the id proof file upload
    //     if ($request->hasFile('id_proof_file')) {
    //         $id_proof_file = $request->file('id_proof_file');
    //         $id_proof_fileNewName = "id_proof_file_" . time() . "_" . $id_proof_file->getClientOriginalName();

    //         // Store the file in the 'public/uploads' directory
    //         $id_proof_file->move(public_path('uploads'), $id_proof_fileNewName);
    //         $id_proof_filePath = 'public/uploads/' . $id_proof_fileNewName;

    //         // Set the path in the customer model
    //         $customer->id_proof_file = $id_proof_filePath;
    //     }

        
    //     // Update customer details

    //     $customer->name = $request->input('name', $customer->name);
    //     $customer->email = encryptData($request->input('email', $customer->email));
    //     $customer->mobile = encryptData($request->input('mobile', $customer->mobile));
    //     $customer->dob = $request->input('dob', $customer->dob);
    //     $customer->father_name = $request->input('father_name', $customer->father_name);
    //     $customer->alternate_mobile = $request->input('alternate_mobile', $customer->alternate_mobile);
    //     $customer->address = $request->input('address', $customer->address);
    //     $customer->remark = $request->input('remark', $customer->remark);
    //     $customer->id_proof_name = $request->input('id_proof_name', $customer->id_proof_name);

       
    //     // Update exam_id in learner_detail table if provided
    //     $learnerDetail = LearnerDetail::where('learner_id', $customer->id)
    //         ->latest()
    //         ->first();
    //     $branchId = getCurrentBranch();
    //     $startDateBlocked = false;

    //     if ($learnerDetail) {
    //         $updated = false;

    //         // Update exam_id
    //         if ($request->has('exam_id')) {
    //             $learnerDetail->exam_id = $request->input('exam_id');
    //             $updated = true;
    //         }
    //         $alreadyStartDate = LearnerDetail::where('learner_id', $customer->id)
    //             ->whereDate('plan_start_date', $request->plan_start_date)
    //             ->exists();

           

    //         // Start date update attempt
    //         if ($request->filled('plan_start_date') && $request->filled('plan_id') && !$alreadyStartDate) {

          
    //              // Determine hours based on plan_type_id
      
    //             $seat_no = $request->input('seat_no');
    //             $plan_type_id = $request->input('plan_type_id');
    //             $plan_id = $request->plan_id;

    //             $startDate = Carbon::parse($request->input('plan_start_date'));
    //             $endDate   = getEndDate($learnerDetail->plan_id, $startDate);
    //             if ($seat_no) {
    //                 $result = checkSeatAvailability($seat_no, $customer->id, $plan_type_id, $startDate, $endDate);

    //                 if ($result['error']) {
    //                     return redirect()->back()->with('error', $result['message'])->withInput();
    //                 } 
    //             }

    //             $check = checkAvailability(
    //                 $branchId,
    //                 $learnerDetail->seat_no,      // nullable allowed
    //                 $customer->id,
    //                 $learnerDetail->plan_type_id,
    //                 $learnerDetail->plan_id,
    //                 $startDate
    //             );

    //             $extendDay   = getExtendDays();
    //             $inextendDate = Carbon::parse($endDate)->addDays($extendDay);
    //             $currentDate  = date('Y-m-d');

    //             if ($learnerDetail && $learnerDetail->plan_end_date < $currentDate && $endDate->gt($currentDate)) {
    //                 $status = 1;
    //             } elseif ($inextendDate >= Carbon::today() && $startDate <= Carbon::today()) {
    //                 $status = 1;
    //             } else {
    //                 $status = 0;
    //             }
               
    //             if ($check['error'] === false || $result['error'] === false) {
    //                 // ✅ Allowed
    //                 $learnerDetail->plan_start_date = $startDate;
    //                 $learnerDetail->plan_end_date   = $endDate;
    //                 $learnerDetail->status=$status;
    //                 $customer->status=$status;

    //                 $updated = true;
    //             } else {
    //                 $startDateBlocked = true;
    //             }
    //         }
       
    //         if ($updated) {
    //             $learnerDetail->save();
    //         }
    //     }

    //     // Save the customer details
    //     $customer->save();

    //     $learnerTransaction = LearnerTransaction::where('learner_detail_id', $learnerDetail->id)->first();
    //     $planPrice = (float) $request->input('plan_price_id', 0);
    //     $locker = (float) $request->input('locker_amount', 0);
    //     if ($request->discountType == 'amount') {
    //         $discount = $request->discount_amount;
    //     } elseif ($request->discountType == 'percentage') {
    //         $total = $planPrice + $locker;
    //         $discount = ($total * $request->discount_amount) / 100;
    //     } else {
    //         $discount = 0;
    //     }

    //     $effectivePaid = $planPrice + $locker - $discount; 
    //     $old_price      = $learnerTransaction->paid_amount ?? 0;
    //     $pending_amount = $request->input('pending_amount');
    //     $diff_amount    = $request->input('diffrence_amount');
    //     $paid_amount = $old_price + $diff_amount;
    //     $payment_mode=$learnerDetail->payment_mode;
        
    //     if ($payment_mode == 3) {
    //         $pending_amount = $effectivePaid;
    //         $paid_amount    = 0;
    //     }
      
    //     $refund = 0;
    //     $pending_refund = 0;
    //     // Handle difference amount (refund vs pending)
    //     if ($diff_amount < 0) {

    //         // refund case
    //         $refund = abs($diff_amount);
    //         $pending_refund = abs($pending_amount);
    //         $pending_amount = 0;
    //         $dr_cr = 'Dr';
    //     } else {

    //         // extra payment (pending dues)
    //         $pending_amount = $pending_amount ?? 0;
    //         $refund = $diff_amount;
    //         $pending_refund = 0;
    //         $dr_cr = 'Cr';
    //     }
    //     $due_date = $request->due_date ?? null;
        
    //     if (($paid_amount > $effectivePaid) || ($paid_amount == 0 && $payment_mode != 3)) {
    //         return redirect()->back()->with('error', 'Paid amount is not valid');
    //     }

    //     if (($pending_amount > 0) && (empty($due_date)) && $payment_mode != 3) {
    //         return redirect()->back()->with('error', 'Due date is required');
    //     }
        
    //     if ($learnerTransaction) {
    //         if ($request->locker == 'yes') {
    //             $learnerTransaction->locker_amount = $locker;
    //         }

    //         $learnerTransaction->total_amount   = $effectivePaid ?? $paid_amount;
    //         $learnerTransaction->paid_amount    = $paid_amount;
    //         $learnerTransaction->pending_amount = $pending_amount;
    //         $learnerTransaction->refund         = $pending_refund;   // keep refund only if negative diff
    //         $learnerTransaction->due_date       = $due_date ?? null;
    //         $learnerTransaction->discount_amount = $discount;

    //         $learnerTransaction->save();

    //         //learner Activity
    //         if($refund && $refund!=0){
    //             $data = [];
    //             $data['learner_id'] = $customer->id;
    //             $data['particular'] = 'Paid By WEBSITE';
    //             $data['payment_type'] = 'EDIT';
    //             $data['payment_mode'] = 1;
    //             $data['amount'] = $refund ?? 0;
    //             $data['dr_cr'] = $dr_cr;
    //             $this->learnerTransactionActivity($data);
    //         }
    //     }

    //     if ($startDateBlocked) {
    //         return redirect()
    //             ->route('learners')
    //             ->with('success', 'Learner updated successfully. Start date could not be updated due to seat availability.');
    //     }
    //     return redirect()->route('learners')->with('success', 'Learner updated successfully.');
    // }


      // reactive learner store
    // public function reactiveLearner(Request $request, $id, LearnerService $service)
    // {
    //     $rules = [
    //         'plan_id' => 'required',
    //         'seat_no' => 'nullable',
    //         'plan_type_id' => 'required',
    //         'plan_price_id' => 'required',
    //         'plan_start_date' => 'required',
    //         'user_id' => 'required',
    //         'learner_detail' => 'required',
    //         'payment_mode' => 'required',
    //     ];

    //     $validator = Validator::make($request->all(), $rules);

    //     if ($validator->fails()) {
    //         return redirect()->back()->withErrors($validator)->withInput();
    //     }

    //     if (!Gate::allows('has-permission', 'Reactive Seat')) {
    //         return redirect()->back()->with('error', 'You do not have permission.');
    //     }

    //     try {

    //         $old_value = LearnerDetail::withTrashed()
    //             ->where('id', $request->learner_detail)
    //             ->first();

    //         $customer = Learner::withTrashed()
    //             ->findOrFail($request->user_id);

    //         if (LearnerDetail::where('learner_id', $customer->id)
    //             ->where('status', 1)->exists()) {
    //             return redirect()->back()
    //                 ->with('error', 'Your Plan Already Active')
    //                 ->withInput();
    //         }
           

    //         $result = $service->processPlan([
    //             'learner_id' => $customer->id,
    //             'plan_id' => $request->plan_id,
    //             'plan_type_id' => $request->plan_type_id,
    //             'plan_price' => (float) $request->plan_price_id,
    //             'payment_mode' => $request->payment_mode,
    //             'discount_type' => $request->discountType,
    //             'discount_amount' => $request->discount_amount,
    //             'paid_amount' => (float) $request->paid_amount,
    //             'locker_amount' => $request->locker_amount,
    //             'locker_no' => $request->locker_no,
    //             'payment_type' => 'REACTIVE',
    //             'paid_date' => $request->paid_date,
    //             'due_date' => $request->due_date,
    //             'particular' => 'Paid by website',
    //             'branchId' => getCurrentBranch(),
    //             'library_id' => getLibraryId(),
    //             'start_date' => $request->plan_start_date,
    //             'seat_no' => $request->seat_no,
    //             'old_value' => $old_value->seat_no ?? null,
    //         ]);

    //         if ($result['success']) {
    //             return redirect()->route('learners')
    //                 ->with('success', $result['message']);
    //         }

    //         return redirect()->back()
    //             ->with('error', $result['message']);

    //     } catch (\Exception $e) {
    //         return redirect()->back()
    //             ->with('error', 'An error occurred: ' . $e->getMessage());
    //     }
    // }
   
     //  public function changePlanUpdate(Request $request, $id = null)
    // {

    //     $rules = [
    //         'plan_type_id' => 'required|exists:plan_types,id',
    //         'plan_price_id' => 'required',
    //         'paid_amount' => 'required',
    //         'diffrence_amount' => 'required',
    //         'previous_amount' => 'required',
    //         'payment_mode' => 'required',
    //         'user_id' => 'required|exists:learners,id',
    //         'learner_detail' => 'required|exists:learner_detail,id',
    //         'discountType' => 'nullable|in:amount,percentage',
    //         'discount_amount' => [
    //             'required_if:discountType,amount,percentage',

    //         ],
    //         'locker_no' => [
    //             'nullable',
    //             'required_if:locker,yes',
    //             'numeric'
    //         ],
    //         'locker_amount' => [
    //             'nullable',
    //             'required_if:locker,yes'
    //         ],
    //     ];

    //     $validator = Validator::make($request->all(), $rules);
    //     if ($validator->fails()) {
    //         return redirect()->back()->withErrors($validator)->withInput();
    //     }

    //     $customer = Learner::findOrFail($request->user_id);
    //     if (!$customer) {
    //         return redirect()->back()->with('error', 'Total available hours not set.');
    //     }


    //     if (!Gate::allows('has-permission', 'Change Plan')) {
    //         return redirect()->back()->with('error', 'You do not have permission to renew the seat.');
    //     }
    //     DB::beginTransaction();

    //     try {

    //         $LearnerDetail = LearnerDetail::where('id', $request->learner_detail)->first();

    //         //check plan type hours based on plan_type_id
    //         $seat_no = $customer->seat_no;
    //         $plan_type_id = $request->input('plan_type_id');
    //         $planType = PlanType::find($plan_type_id);
    //         $startTime = $planType->start_time;
    //         $endTime = $planType->end_time;
    //         $hours = $planType->slot_hours;
    //         $plan_id = $request->plan_id;

    //         $start_date = Carbon::parse($LearnerDetail->plan_start_date);
    //         if ($plan_id) {
    //             $planData = Plan::where('id', $plan_id)
    //                 ->select('plan_id', 'type', 'monthdays')
    //                 ->first();

    //             $duration  = $planData->plan_id ?? 0;
    //             $type      = $planData->type;
    //             $monthdays = $planData->monthdays;
    //             switch (strtoupper($type)) {
    //                 case 'DAY':
    //                     $endDate = $start_date->copy()->addDays($duration);
    //                     break;
    //                 case 'WEEK':
    //                     $endDate = $start_date->copy()->addWeeks($duration);
    //                     break;
    //                 case 'MONTH':
    //                     if (!empty($monthdays)) {
    //                         // Use exact number of days defined for this month plan
    //                         $endDate = $start_date->copy()->addDays($monthdays - 1);
    //                     } else {
    //                         // Fallback to month-wise duration
    //                         $endDate = $start_date->copy()->addMonths($duration);
    //                     }
    //                     break;
    //                 case 'YEAR':
    //                     $endDate = $start_date->copy()->addYears($duration);
    //                     break;
    //                 default:
    //                     $endDate = $start_date;
    //                     break;
    //             }
    //         } else {
    //             $endDate = $LearnerDetail->plan_end_date;
    //         }


    //         // Calculate end date

    //         if ($seat_no) {
    //             // Fetch existing bookings for the same seat
    //             $existingBookings = $this->getLearnersByLibrary()->where('learner_detail.seat_no', $seat_no)
    //                 ->where('learners.id', '!=', $customer->id) // Exclude the current booking
    //                 ->where('learner_detail.status', 1)
    //                 ->get();
    //             // Check for overlaps with existing bookings
    //             foreach ($existingBookings as $booking) {
    //                 $bookingPlanType = PlanType::find($booking->plan_type_id);

    //                 if ($bookingPlanType) {
    //                     $bookingStartTime = $bookingPlanType->start_time;
    //                     $bookingEndTime = $bookingPlanType->end_time;

    //                     if (
    //                         ($startTime < $bookingEndTime && $endTime > $bookingStartTime) ||
    //                         ($endTime > $bookingStartTime && $startTime < $bookingEndTime)
    //                     ) {
    //                         return redirect()->back()->with('error', 'The selected plan type overlaps with an existing booking.');
    //                     }
    //                 }
    //             }

    //             $first_record = Hour::first();
    //             $total_hour = $first_record ? $first_record->hour : 0;

    //             if ($total_hour === 0) {
    //                 return redirect()->back()->with('error', 'Total available hours not set.');
    //             }

    //             $total_cust_hour = Learner::where('seat_no', $seat_no)->where('status', 1)->sum('hours');
    //             // Check if the selected plan type exceeds available hours
    //             if ($hours > ($total_hour - ($total_cust_hour - $customer->hours))) {
    //                 return redirect()->back()->with('error', 'You cannot select this plan type as it exceeds the available hours.');
    //             }
    //             if ($this->getLearnersByLibrary()->where('learners.seat_no', $seat_no)->where('learner_detail.plan_start_date', '>', Carbon::today())->exists()) {
    //                 if ($this->checkPlanTypeSeatWise($seat_no, $plan_type_id) == false) {
    //                     return ['error' => true, 'message' => 'This plan conflicts with a future booking.'];
    //                 }
    //             }
    //         }



    //         $customer->hours = $hours;
    //         $customer->save();
    //         if ($request->payment_type) {
    //             $payment_type = $request->payment_type;
    //         } else {
    //             $payment_type = 'UPGRADE';
    //         }
    //         $planPrice = (float) $request->input('plan_price_id', 0);
    //         $locker = $request->input('locker_amount');

    //         if ($request->discountType == 'amount') {
    //             $discount = $request->discount_amount;
    //         } elseif ($request->discountType == 'percentage') {
    //             $total = $request->input('plan_price_id') + $locker;
    //             $discount = ($total * $request->discount_amount) / 100;
    //         } else {
    //             $discount = 0;
    //         }


    //         $learnerTransaction = LearnerTransaction::where('learner_detail_id', $request->learner_detail)->first();
    //         $paid_amount = (float) $request->input('paid_amount', 0);
    //         $effectivePaid = $planPrice + $locker - $discount; //new price
    //         $old_price      = $learnerTransaction->paid_amount ?? 0;
    //         $pending_amount = $request->input('pending_amount');
    //         $diff_amount    = $request->input('diffrence_amount');
    //         $payment_mode = $request->payment_mode;
    //         if ($payment_mode == 3) {
    //             $pending_amount = $paid_amount;
    //             $paid_amount    = 0;
    //         }
    //         $refund = 0;
    //         $pending_refund = 0;

    //         // Handle difference amount (refund vs pending)
    //         if ($diff_amount < 0) {

    //             // refund case
    //             $refund = abs($diff_amount);
    //             $pending_refund = abs($pending_amount);
    //             $pending_amount = 0;
    //             $dr_cr = 'Dr';
    //         } else {

    //             // extra payment (pending dues)
    //             $pending_amount = $pending_amount ?? 0;
    //             $refund = $diff_amount;
    //             $pending_refund = 0;
    //             $dr_cr = 'Cr';
    //         }

    //         $due_date = $request->due_date ?? ($learnerTransaction->due_date ?? null);

    //         if (($pending_amount > 0 || $pending_refund != 0) && empty($due_date) && !$payment_mode) {
    //             return redirect()->back()->with('error', 'Due date is required');
    //         }
    //         if ($pending_amount < 0) {

    //             return redirect()->back()->with('error', 'Paid amount is not valid');
    //         }

    //         if ($learnerTransaction) {
    //             if ($request->locker == 'yes') {
    //                 $learnerTransaction->locker_amount = $locker;
    //             }

    //             $learnerTransaction->total_amount   = $effectivePaid ?? $paid_amount;
    //             $learnerTransaction->paid_amount    = $paid_amount;
    //             $learnerTransaction->pending_amount = $pending_amount;
    //             $learnerTransaction->refund         = $pending_refund;   // keep refund only if negative diff
    //             $learnerTransaction->due_date       = $due_date ?? null;
    //             $learnerTransaction->discount_amount = $discount;

    //             $learnerTransaction->save();

    //             //learner Activity
    //             $data = [];
    //             $data['learner_id'] = $customer->id;
    //             $data['particular'] = 'Paid By Trans';
    //             $data['payment_type'] = 'CHANGE PLAN';
    //             $data['payment_mode'] = 1;
    //             $data['amount'] = $refund ?? 0;
    //             $data['dr_cr'] = $dr_cr;
    //             $this->learnerTransactionActivity($data);
    //         }


    //         if ($LearnerDetail) {
    //             if ($request->input('plan_type_id')) {
    //                 $LearnerDetail->plan_id = $plan_id;
    //             }
    //             $LearnerDetail->plan_end_date = $endDate;
    //             $LearnerDetail->plan_type_id = $plan_type_id;
    //             $LearnerDetail->plan_price_id = $planPrice;
    //             $LearnerDetail->payment_mode = $payment_mode;
    //             $LearnerDetail->hour = $hours;
    //             $LearnerDetail->save();
    //         }
    //         if ($data['payment_type'] == 'CHANGE PLAN') {

    //             try {

    //                 $noti = new NotificationSentController;

    //                 // WABA Notification
    //                 if (autowabaNotificationActive()) {
    //                     \Log::info('autowabaNotificationActive');
    //                     $noti->autoMessage($data['learner_id'], 'waba', 'change-plan-waba');
    //                 }

    //                 // TEXT Notification
    //                 if (autotextNotificationActive()) {
    //                     \Log::info('autotextNotificationActive');
    //                     $noti->autoMessage($data['learner_id'], 'text', 'change-plan-sms');
    //                 }
    //             } catch (\Throwable $e) {

    //                 // Log the error (won't break your main code)
    //                 \Log::error('Notification sending failed: ' . $e->getMessage(), [

    //                     'exception' => $e
    //                 ]);
    //             }
    //         }

    //         if ($data['payment_type'] == 'UPGRADE') {

    //             try {

    //                 $noti = new NotificationSentController;

    //                 // WABA Notification
    //                 if (autowabaNotificationActive()) {
    //                     \Log::info('autowabaNotificationActive');
    //                     $noti->autoMessage($data['learner_id'], 'waba', 'upgrade-waba');
    //                 }

    //                 // TEXT Notification
    //                 if (autotextNotificationActive()) {
    //                     \Log::info('autotextNotificationActive');
    //                     $noti->autoMessage($data['learner_id'], 'text', 'upgrade-sms');
    //                 }
    //             } catch (\Throwable $e) {

    //                 // Log the error (won't break your main code)
    //                 \Log::error('Notification sending failed: ' . $e->getMessage(), [

    //                     'exception' => $e
    //                 ]);
    //             }
    //         }


    //         $this->dataUpdate();
    //         DB::commit();
    //         if ($request->expectsJson()) {
    //             return response()->json([
    //                 'success' => true,
    //                 'message' => 'Learner updated successfully!',
    //             ], 200);
    //         } else {
    //             return redirect()->route('learners')->with('success', 'Learner updated successfully.');
    //         }
    //     } catch (\Exception $e) {
    //         DB::rollBack(); // Something went wrong, rollback

    //         return redirect()->back()->with('error', 'Something went wrong: ' . $e->getMessage());
    //     }
    // }
    // 
    // payment store
    public function paymentStore(Request $request)
    {
        $this->validate($request, [
            'learner_id'   => 'required|exists:learners,id',
            'paid_amount'  => 'required|numeric|min:1',
            'payment_mode' => 'required',
            'learner_transaction_id' => 'required',
        ]);

        $tranDetail = LearnerTransaction::find($request->learner_transaction_id);

        if (!$tranDetail) {
            return redirect()->route('learners')->with('error', __('Transaction not found.'));
        }
        $due_date = null;

        // ✅ Call reusable function
        $activityData = [
            'learner_id' => $tranDetail->learner_id,
            'learner_transaction_id' => $tranDetail->id,
            'particular'   => 'Pay later',
            'payment_type' => 'SEAT ASSIGNMENT',
            'payment_mode' => $request->payment_mode,
            'amount'       => $request->paid_amount,
            'dr_cr'        => 'Cr',
        ];
        $tranDetail->update([

            'is_paid'        => 1,
            'paid_date'      => now()->format('Y-m-d'),

        ]);
        $this->learnerTransactionActivity($activityData);


        return redirect()->route('learners')->with('success', __('Payment successfully recorded.'));
    }
   
    // custome validation
    private function validateLearnerCustom($plan_id, $plan_type_id, $start_date, $planPrice, $paid_amount, $locker, $discount, $seat_no, $due_date, $payment_mode, $learner_detail_id)
    {
        $planData = Plan::where('id', $plan_id)->select('plan_id', 'type', 'monthdays')->first();
        $duration = $planData->plan_id;
        $type     = $planData->type;
        $monthdays = $planData->monthdays;

        $effectivePaid   = $planPrice + $locker - $discount;
        $pending_amount  = $effectivePaid - $paid_amount;
        $total_hour      = Hour::first()?->hour ?? 0;

        if ($total_hour === 0) {
            return ['error' => true, 'message' => __('Total available hours not set.')];
        }

        $hours = PlanType::where('id', $plan_type_id)->value('slot_hours') ?? 0;
        $planType = PlanType::find($plan_type_id);
        $startTime = $planType->start_time ?? null;
        $endTime   = $planType->end_time ?? null;

        $learner_detail = $learner_detail_id
            ? LearnerDetail::find($learner_detail_id)
            : null;
        $endDate =getEndDate($plan_id, $start_date);
       

        $branchId=getCurrentBranch();
        // 🔹 Seat overlap checks
        if (!empty($seat_no)) {
            $learnerId = !empty($learner_detail->learner_id)
                ? (int) $learner_detail->learner_id
                : null;
            $check = checkAvailability($branchId,$seat_no,$learnerId,
                $plan_type_id,$plan_id,$start_date
            );

            // 🔴 STOP immediately if seat is not available
            if ($check['error'] === true) {
                return [
                    'error'   => true,
                    'message' => $check['message'] ?? __('Seat is not available')
                ];
            }
        }

        // 🔹 Payment validations
        if (($paid_amount > $effectivePaid) || ($paid_amount == 0)) {
            return ['error' => true, 'message' => __('Paid amount is not valid')];
        }

        if (($pending_amount > 0) && (!$due_date)) {
            return ['error' => true, 'message' => __('Due date is required')];
        }

        $is_paid = in_array($payment_mode, [1, 2]) ? 1 : 0;
        if ($payment_mode == 3) {
            $pending_amount = $paid_amount;
            $paid_amount    = 0;
        }

        $extendDay   = getExtendDays();
        $inextendDate = Carbon::parse($endDate)->addDays($extendDay);
        $currentDate  = date('Y-m-d');

        if ($learner_detail && $learner_detail->plan_end_date < $currentDate && $endDate->gt($currentDate) && $is_paid == 1) {
            $status = 1;
        } elseif ($inextendDate >= Carbon::today() && $start_date <= Carbon::today()) {
            $status = 1;
        } else {
            $status = 0;
        }

        // ✅ Always return structured response
        return [
            'error'       => false,
            'end_date'    => $endDate,
            'hours'       => $hours,
            'effective'   => $effectivePaid,
            'pending'     => $pending_amount,
            'paid_amount' => $paid_amount,
            'status'      => $status,
            'is_paid'     => $is_paid,
        ];
    }

    
    public function learnerRenew(Request $request)
    {

        $rules = [

            'plan_id' => 'required',
            'plan_type_id' => 'required',
            'plan_price_id' => 'required',
            'user_id' => 'required',
            // 'payment_mode' => 'required',

        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }
        $currentDate = date('Y-m-d');
        // Find the customer by user_id
        $customer = Learner::findOrFail($request->user_id);
        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => __('Learner not found.')
            ], 404);
        }

        $months = Plan::where('id', $request->plan_id)->value('plan_id');
        $duration = $months ?? 0;
        $learner_detail = LearnerDetail::where('learner_id', $customer->id)->where('status', 1)->first();


        if (!$learner_detail) {
            return response()->json([
                'success' => false,
                'message' => __('Learner detail not found or inactive.')
            ], 404);
        }
        $start_date = Carbon::parse($learner_detail->plan_end_date)->addDay();

        $endDate = $start_date->copy()->addMonths($duration);
        if ($request->payment_mode == 1 || $request->payment_mode == 2) {
            $is_paid = 1;
            $payment_mode = $request->payment_mode;
        } else {
            $is_paid = 0;
            $payment_mode = 3;
        }

        if ($learner_detail->plan_end_date < $currentDate && $endDate->format('Y-m-d') > $currentDate  && $is_paid == 1) {

            $status = 1;
        } else {

            $status = 0;
        }


        $learner_detail = LearnerDetail::create([
            'library_id' => $customer->library_id,
            'learner_id' => $customer->id,
            'plan_id' => $request->input('plan_id'),
            'plan_type_id' => $request->input('plan_type_id'),
            'plan_price_id' => $request->input('plan_price_id'),
            'plan_start_date' => $start_date->format('Y-m-d'),
            'plan_end_date' => $endDate->format('Y-m-d'),
            'join_date' => $learner_detail->join_date,
            'hour' => $learner_detail->hour,
            'seat_no' => $learner_detail->seat_no,
            'status' => $status,
            'is_paid' => $is_paid,
            'payment_mode' => $payment_mode,
        ]);

        LearnerTransaction::create([
            'learner_id' => $customer->id,
            'library_id' => getLibraryId(),
            'learner_detail_id' => $learner_detail->id,
            'total_amount' => $request->input('plan_price_id'),
            'paid_amount' => $request->input('plan_price_id'),
            'pending_amount' => 0,
            'paid_date' => $start_date->format('Y-m-d') ?? date('Y-m-d'),
            'is_paid' => 1
        ]);

        $learnerStatus = LearnerDetail::where('learner_id', $customer->id)
            ->where('plan_end_date', '<', $currentDate) // Corrected comparison syntax
            ->where('status', 1)
            ->get();

        if (!$learnerStatus->isEmpty()) {

            foreach ($learnerStatus as $data) {
                if ($data->plan_end_date < $currentDate) {

                    $data->status = 0;  // Expired
                } elseif ($data->plan_end_date > $currentDate) {

                    $data->status = 1;  // Active
                }

                $data->save();
            }
        }


        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Learner updated successfully!'),
            ], 200);
        } else {
            return redirect()->back()->with('success', __('Learner updated successfully!'));
        }
    }

    public function checkPlanTypeSeatWise($seatNo, $requestPlanType)
    {

        // Step 1: Retrieve all bookings for the given seat
        $bookings = $this->getLearnersByLibrary()
            ->join('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')
            ->where('learner_detail.seat_no', $seatNo)
            ->where('learner_detail.plan_start_date', '>', Carbon::today())
            ->where('learners.branch_id', getCurrentBranch())
            ->where('learner_detail.branch_id', getCurrentBranch())
            ->get(['learner_detail.plan_type_id', 'plan_types.start_time', 'plan_types.end_time', 'plan_types.slot_hours']);

        // Step 2: Retrieve all plan types
        $planTypes = PlanType::get();

        // Step 3: Initialize an array to store the plan_type_ids to be removed
        $planTypesRemovals = [];

        // Step 4: Calculate total booked hours for the seat
        $totalBookedHours = $bookings->sum('slot_hours');


        // Step 5: Determine conflicts based on plan_type_id and hours
        $planTypeId = null;
        if ($totalBookedHours < 24) {

            foreach ($bookings as $booking) {
                foreach ($planTypes as $planType) {
                    if ($booking->start_time < $planType->end_time && $booking->end_time > $planType->start_time) {
                        $planTypesRemovals[] = $planType->id;
                    }
                }
            }
        }
        if ($totalBookedHours > 1) {
            $planTypeId = PlanType::where('day_type_id', 8)->value('id') ?? 0;
        }

        if (!is_null($planTypeId)) {
            $planTypesRemovals[] = $planTypeId;
        }
        $nightseatBooked = LearnerDetail::join('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')->where('learner_detail.seat_no', $seatNo)->where('learner_detail.plan_start_date', '>', Carbon::today())->where('plan_types.day_type_id', 9)->exists();

        if ($nightseatBooked) {
            $planTypeid = LearnerDetail::join('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')->where('learner_detail.seat_no', $seatNo)->where('learner_detail.plan_start_date', '>', Carbon::today())->where('plan_types.day_type_id', 9)->value('plan_types.id') ?? 0;
            $planTypesRemovals[] = $planTypeid;
        }
        // Remove duplicate entries in planTypesRemovals
        $planTypesRemovals = array_unique($planTypesRemovals);

        // If total booked hours >= 16, all plan types should be removed
        $first_record = Hour::where('branch_id', getCurrentBranch())->first();
        $total_hour = $first_record ? $first_record->hour : null;

        if ($totalBookedHours >= $total_hour) {
            $planTypesRemovals = $planTypes->pluck('id')->toArray();
        }
        // ✅ Remove day_type_id 8 and 9 if total allowed hours < 24
        if ($total_hour < 24) {
            $dayTypePlanIds = PlanType::whereIn('day_type_id', [8, 9])->pluck('id')->toArray();
            $planTypesRemovals = array_merge($planTypesRemovals, $dayTypePlanIds);
        }
        // Step 6: Filter out the plan_types that match the retrieved plan_type_ids
        $filteredPlanTypes = $planTypes->filter(function ($planType) use ($planTypesRemovals) {
            return !in_array($planType->id, $planTypesRemovals);
        })->map(function ($planType) {
            return ['id' => $planType->id, 'name' => $planType->name];
        })->values(); // Ensure the keys are reset to a continuous numerical index

        $exists = $filteredPlanTypes->contains('id', $requestPlanType);

        return $exists; // true if available, false if not

    }
    public function getChargeableDaysAjax(Request $request)
    {
        
        if (!$request->plan_id || !$request->plan_start_date) {
            return response()->json(null);
        }

        if($request->branch_id){
            $branch=$request->branch_id;
        }else{
            $branch=getCurrentBranch();
        }

        $daysInfo = getChargeableDays(
            $request->plan_id,
            $request->plan_start_date,
            $branch
        );

        return response()->json($daysInfo);
    }

    // Custom plan (docs/CUSTOM_PLAN.md): the hidden plan for the picked dates, selected in the form's plan dropdown
    public function resolveCustomPlan(Request $request, CustomPlanService $customPlans)
    {
        // custom start / end dates are a Pro plan feature
        if (!libraryPlanAllows('Custom Plan Dates')) {
            return response()->json(['success' => false, 'message' => __('Custom plan dates are part of the Pro plan. Upgrade your plan to use them.')], 403);
        }
        try {
            $plan = $customPlans->resolve(getLibraryId(), $request->input('plan_start_date'), $request->input('custom_end_date'));
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'id' => $plan->id,
            'name' => $plan->name,
            'days' => (int) $plan->plan_id,
            'end_date' => getEndDate($plan->id, $request->input('plan_start_date'))->toDateString(),
        ]);
    }


    public function getPlanType(Request $request)
    {

        $seatNo = $request->seat_no;


        if ($request->learner_detail_id) {
            $customer_plan = LearnerDetail::where('id', $request->learner_detail_id)
                ->pluck('plan_type_id');
            $selectedPlan = LearnerDetail::where('id', $request->learner_detail_id)
                ->pluck('plan_id');
        } else {
            $customer_plan = LearnerDetail::where('seat_no', $seatNo)->where('learner_id', $request->user_id)
                ->pluck('plan_type_id');
            $selectedPlan = $this->getLearnersByLibrary()->where('learner_detail.seat_no', $seatNo)->where('learners.id', $request->user_id)
                ->pluck('plan_id');
        }


        // Step 1: Retrieve the plan_type_ids from learners for the given seat
        $filteredPlanTypes = PlanType::where('id', $customer_plan)->pluck('name', 'id');

        $planTypesRemovals = $this->getLearnersByLibrary()->where('learner_detail.seat_no', $seatNo)
            ->pluck('plan_type_id')
            ->toArray();


        // Step 2: Retrieve all plan_types as an associative array
        $planTypes = PlanType::pluck('name', 'id');



        // Step 3: Filter out the plan_types that match the retrieved plan_type_ids
        if (!$planTypesRemovals) {
            $filteredPlanTypes = $planTypes->reject(function ($name, $id) use ($planTypesRemovals) {
                return in_array($id, $planTypesRemovals);
            });
        }


        $selectedPlanName = Plan::where('id', $selectedPlan)->pluck('name', 'id');

        // Return the filtered plan types as JSON
        $selectedbothId = LearnerDetail::where('id', $request->learner_detail_id)->select('learner_id', 'plan_id', 'plan_type_id', 'plan_price_id','plan_end_date')->first();
        $transaction = LearnerTransaction::where('learner_detail_id', $request->learner_detail_id)->select('total_amount', 'locker_amount', 'discount_amount', 'global_discount_amount', 'paid_amount')->first();
        // the renew popup carries the manual discount forward, never an old global offer (docs/GLOBAL_DISCOUNT.md)
        if ($transaction) {
            $transaction->discount_amount = $transaction->manualDiscount();
            $transaction->makeHidden('global_discount_amount');
        }
        $learner = Learner::where('id', $selectedbothId->learner_id)->select('locker_no')->first();

        $branch = Branch::select('fixed_billing_date')
        ->where('id', getCurrentBranch())
        ->first();

        $hasFixedBilling = Branch::where('id', getCurrentBranch())
            ->whereNotNull('fixed_billing_date')
            ->exists();

        $fixedBillingDate = $branch?->fixed_billing_date;
        $start_date = \Carbon\Carbon::parse($selectedbothId->plan_end_date)->addDay()->format('Y-m-d');
       
        if ($hasFixedBilling ) {

            $PlanpPrice = getBillingCyclePrice($selectedbothId->plan_id,$selectedbothId->plan_type_id,$start_date);

        }else {

            $PlanpPrice = getPlanPrice($selectedbothId->plan_id,$selectedbothId->plan_type_id);

        }

        // The renew popup posts the booking total: a multi-shift booking's extra shifts are part of it (docs/ADVANCED_SHIFTS.md)
        $renewDetail = LearnerDetail::find($request->learner_detail_id);
        if ($renewDetail) {
            $extra = app(\App\Services\MultiShiftService::class)->carryTotal($renewDetail, $selectedbothId->plan_id, $start_date, getCurrentBranch());
            if ($extra > 0) {
                $PlanpPrice = round((float) $PlanpPrice + $extra, 2);
            }
        }
        $days=getChargeableDays($selectedbothId->plan_id, $start_date, getCurrentBranch());
        $previous_pending = LearnerTransaction::where(
        'learner_id',
        optional($selectedbothId)->learner_id
        )->sum('pending_amount') ?? 0;

        // [8] the learner's advance (extra paid earlier): the renew popup offers to use it (docs/LEARNER_ADVANCE.md)
        $advance = optional($selectedbothId)->learner_id ? app(\App\Services\LearnerAdvanceService::class)->balance((int) $selectedbothId->learner_id) : 0;

        return response()->json([$filteredPlanTypes, $selectedPlanName, $selectedbothId, $transaction, $learner,$PlanpPrice,$days,$previous_pending,$advance]);
    }
    public function getPrice(Request $request, PlanService $priceService)
    {
        if (!$request->plan_type_id || !$request->plan_id) {
            return response()->json(0);
        }

        $branchId = getCurrentBranch();

        $result = $priceService->calculatePrice(
            $request->plan_id,
            $request->plan_type_id,
            $request->plan_start_date,
            $branchId
        );

        // breakdown=1 (operation pages' bill): every shift on its own line, the total as above
        if ($request->boolean('breakdown')) {
            $type = PlanType::withoutGlobalScopes()->find((int) $request->plan_type_id);
            $slots = [];
            if ($request->filled('learner_id')) {
                $current = LearnerDetail::where('learner_id', (int) $request->learner_id)->latest('id')->first();
                if ($current) {
                    $dropIds = array_values(array_filter(array_map('intval', (array) $request->input('drop_slot_ids', []))));
                    $slots = app(\App\Services\MultiShiftService::class)->carryLines($current, $request->plan_id, $request->plan_start_date, $branchId, $dropIds);
                }
            }
            $main = round((float) $result['price'], 2);

            return response()->json([
                'total' => round($main + array_sum(array_column($slots, 'price')), 2),
                'main' => ['name' => (string) optional($type)->name, 'time' => $type ? __($type->timeLabel()) : '', 'price' => $main],
                'slots' => $slots,
            ]);
        }

        // Operation forms send learner_id: a multi-shift booking's extra shifts are part of its price
        if ($request->filled('learner_id')) {
            $current = LearnerDetail::where('learner_id', (int) $request->learner_id)->latest('id')->first();
            if ($current) {
                $dropIds = array_values(array_filter(array_map('intval', (array) $request->input('drop_slot_ids', []))));
                $extra = app(\App\Services\MultiShiftService::class)->carryTotal($current, $request->plan_id, $request->plan_start_date, $branchId, $dropIds);
                if ($extra > 0) {
                    return response()->json((string) round((float) $result['price'] + $extra, 2));
                }
            }
        }

        return response()->json($result['price']);
    }
    

    
    public function getPlanTypeSeatWise(Request $request, PlanService $service)
    {

        $seatNo = $request->seatNo;
        $branchId = getCurrentBranch();
        if (!$branchId && getLibraryId()) {
            $branchId = Branch::where('library_id', getLibraryId())->value('id');
        }

        $data = $service->getAvailablePlanTypes($seatNo, $branchId, $request->boolean('with_templates'));

        return response()->json($data);
    }

    // Timing helper for duration/free shift templates on the booking form: the allowed
    // window, what is already booked on the seat for the plan period, and the free gaps.
    public function shiftTimingWindows(Request $request, ShiftTimingService $shiftTiming)
    {
        $branchId = (int) getCurrentBranch();
        $template = PlanType::where('id', $request->input('plan_type_id'))->first();

        if (!$branchId || !$template || !$template->isTimedTemplate()) {
            return response()->json(['success' => false, 'message' => __('Shift not found.')], 404);
        }

        $seatNo = (int) $request->input('seat_no');
        $booked = collect();

        if ($seatNo > 0) {
            $startDate = Carbon::parse($request->input('plan_start_date') ?: today());
            $endDate = $request->filled('plan_id')
                ? Carbon::parse(getEndDate($request->input('plan_id'), $startDate, $branchId))
                : $startDate->copy();
            $booked = $shiftTiming->bookedWindows($branchId, $seatNo, $startDate, $endDate);
        }

        return response()->json([
            'success' => true,
            'mode' => $template->booking_mode,
            'slot_hours' => (float) $template->slot_hours,
            // its own time, or the library hours (00:00 – 00:00: any time of the day)
            'window' => ['start' => $template->bookingTimes()[0], 'end' => $template->bookingTimes()[1]],
            'library_hours' => $template->isAnyTime(),
            'booked' => $booked,
            'gaps' => $shiftTiming->freeGaps($template, $booked),
        ]);
    }

    public function getAvailableSeats(Request $request, SeatAvailabilityService $service)
    {
        $branchId = (int) ($request->input('branch_id') ?: getCurrentBranch());
        if (!$branchId && getLibraryId()) {
            $branchId = (int) (Branch::where('library_id', getLibraryId())->value('id') ?? 0);
        }

        if ($branchId <= 0) {
            return response()->json([]);
        }

        $branchHour = Hour::where('branch_id', $branchId)->first(['seats', 'hour']);
        $totalSeats = (int) ($branchHour->seats ?? 0);

        $availablePlanTypesBySeat = $service->getAvailablePlanTypesMap(
            $branchId,
            $totalSeats,
            $branchHour->hour ?? null,
            $request->boolean('with_templates')
        );

        $allSeats = collect(generateSeatNumbers());
        $newAvailableSeats = [];

        for ($seatNo = 1; $seatNo <= $totalSeats; $seatNo++) {
            $availablePlanTypes = $availablePlanTypesBySeat[$seatNo] ?? collect();
            if ($availablePlanTypes->isEmpty()) {
                continue;
            }

            $seatInfo = $allSeats->firstWhere('main', $seatNo) ?? [
                'main' => $seatNo,
                'display' => $seatNo,
            ];

            $newAvailableSeats[] = $seatInfo;
        }

        return response()->json($newAvailableSeats);
    }


    public function fetchCustomerData($customerId = null, $isRenew = false, $status, $detailStatus, $filters = [], $perPage = 10, $paginate = true)
    {


        $query = Learner::withTrashed()->with([
                'latestTransaction:id,pending_amount,total_amount,due_date,locker_amount'
            ])->leftJoin('learner_detail', 'learner_detail.learner_id', '=', 'learners.id')
            ->leftJoin('plans', 'learner_detail.plan_id', '=', 'plans.id')
            ->leftJoin('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id');

        if (getCurrentBranch() == 0) {
            $query->where('learners.library_id', getLibraryId())
                ->where('learner_detail.library_id', getLibraryId());
        } else {
            $query->where('learners.branch_id', getCurrentBranch())
                ->where('learner_detail.branch_id', getCurrentBranch())
                ->where('learners.library_id', getLibraryId())
                ->where('learner_detail.library_id', getLibraryId());
        }

        // Show only one learner_detail row per learner (prefer active detail, else
        // latest by id) — without this, a learner with multiple matching
        // learner_detail rows (e.g. several past expired plans) fans out into
        // duplicate rows in the join. Same rule as fetchLearnerData().
        $query->whereRaw("
            learner_detail.id = (
                SELECT ld2.id
                FROM learner_detail ld2
                WHERE ld2.learner_id = learners.id
                ORDER BY (ld2.status = 1) DESC, ld2.id DESC
                LIMIT 1
            )
        ");

        $query->select(
            'plan_types.name as plan_type_name',
            'plans.name as plan_name',
            'learner_detail.seat_no',
            'learners.*',
            'plan_types.start_time',
            'plan_types.end_time',
            'learner_detail.plan_start_date',
            'learner_detail.plan_end_date',
            'learner_detail.plan_type_id',
            'learner_detail.plan_id',
            'learner_detail.plan_price_id',
            'learner_detail.status as learner_detail_status',
            'plan_types.image',
            'learner_detail.is_paid',
            'learner_detail.payment_mode',
            'learner_detail.id as learner_detail_id',
            'learner_detail.exam_id'
        );



        //  Apply dynamic filters if provided
        if (!empty($filters)) {

            // Filter by Plan ID
            if (!empty($filters['plan_id'])) {
                $query->where('learner_detail.plan_id', $filters['plan_id']);
            }

            // Filter by Payment Status

            if (isset($filters['is_paid'])) {
                $query->where('learner_detail.is_paid', $filters['is_paid']);
            }

            // current-member lists never show a deleted learner (the past-bookings lists use historyQuery)
            if (!$customerId) {
                $query->whereNull('learners.deleted_at');
            }

            // If a status filter is provided, apply it and skip the default status conditions
            if (isset($filters['status'])) {

                if ($filters['status'] === 'active') {
                    // Only select active learners and details
                    $query->where('learners.status', 1)
                        ->where('learner_detail.status', 1);
                } elseif ($filters['status'] === 'expired') {
                    // Only select expired learners or details
                    $query->where('learners.status', 0)
                        ->where('learner_detail.status', 0);
                } elseif ($filters['status'] === 'about_to_expire') {
                    // Same rule as the dashboard (app/Helpers/expiry_helper.php)
                    applyAboutToExpireScope($query);
                } elseif ($filters['status'] === 'extended') {
                    // Plan ended but still inside the branch's extend days — same rule as the dashboard
                    applyExtensionScope($query);
                } elseif ($filters['status'] === 'non_expiry') {
                    // Current members on a non-expiry seat (renewed automatically, never expire)
                    $query->whereIn('learners.status', [1, 2])->whereIn('learner_detail.status', [1, 2])
                        ->where('learners.no_expiry', 1);
                }
            } else {

                // Apply default status conditions if no status filter is provided
                if ($status == 1 && $detailStatus == 1 && !empty($filters['include_future'])) {
                    // "All members": current members plus bookings that start on an upcoming date
                    $query->where(function ($q) {
                        $q->where(function ($cur) {
                            $cur->whereIn('learners.status', [1, 2])->whereIn('learner_detail.status', [1, 2]);
                        })->orWhere(function ($fut) {
                            $fut->where('learners.status', 0)->where('learner_detail.status', 0)
                                ->whereDate('learner_detail.plan_start_date', '>', today())
                                ->whereNull('learners.deleted_at');
                        });
                    });
                } elseif ($status == 1 && $detailStatus == 1) {
                    $query->whereIn('learners.status', [1, 2])->whereIn('learner_detail.status', [1, 2]);
                } else {
                    $query->where('learners.status', $status)->where('learner_detail.status', $detailStatus)->orderByDesc('learner_detail.id');
                }
            }

            // Filter by Payment Status (paid, pending_payment, failed_payment)
            if (!empty($filters['payment_filter'])) {
                if ($filters['payment_filter'] === 'pending_payment') {
                    $query->whereExists(function ($sub) {
                        $sub->selectRaw('1')
                            ->from('learner_transactions')
                            ->whereColumn('learner_transactions.learner_detail_id', 'learner_detail.id')
                            ->where('learner_transactions.pending_amount', '>', 0);
                    });
                    $query->orderByRaw('CASE WHEN learner_detail.status = 0 THEN 1 ELSE 0 END ASC');
                } elseif ($filters['payment_filter'] === 'paid') {
                    $query->where('learner_detail.is_paid', 1);
                } elseif ($filters['payment_filter'] === 'failed_payment') {
                    $query->where('learner_detail.is_paid', 0);
                }
            }

            if (!empty($filters['seat_no'])) {

                $query->where('learner_detail.seat_no', $filters['seat_no']);
            }

            // Search by Name, Mobile, or Email
            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $encryptdata = encryptData($search);
                $query->where(function ($q) use ($search, $encryptdata) {
                    $q->where('learners.name', 'LIKE', "%{$search}%")
                        ->orWhere('learners.mobile', 'LIKE', "%{$encryptdata}%")
                        ->orWhere('learners.seat_no', 'LIKE', "%{$search}%")
                        ->orWhere('learners.email', $encryptdata); // 🔍 Exact match for encrypted email
                });
            }

            if (!empty($filters['future_booking'])) {
                $query->whereDate('learner_detail.plan_start_date', '>', today())->whereNull('learners.deleted_at');
            }
        } else {

            // Apply default status conditions if no filters are provided
            $query->where('learners.status', $status)
                ->where('learner_detail.status', $detailStatus);
        }


        // If fetching a specific customer
        if ($customerId) {


            $query->where('learners.id', $customerId);

            // Handle renew cases
            if ($isRenew) {
                $query->selectRaw('learner_detail.learner_id, learner_detail.plan_start_date, learner_detail.join_date, learner_detail.plan_end_date, learner_detail.plan_type_id, learner_detail.plan_id, learner_detail.plan_price_id, learner_detail.status, 1 as is_renew ,learner_detail.exam_id');
            } else {
                $query->selectRaw('learner_detail.learner_id, learner_detail.plan_start_date, learner_detail.join_date, learner_detail.plan_end_date, learner_detail.plan_type_id, learner_detail.plan_id, learner_detail.plan_price_id, learner_detail.status, 0 as is_renew ,learner_detail.exam_id');
            }

            $customer = $query->firstOrFail();

            if ($customer) {
                // Format start and end time
                $customer->start_time = Carbon::parse($customer->start_time)->format('g:i A');
                $customer->end_time = Carbon::parse($customer->end_time)->format('g:i A');
            }

            return $customer;
        }
        // 🔹 Get sorting values from request (default = seat_no asc)
        $sortBy = request()->get('sort_by', 'seat_no');
        $sortOrder = request()->get('sort_order', 'asc');

        // Map sort_by to real columns
        $sortableColumns = [
            'seat_no' => 'learner_detail.seat_no',
        ];

        if (array_key_exists($sortBy, $sortableColumns)) {
            if ($sortBy === 'seat_no') {
                // NULL values go last
                $query->orderByRaw('learner_detail.seat_no IS NULL')
                    ->orderByRaw('CAST(learner_detail.seat_no AS UNSIGNED) ' . $sortOrder);
            } else {
                $query->orderBy($sortableColumns[$sortBy], $sortOrder);
            }
        } else {
            // Default fallback with NULL last
            $query->orderByRaw('learner_detail.seat_no IS NULL')
                ->orderByRaw('CAST(learner_detail.seat_no AS UNSIGNED) ASC');
        }

        return $paginate
            ? $query->paginate($perPage)->withQueryString()
            : $query->get();
    }

    public function fetchLearnerData($customerId = null, $isRenew = false, $status, $detailStatus, $filters = [], $perPage = 5, $paginate = true)
    {
        $includeExpired = !empty($filters['include_expired']);

        $query = $includeExpired ? Learner::withTrashed() : Learner::query();

        $query->leftJoin('learner_detail', 'learner_detail.learner_id', '=', 'learners.id')
            ->leftJoin('plans', 'learner_detail.plan_id', '=', 'plans.id')
            ->leftJoin('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id');

        if (getCurrentBranch() == 0) {
            $query->where('learners.library_id', getLibraryId())
                ->where('learner_detail.library_id', getLibraryId());
        } else {
            $query->where('learners.branch_id', getCurrentBranch())
                ->where('learner_detail.branch_id', getCurrentBranch())
                ->where('learners.library_id', getLibraryId())
                ->where('learner_detail.library_id', getLibraryId());
        }

        if (!$includeExpired && empty($filters['status'])) {
            $extendDay = getExtendDays();
            $today = date('Y-m-d');
            $query->whereNull('learners.deleted_at')
                ->whereIn('learners.status', [1, 2])
                ->whereIn('learner_detail.status', [1, 2])
                ->where(function ($q) use ($extendDay, $today) {
                    $q->where('learners.no_expiry', 1)
                        ->orWhere('learners.frozen_status', 1)
                        ->orWhere('learner_detail.plan_end_date', '>=', $today)
                        ->orWhereRaw("DATE_ADD(learner_detail.plan_end_date, INTERVAL ? DAY) >= ?", [$extendDay, $today]);
                })
                ->whereRaw("NOT EXISTS (
                    SELECT 1 FROM learner_operations_log lo 
                    WHERE lo.learner_detail_id = learner_detail.id 
                    AND lo.operation IN ('closeSeat', 'deleteSeat')
                )");
        }

        // Show only one learner_detail row per learner:
        // prefer active detail (status=1), otherwise latest by id.
        $query->whereRaw("
            learner_detail.id = (
                SELECT ld2.id
                FROM learner_detail ld2
                WHERE ld2.learner_id = learners.id
                ORDER BY (ld2.status = 1) DESC, ld2.id DESC
                LIMIT 1
            )
        ");

        $query->select(
            'plan_types.name as plan_type_name',
            'plans.name as plan_name',
            'learner_detail.seat_no',
            'learners.*',
            'plan_types.start_time',
            'plan_types.end_time',
            'learner_detail.plan_start_date',
            'learner_detail.plan_end_date',
            'learner_detail.plan_type_id',
            'learner_detail.plan_id',
            'learner_detail.plan_price_id',
            'learner_detail.status as learner_detail_status',
            'plan_types.image',
            'learner_detail.is_paid',
            'learner_detail.payment_mode',
            'learner_detail.id as learner_detail_id'
        )->orderBy('learner_detail_status', 'DESC');


        if (!empty($filters['plan_id'])) {
            $query->where('learner_detail.plan_id', $filters['plan_id']);
        }

        if (isset($filters['is_paid']) && $filters['is_paid'] !== '') {
            $query->where('learner_detail.is_paid', $filters['is_paid']);
        }

        if (!empty($filters['seat_no'])) {
            $query->where('learner_detail.seat_no', $filters['seat_no']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $encryptdata = encryptData($search);
            $query->where(function ($q) use ($search, $encryptdata) {
                $q->where('learners.name', 'LIKE', "%{$search}%")
                    ->orWhere('learners.mobile', 'LIKE', "%{$encryptdata}%")
                    ->orWhere('learners.seat_no', 'LIKE', "%{$search}%")
                    ->orWhere('learners.email', $encryptdata);
            });
        }

        return $paginate
            ? $query->paginate($perPage)->withQueryString()
            : $query->get();
    }

     public function userUpdate(Request $request, $id = null)
    {

        $learner = Learner::find($id);

        $validator = $this->validateCustomer($request);

        $validator = Validator::make($request->all(), array_merge($validator->getRules(), [
            'email' => [
                'required',
                'email',
                Rule::unique('learners')->where(function ($query) use ($request) {
                    return $query->where('library_id', getLibraryId());
                })->ignore($learner->id),
            ],

        ]));

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            } else {
                return redirect()->back()->withErrors($validator)->withInput();
            }
        }

        $user_id = $id ?: $request->input('user_id');
        $customer = Learner::findOrFail($user_id);
        if ($customer->seat_no) {
            // Fetch existing bookings for the same seat
            $existingBookings = $this->getLearnersByLibrary()->where('seat_no', $customer->seat_no)
                ->where('learners.id', '!=', $customer->id) // Exclude the current booking
                ->where('learner_detail.status', 1)
                ->get();

            // Determine hours based on plan_type_id

            $planType = PlanType::find($request->plan_type_id);
            $startTime = $planType->start_time;
            $endTime = $planType->end_time;
            $hours = $planType->slot_hours;

            // Check for overlaps with existing bookings
            foreach ($existingBookings as $booking) {
                $bookingPlanType = PlanType::find($booking->plan_type_id);

                if ($bookingPlanType) {
                    $bookingStartTime = $bookingPlanType->start_time;
                    $bookingEndTime = $bookingPlanType->end_time;


                    if (
                        ($startTime < $bookingEndTime && $endTime > $bookingStartTime) ||
                        ($endTime > $bookingStartTime && $startTime < $bookingEndTime)
                    ) {
                        return redirect()->back()->with('error', __('The selected plan type overlaps with an existing booking.'));
                    }
                }
            }


            $first_record = Hour::first();
            $total_hour = $first_record ? $first_record->hour : 0;

            if ($total_hour === 0) {
                return redirect()->back()->with('error', __('Total available hours not set.'));
            }

            // Calculate total hours booked on this seat
            $total_cust_hour = Learner::where('library_id', getLibraryId())->where('seat_no', $customer->seat_no)->where('status', 1)->sum('hours');

            // Check if the selected plan type exceeds available hours
            if ($hours > ($total_hour - ($total_cust_hour - $customer->hours))) {
                return redirect()->back()->with('error', __('You cannot select this plan type as it exceeds the available hours.'));
            } else {
                $plan_type = $request->plan_type_id;
            }
        }
        // Calculate new plan_end_date by adding duration to the current plan_end_date
        $months = Plan::where('id', $request->plan_id)->value('plan_id');
        $duration = $months ?? 0;
        $currentEndDate = Carbon::parse($customer->plan_end_date);
        $start_date = Carbon::parse($request->input('plan_start_date'));
        if ($request->input('plan_end_date')) {
            $newEndDate = Carbon::parse($request->input('plan_end_date'));
        } elseif ($request->input('plan_start_date')) {
            $start_date = Carbon::parse($request->input('plan_start_date'));
            $newEndDate = $start_date->copy()->addMonths($duration);
        } else {

            $newEndDate = $currentEndDate->addMonths($duration);
        }
        // Handle the file upload
        if ($request->hasFile('id_proof_file')) {
            $id_proof_file = $request->file('id_proof_file');
            $id_proof_fileNewName = "id_proof_file_" . time() . "_" . $id_proof_file->getClientOriginalName();

            $destinationFolder = public_path('upload/id_proof_file');
            if (!File::exists($destinationFolder)) {
                File::makeDirectory($destinationFolder, 0777, true);
            }
            $id_proof_file->move($destinationFolder, $id_proof_fileNewName);
            $id_proof_filePath = 'public/upload/id_proof_file/' . $id_proof_fileNewName;

            $customer->id_proof_file = $id_proof_filePath;
        }

        // Update customer details only if the field is provided
        $customer->name = $request->input('name', $customer->name);
        $customer->mobile = $request->input('mobile', $customer->mobile);
        $customer->email = $request->input('email', $customer->email);
        $customer->dob = $request->input('dob', $customer->dob);

        $customer->id_proof_name = $request->input('id_proof_name', $customer->id_proof_name);
        $customer->hours = $hours;
        $customer->save();

        $LearnerDetail = LearnerDetail::where('learner_id', $customer->id)->first();
        if ($LearnerDetail) {
            if ($request->input('plan_start_date')) {
                $LearnerDetail->plan_start_date = $start_date;
            }
            $LearnerDetail->plan_id = $request->input('plan_id');
            $LearnerDetail->plan_type_id = $plan_type;
            $LearnerDetail->plan_price_id = $request->input('plan_price_id');
            $LearnerDetail->plan_end_date = $newEndDate->toDateString();
            $LearnerDetail->payment_mode = $request->input('payment_mode');
            $LearnerDetail->save();
        }
        $learnerTransaction = LearnerTransaction::where('learner_detail_id', $request->learner_detail_id)->first();
        if ($learnerTransaction) {
            $learnerTransaction->total_amount = $request->input('plan_price_id');
            $learnerTransaction->paid_amount = $request->input('plan_price_id');
            $learnerTransaction->pending_amount = 0;
        }

        $this->learnerStatusUpdate($customer->id);
        // $this->dataUpdate();
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('Learner updated successfully!'),
            ], 200);
        } else {
            return redirect()->route('learners')->with('success', __('Learner updated successfully.'));
        }
    }
    // Members list statuses that list past bookings (historyQuery) or upcoming ones (future bookings)
    private const LIST_HISTORY = ['history', 'expired', 'closed', 'deleted'];
    private const LIST_FUTURE = 'future';

    /**
     * The members list for the request's filters: current members, or past bookings
     * (expired / closed / deleted / all history), or future bookings.
     *
     * @return array{0: mixed, 1: string} rows (paginated or a collection) and the list mode
     */
    private function listLearners(Request $request, bool $paginate)
    {
        $status = (string) $request->get('status', '');
        $filters = [
            'plan_id' => $request->get('plan_id'),
            'is_paid' => $request->get('is_paid'),
            // null when not chosen: fetchCustomerData() then keeps its default "current members" rule
            'status'  => $status !== '' ? $status : null,
            'search'  => $request->get('search'),
            'seat_no'  => $request->get('seat_no'),
            'payment_filter' => $request->get('payment_filter'),
        ];

        if (in_array($status, self::LIST_HISTORY, true)) {
            $query = $this->historyQuery($filters, $status);
            return [$paginate ? $query->paginate(15)->withQueryString() : $query->get(), 'history'];
        }

        if ($status === self::LIST_FUTURE) {
            $filters['status'] = null;
            $filters['future_booking'] = true;
            return [$this->fetchCustomerData(null, false, 0, 0, $filters, 15, $paginate), 'future'];
        }

        // "All members" (no status / payment filter) lists future bookings alongside current members
        $filters['include_future'] = $status === '' && empty($filters['payment_filter']);

        return [$this->fetchCustomerData(null, false, 1, 1, $filters, 15, $paginate), 'current'];
    }

    public function learnerList(Request $request)
    {
        [$learners, $lmlMode] = $this->listLearners($request, true);

        $rowContext = $this->learnerService->buildLearnerListRowContext($learners->getCollection());

        // tile counts for the past-booking filters, from the same query the list uses
        $lmlPastCounts = [];
        foreach (['expired', 'closed', 'deleted'] as $kind) {
            $lmlPastCounts[$kind] = $this->historyQuery([], $kind)->count();
        }
        $lmlPastCounts['future'] = $this->fetchCustomerData(null, false, 0, 0, ['status' => null, 'future_booking' => true], 1, true)->total();

        // tile counts for the current-member filters: the exact query each tile opens, so a tile
        // never says 0 while its list has members (or the other way round)
        $lmlCounts = [];
        $lmlCountFilters = [
            'all' => ['status' => null, 'include_future' => true],
            'active' => ['status' => 'active'],
            'about_to_expire' => ['status' => 'about_to_expire'],
            'extended' => ['status' => 'extended'],
            'non_expiry' => ['status' => 'non_expiry'],
            'pending_payment' => ['status' => null, 'payment_filter' => 'pending_payment'],
        ];
        foreach ($lmlCountFilters as $key => $f) {
            $lmlCounts[$key] = $this->fetchCustomerData(null, false, 1, 1, $f, 1, true)->total();
        }

        $today = Carbon::today()->format('Y-m-d');
        $extendDay = (int) getExtendDays();
        $hasPendingSyncLearners = LearnerDetail::where('library_id', getLibraryId())
            ->when(getCurrentBranch(), function ($q) {
                $q->where('branch_id', getCurrentBranch());
            })
            ->where(function ($q) use ($today, $extendDay) {
                $q->where(function ($sub) use ($today, $extendDay) {
                    $sub->where('status', 1)
                        ->whereRaw("DATE_ADD(plan_end_date, INTERVAL ? DAY) <= ?", [$extendDay, $today]);
                })->orWhere(function ($sub) use ($today) {
                    $sub->where('status', 0)
                        ->where('plan_start_date', '<=', $today)
                        ->where('plan_end_date', '>', $today);
                });
            })
            ->exists();

        return view('learner.learner', compact('learners', 'rowContext', 'hasPendingSyncLearners', 'lmlMode', 'lmlPastCounts', 'lmlCounts'));
    }

    public function syncStatus()
    {
        try {
            $this->dataUpdate();
            return response()->json([
                'success' => true,
                'message' => __('Learner statuses recalculated and synchronized successfully!')
            ]);
        } catch (\Exception $e) {
            \Log::error("Sync Learner Status Error: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('Failed to sync learner statuses.')
            ], 500);
        }
    }

    public function learnerListPdf(Request $request)
    {
        [$learners] = $this->listLearners($request, false);

        $rowContext = $this->learnerService->buildLearnerListRowContext($learners);

        $pdf = PDF::loadView('learner.learner_list_pdf', compact('learners', 'rowContext'))->setPaper('a4', 'landscape');

        return $pdf->download('learner_list_' . date('Y-m-d_His') . '.pdf');
    }
    public function learnerSearch(Request $request)
    {
        $search = trim((string)$request->get('search'));
        $includeExpired = $request->boolean('include_expired');

        // If nothing in search bar, do not query or return records
        if ($search === '') {
            $learners = null;
            $rowContext = [];
            return view('learner.learner-search', compact('learners', 'rowContext'));
        }

        $filters = [
            'search'          => $search,
            'include_expired' => $includeExpired,
        ];

        $paginate = true;

        $learners = $this->fetchLearnerData(null, false, 1, 1, $filters, $perPage = 10, $paginate);

        $rowContext = $this->learnerService->buildLearnerListRowContext($learners->getCollection());

        return view('learner.learner-search', compact('learners', 'rowContext'));
    }

    // The history page now lives in the members list (status=history|expired|closed|deleted)
    public function learnerHistory(Request $request)
    {
        $query = $request->except(['status']);
        $query['status'] = in_array($request->get('status'), self::LIST_HISTORY, true) ? $request->get('status') : 'history';

        return redirect()->route('learners', $query);
    }

    /**
     * Past bookings, newest first: each member's latest booking that has started, when the member
     * is inactive (expired or closed) or deleted. $kind narrows it: expired (inactive, not closed),
     * closed (latest operation closeSeat), deleted (soft-deleted member), history (all of them).
     */
    private function historyQuery(array $filters, string $kind = 'history')
    {

        $latestDetail = LearnerDetail::withTrashed()
            ->selectRaw('MAX(id) as id, learner_id')
            ->groupBy('learner_id');

        $query = Learner::withTrashed()
            ->leftJoinSub($latestDetail, 'latest', function ($join) {
                $join->on('learners.id', '=', 'latest.learner_id');
            })
            ->leftJoin('learner_detail', 'learner_detail.id', '=', 'latest.id')
            ->leftJoin('plans', 'learner_detail.plan_id', '=', 'plans.id')
            ->leftJoin('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')
            ->where(function ($q) {
                $q->where('learner_detail.plan_start_date', '<=', date('Y-m-d'))
                    ->orWhereNull('learner_detail.plan_start_date')
                    ->orWhereNotNull('learners.deleted_at');
            });

        if (getCurrentBranch() == 0) {
            $query->where('learners.library_id', getLibraryId());
        } else {
            $query->where('learners.branch_id', getCurrentBranch())
                ->where('learners.library_id', getLibraryId());
        }

        $query->select(
            'plan_types.name as plan_type_name',
            'plans.name as plan_name',
            'learner_detail.seat_no',
            'learners.*',
            'plan_types.start_time',
            'plan_types.end_time',
            'learner_detail.plan_start_date',
            'learner_detail.plan_end_date',
            'learner_detail.plan_type_id',
            'learner_detail.plan_id',
            'learner_detail.plan_price_id',
            'learner_detail.status as learner_detail_status',
            'plan_types.image',
            'learner_detail.is_paid',
            'learner_detail.payment_mode',
            'learner_detail.id as learner_detail_id'
        );

        // Apply dynamic filters if provided
        if (!empty($filters['plan_id'])) {
            $query->where('learner_detail.plan_id', $filters['plan_id']);
        }

        if (isset($filters['is_paid']) && $filters['is_paid'] !== '') {
            $query->where('learner_detail.is_paid', $filters['is_paid']);
        }

        if (!empty($filters['seat_no'])) {
            $query->where('learner_detail.seat_no', $filters['seat_no']);
        }

        // latest operation on the booking: tells a closed seat from an expired one
        $lastOp = "(select lol.operation from learner_operations_log lol where lol.learner_detail_id = learner_detail.id order by lol.id desc limit 1)";
        if ($kind === 'deleted') {
            $query->whereNotNull('learners.deleted_at');
        } elseif ($kind === 'closed') {
            $query->whereNull('learners.deleted_at')->whereRaw("$lastOp = 'closeSeat'");
        } elseif ($kind === 'expired') {
            $query->whereNull('learners.deleted_at')->where('learners.status', 0)
                ->whereRaw("($lastOp is null or $lastOp <> 'closeSeat')");
        } else {
            $query->where(function ($q) {
                $q->where('learners.status', 0)
                    ->orWhereNotNull('learners.deleted_at');
            });
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $encryptdata = encryptData($search);
            $query->where(function ($q) use ($search, $encryptdata) {
                $q->where('learners.name', 'LIKE', "%{$search}%")
                    ->orWhere('learners.learner_no', 'LIKE', "%{$search}%")
                    ->orWhere('learners.mobile', 'LIKE', "%{$encryptdata}%")
                    ->orWhere('learners.seat_no', 'LIKE', "%{$search}%")
                    ->orWhere('learner_detail.seat_no', 'LIKE', "%{$search}%")
                    ->orWhere('learners.email', $encryptdata);
            });
        }

        return $query->orderByDesc('learners.id');
    }


    public function getUser(Request $request, $id = null)
    {

        $customerId = $request->id ?? $id;

        $is_renew = $this->learnerService->getRenewalStatus($customerId);

        $status = DB::table('learners')->where('id', $customerId)->value('status') ?? 1;
        $detail = DB::table('learner_detail')->where('learner_id', $customerId)->orderBy('id', 'DESC')->first();
        $detailStatus = $detail?->status ?? 1;
        $available_seat = $this->learnerService->getAvailableSeats();

        $customer = $this->fetchCustomerData($customerId, $is_renew, $status, $detailStatus, $perPage = 10, $paginate = false);
        
        $currentTransaction = currentTransaction($customer->learner_detail_id);
        $lockerAmount = (float) (optional($currentTransaction)->locker_amount ?? 0);
        $hasLocker = $lockerAmount > 0 ? 'yes' : 'no';
        $discountAmount = optional($currentTransaction)->discount_amount ?? null;
        $selectedDiscountType = $discountAmount ? 'amount' : '';
        $today = \Carbon\Carbon::now();
        if($hasLocker === 'yes'){
            $locker_amt=$lockerAmount;
        }else{
            $locker_amt=0;
        }

        if ($request->expectsJson() || $request->has('id')) {
            return response()->json($customer);
        }

        $view = $request->routeIs('learners.edit.plan')
            ? 'learner.edit-plan'
            : 'learner.learnerEdit';

        // Edit Plan window of the branch (Branches → "Edit Plan"), counted from the plan start
        $editPlanDays = editPlanDays($customer->branch_id ?? null);
        $editPlanOpen = planStartWindowOpen($customer->plan_start_date, $editPlanDays);

        return view($view, compact('customer', 'available_seat','hasLocker','discountAmount','selectedDiscountType','today','locker_amt','editPlanDays','editPlanOpen'));
    }
    public function showLearner(Request $request, $id = null)
    {

        $customerId = $request->id ?? $id;
        // Single source of truth for "does this learner already have a queued next
        // plan" - shared by web and app since both branches of this method (JSON vs
        // blade, below) render from the same $customer array.
        $is_renew_update = ! $this->learnerLifecycleService->shouldShowRenewOption($customerId);
        $is_renew = $is_renew_update ? 1 : 0;



        $available_seat = $this->learnerService->getAvailableSeats();
        $customer_status = Learner::where('id', $customerId)->first();

        $status = $customer_status->status ?? 0;
        $detailStatus = $customer_status->status ?? 0;
        $customer = $this->fetchCustomerData($customerId, $is_renew, $status, $detailStatus);

        //renew History
        $renew_detail = LearnerDetail::where('learner_detail.learner_id', $customerId)
            ->with(['plan', 'planType'])
            ->get();

        //seat history

        if ($customer->seat_no) {
            $seat_history = $this->getAllLearnersByLibrary()
                ->where('seat_no', $customer->seat_no)
                ->where('id', '!=', $customerId)
                ->get();
        } else {
            $seat_history = null;
        }


        $transaction = LearnerTransaction::where('learner_id', $customerId)->where('learner_detail_id', $customer->learner_detail_id)
            ->orderBy('id', 'DESC')
            ->first();



        $all_transactions = LearnerTransaction::where('learner_id', $customerId)->where('is_paid', 1)->get();


        $customer['renew_update'] = $is_renew_update;
        if (isset($transaction) && $transaction->pending_amount > 0 &&  overdue($customerId, $transaction->pending_amount)) {
            $customer['pending'] = $transaction->pending_amount;
            $customer['overdue'] = "Overdue";
        } elseif (isset($transaction) && $transaction->pending_amount > 0) {
            $customer['pending'] = $transaction->pending_amount;
            $customer['overdue'] = '';
        } else {
            $customer['pending'] = '';
            $customer['overdue'] = '';
        }
        $customer['floor_seat_no'] = getSeatDisplayShortFloorName($customer->seat_no);

        // Multi-shift booking: every seat and shift of the booking (docs/ADVANCED_SHIFTS.md)
        $multiDetail = LearnerDetail::find($customer->learner_detail_id);
        if ($multiDetail && $multiDetail->slots()->exists()) {
            $multi = app(\App\Services\MultiShiftService::class)->describe(
                $multiDetail,
                (string) ($customer['floor_seat_no'] ?: $customer->seat_no),
                (string) ($customer->plan_type_name ?? '')
            );
            $customer['multi_seats'] = $multi['seats'];
            $customer['multi_shifts'] = $multi['shifts'];
            $customer['multi_count'] = $multi['count'];
            $slotRows = $multiDetail->slots()->with('planType')->orderBy('id')->get();
            $customer['extra_shifts'] = $slotRows->map(fn ($s) => [
                    'id' => $s->id,
                    'seat' => (string) (getSeatDisplayShortFloorName($s->seat_no) ?? $s->seat_no),
                    'shift' => optional($s->planType)->name ?? '',
                ])->values();

            // Every shift of the booking for the details drawer: seat, timing and its share of the fee
            $fmtTime = fn ($t) => $t ? Carbon::parse($t)->format(Carbon::parse($t)->format('i') === '00' ? 'g A' : 'g:i A') : '';
            $mainType = PlanType::withoutGlobalScopes()->find($multiDetail->plan_type_id);
            $customer['shifts'] = collect([[
                'seat' => (string) ($customer['floor_seat_no'] ?: $customer->seat_no),
                'shift' => (string) ($customer->plan_type_name ?? ''),
                'time' => $mainType ? ($mainType->isAnyTime() ? $mainType->timeLabel() : trim($fmtTime($mainType->start_time) . ' – ' . $fmtTime($mainType->end_time), ' –')) : '',
                'price' => round((float) $multiDetail->plan_price_id - (float) $slotRows->sum('price'), 2),
            ]])->merge($slotRows->map(fn ($s) => [
                'seat' => (string) (getSeatDisplayShortFloorName($s->seat_no) ?? $s->seat_no),
                'shift' => optional($s->planType)->name ?? '',
                'time' => $s->planType ? trim($fmtTime($s->planType->start_time) . ' – ' . $fmtTime($s->planType->end_time), ' –') : '',
                'price' => (float) $s->price,
            ]))->values();
        }
        $customer['seat_status'] = getUserStatusWithSpan($customer->plan_end_date, $customer->learner_id);
        $customer['pending_amount_num'] = isset($transaction) ? (float)($transaction->pending_amount ?? 0) : 0;
        // advance: paid over the bills, kept for the next renewal (docs/LEARNER_ADVANCE.md)
        $customer['advance_amount_num'] = max(0, app(\App\Services\LearnerAdvanceService::class)->balance((int) $customerId) - app(\App\Services\LearnerAdvanceService::class)->pending((int) $customerId));

        $planStatusDetails = getPlanStatusDetails($customer->plan_end_date);
        $customer['diff_in_days'] = $planStatusDetails['diff_in_days'] ?? 999;
        $customer['diff_extend_day'] = $planStatusDetails['diff_extend_day'] ?? 999;

        $startDateStr = $customer->plan_start_date ?? $customer->join_date ?? $customer->created_at;
        $startDate = $startDateStr ? \Carbon\Carbon::parse($startDateStr)->startOfDay() : \Carbon\Carbon::today();
        $customer['days_since_start'] = (int) $startDate->diffInDays(\Carbon\Carbon::today(), false);

        $learner_request = DB::table('learner_request')->where('learner_id', $customerId)->get();

        $learnerlog = $this->buildLearnerActivityLog($customerId);

        $rowContext = $this->learnerService->buildLearnerListRowContext(collect([$customer]));
        $rowContextData = $rowContext[$customer->learner_detail_id] ?? [];

        $value = $customer;
        $learner_detail_id = $value->learner_detail_id;
        $planStatus = $planStatusDetails;
        $transaction = $rowContextData['transaction'] ?? $transaction;
        $totalPendingAmt = $rowContextData['total_pending'] ?? (isset($transaction) ? (float)($transaction->pending_amount ?? 0) : 0);
        $totalExtraAmt = $rowContextData['total_extra'] ?? 0;
        $paybleRefundAmt = $rowContextData['payble_refund'] ?? 0;
        $overdueFlag = $rowContextData['overdue'] ?? false;
        $canRenewFlag = $rowContextData['can_renew'] ?? (!$is_renew_update);

        $due_date = $rowContextData['due_date'] ?? ($transaction->due_date ?? null);
        $today = \Carbon\Carbon::now();
        $learner_id = $value->id;

        $hiddenFields = toggleHideField();
        $currentBranchName = getCurrentBranchName();
        $isNotificationActive = notificationActive();
        $isWabaNotificationActive = $isNotificationActive && wabaNotificationActive();
        $isTextNotificationActive = $isNotificationActive && textNotificationActive();

        $actionsHtml = view('learner.partials.learner-actions', [
            'isModal' => true,
            'value' => $value,
            'learner_id' => $learner_id,
            'learner_detail_id' => $learner_detail_id,
            'today' => $today,
            'hiddenFields' => $hiddenFields,
            'currentBranchName' => $currentBranchName,
            'isNotificationActive' => $isNotificationActive,
            'isWabaNotificationActive' => $isWabaNotificationActive,
            'isTextNotificationActive' => $isTextNotificationActive,
            'canRenewFlag' => $canRenewFlag,
            'overdueFlag' => $overdueFlag,
            'planStatus' => $planStatus,
            'transaction' => $transaction,
            'totalPendingAmt' => $totalPendingAmt,
            'totalExtraAmt' => $totalExtraAmt,
            'due_date' => $due_date,
            'paybleRefundAmt' => $paybleRefundAmt,
        ])->render();

        $customer['actions_html'] = $actionsHtml;
        // renewal window of the learner's branch (renewWindowDays()); the seat popup JS reads it too
        $customer['renew_window_days'] = renewWindowDays($customer->branch_id ?? null);
        // Change Plan / Edit Plan windows (days from the plan start); the seat popup JS reads them too
        $customer['change_plan_days'] = changePlanDays($customer->branch_id ?? null);
        $customer['edit_plan_days'] = editPlanDays($customer->branch_id ?? null);
        // locker info for the drawer (docs/LOCKERS.md): no. with the branch's series, fee on the current bill
        // lockers off for the branch (Branches → Lockers): the drawer shows no locker group
        $lockersOn = lockerEnabled($customer->branch_id ?? null);
        $customer['locker_label'] = $lockersOn && !empty($customer->locker_no) ? lockerLabel($customer->locker_no, $customer->branch_id ?? null) : null;
        $customer['locker_amount_num'] = $lockersOn ? (float) (optional($transaction)->locker_amount ?? 0) : 0;
        $customer['can_renew_membership'] = ($planStatus['diff_extend_day'] >= 0 && $canRenewFlag && (int)($customer->frozen_status ?? 0) !== 1 && $planStatus['diff_in_days'] <= $customer['renew_window_days'] && auth()->user()->can('has-permission', 'Renew Seat'));

        if ($request->expectsJson() || $request->has('id')) {
            return response()->json($customer);
        } else {
            return view('learner.learnershow', compact('customer', 'available_seat', 'renew_detail', 'seat_history', 'transaction', 'all_transactions', 'learner_request', 'learnerlog'));
        }
    }
   

    public function getSwapUser($id, SeatAvailabilityService $seatAvailability)
    {
        $customerId = $id;
        $customer = $this->fetchCustomerData($customerId, false, $status = 1, $detailStatus = 1, $perPage = 10, $paginate = false);

        if (! $customer) {
            return redirect()->back()->with('error', __('Learner not found.'));
        }

        $branchId = $customer->branch_id ?? getCurrentBranch();
        $totalSeats = (int) (Hour::withoutGlobalScopes()->where('branch_id', $branchId)->value('seats') ?? 0);

        $newAvailableSeats = collect();
        if ($totalSeats > 0 && ! empty($customer->plan_type_id)) {
            $codeMap = $seatAvailability->getSwapSeatStatusCodesMap(
                (int) $customer->id,
                (int) $customer->plan_type_id,
                $totalSeats
            );

            $allSeats = collect(generateSeatNumbers());

            foreach ($codeMap as $seatNo => $code) {
                if ($code === 1) {
                    $seatInfo = $allSeats->firstWhere('main', $seatNo) ?? [
                        'main' => $seatNo,
                        'display' => 'Seat No - '.$seatNo,
                    ];
                    $newAvailableSeats->push($seatInfo);
                }
            }
        }

        return view('learner.swap', compact('customer', 'newAvailableSeats'));
    }

    public function seatHistory()
    {

        $today = Carbon::today();
        $first_record = Hour::where('branch_id', getCurrentBranch())->first();
        $total_seats = $first_record ? $first_record->seats : 0;

        $seats = [];

        for ($seatNo = 1; $seatNo <= $total_seats; $seatNo++) {
            // Fetch learners for this seat including trashed details
            $learners = \App\Services\SeatSlotQuery::get(Learner::join('learner_detail', function ($join) {
                        $join->on('learner_detail.learner_id', '=', 'learners.id')
                            ->where('learner_detail.status', 1);
                    })
                ->where('learners.branch_id', getCurrentBranch())
                ->where('learner_detail.seat_no', $seatNo)
                ->select(
                    'learners.*',
                    'learner_detail.seat_no',
                    'learner_detail.plan_start_date',
                    'learner_detail.plan_end_date',
                    'learner_detail.plan_type_id',
                    'learner_detail.plan_id',
                    'learner_detail.join_date',
                    'learner_detail.plan_price_id',
                    'learner_detail.status as learner_detail_status',
                    'learner_detail.is_paid',
                    'learner_detail.learner_id',
                    'learner_detail.payment_mode',
                    'learner_detail.id as learner_detail_id',
                ));

            $activeLearners = $learners->where('status', 1)->where('learner_detail_status', 1);
            // $expiredLearners = $learners->where('status', 0);

            $seat = new \stdClass();
            $seat->seat_no = $seatNo;
            $seat->learners = $activeLearners;

            if ($activeLearners->isNotEmpty()) {
                $seat->status = 'booked';
            } else {
                $seat->status = 'available';
            }

            $seats[] = $seat;
        }


        $generalLearners = Learner::join('learner_detail', function ($join) {
                            $join->on('learner_detail.learner_id', '=', 'learners.id')
                                ->where('learner_detail.status', 1);
                        })
                        ->where('learners.branch_id', getCurrentBranch())
                        ->whereNull('learner_detail.seat_no')
                    ->select(
                            'learners.*',
                            'learner_detail.seat_no',
                            'learner_detail.plan_start_date',
                            'learner_detail.plan_end_date',
                            'learner_detail.plan_type_id',
                            'learner_detail.plan_id',
                            'learner_detail.plan_price_id',
                            'learner_detail.status as learner_detail_status',
                            'learner_detail.is_paid',
                            'learner_detail.payment_mode',
                            'learner_detail.join_date',
                            'learner_detail.learner_id',
                            'learner_detail.id as learner_detail_id',
                        )
                    ->get();

        $activeGeneral = $generalLearners->where('status', 1);
        
        $finalGeneralLearners = $activeGeneral;


        return view('learner.seatHistory', ['seats' => $seats, 'finalGeneralLearners' => $finalGeneralLearners]);
    }

    public function history($id)
    {
        $learners = LearnerDetail::withTrashed()->where('branch_id', getCurrentBranch())->where('seat_no', $id)->where('learner_detail.status', 0)->with(['plan', 'planType'])
            ->orderByDesc('plan_end_date')
            ->paginate(12);
        $seatNo = $id;

        return view('learner.seatHistoryView', compact('learners', 'seatNo'));
    }
    public function generalSeathistory()
    {
        // Get the learners with their details, plans, and seat information
        // $learners = Learner::withTrashed()->where('branch_id', getCurrentBranch())->where('learners.status', 0)
        // ->whereNull('learners.seat_no')
        //     ->with([
        //         'learnerDetails' => function ($query) {
        //             $query->with(['plan', 'planType']);
        //         }
        //     ])
        //     ->whereHas('learnerDetails', function ($query) {
        //         $query->whereNull('seat_no')->where('learner_detail.status', 0);
        //     })

        //     ->get();
        $learners = LearnerDetail::withTrashed()->where('branch_id', getCurrentBranch())->whereNull('seat_no')->where('learner_detail.status', 0)->with(['plan', 'planType'])
            ->paginate(10);

        return view('learner.genaralSeatHistoryView', compact('learners'));
    }
    

    public function swapSeat(Request $request, LearnerSeatSwapService $swapService)
    {
        try {
            $swapService->swap($request->learner_id, $request->seat_id);

            return redirect()->route('learners')->with('success', __('Seat swapped successfully!'));
        } catch (Exception $e) {
            return redirect()->back()->with('error', __('Seat swap failed: :reason', ['reason' => $e->getMessage()]));
        }
    }

   
    public function getSeatStatus(Request $request, SeatAvailabilityService $seatAvailability)
    {
        $code = $seatAvailability->getSwapSeatStatusCode(
            $request->new_seat_id,
            $request->user_id,
            $request->plan_type_id
        );

        return response()->json($code);
    }

    public function destroy(Request $request, $id)
    {
        if ($request->input('permanent') == '1') {
            $deleteAllActivities = in_array($request->input('deleteAll'), [1, '1', true, 'true'], true);
            $result = $this->learnerLifecycleService->permanentDelete((int) $id, $deleteAllActivities);

            if (! $result['ok']) {
                return response()->json(['error' => $result['message']], 422);
            }

            return response()->json(['success' => $result['message']]);
        }
        
        return $this->closeOrDeleteLearner($request, (int) $id, 'delete');
    }

    public function userclose(Request $request)
    {
        return $this->closeOrDeleteLearner($request, (int) $request->input('learner_id'), 'close');
    }

    private function closeOrDeleteLearner(Request $request, int $learnerId, string $operation)
    {
        $normalized = $this->normalizeCloseDeletePayload($request, $learnerId, $operation);

        $validator = Validator::make($normalized, [
            'learner_id' => 'required|integer|exists:learners,id',
            'operation' => 'required|in:close,delete',
            'isRefund' => 'required|boolean',
            'refund_amount' => [
                Rule::requiredIf((bool) $normalized['isRefund']),
                'nullable',
                'numeric',
                'min:0',
            ],
            'payment_mode' => [
                Rule::requiredIf((bool) $normalized['isRefund']),
                'nullable',
                'in:1,2,3',
            ],
            'pendind_refund' => 'nullable|numeric|min:0',
            'transaction' => [
                Rule::requiredIf($operation === 'delete'),
                'nullable',
                'in:current,all',
            ],
            'remark' => 'nullable|string|max:1000',
            // the learner's advance (extra paid earlier) when they leave: refund it or waive it (docs/LEARNER_ADVANCE.md)
            'advance_action' => 'nullable|in:refund,waive',
            'advance_mode' => 'nullable|required_if:advance_action,refund|in:1,2',
        ]);

        $validator->after(function ($validator) use ($normalized) {
            if ((bool) $normalized['isRefund'] && ! array_key_exists('pendind_refund', $normalized)) {
                $validator->errors()->add('pendind_refund', 'Pending refund amount is required when refund is selected.');
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'success' => false,
                'error' => $validator->errors()->first(),
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $validated = $validator->validated();
        $result = $this->learnerLifecycleService->closedelete($validated);

        if (! $result['ok']) {
            return response()->json([
                'status' => false,
                'success' => false,
                'error' => $result['message'],
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'status' => true,
            'success' => $result['message'],
            'message' => $result['message'],
        ]);
    }

    private function normalizeCloseDeletePayload(Request $request, int $learnerId, string $operation): array
    {
        $isRefund = filter_var($request->input('isRefund', false), FILTER_VALIDATE_BOOLEAN);
        $pendingRefund = $request->input('pendind_refund', $request->input('pending_refund', $request->input('pendingRefund')));

        $refundAmount = $request->input('refund_amount', $request->input('refundAmount', 0));
        if (! $isRefund) {
            $refundAmount = 0;
        }

        $payload = [
            'learner_id' => $learnerId,
            'operation' => $operation,
            'isRefund' => $isRefund,
            'refund_amount' => $refundAmount,
            'payment_mode' => $request->input('payment_mode', 1),
            'transaction' => $request->input('transaction', 'all'),
            'remark' => $request->input('remark'),
            'advance_action' => $request->input('advance_action') ?: null,
            'advance_mode' => $request->input('advance_mode') ?: null,
        ];

        if ($pendingRefund !== null && $pendingRefund !== '') {
            $payload['pendind_refund'] = $pendingRefund;
        } elseif ($isRefund) {
            $payload['pendind_refund'] = 0;
        }

        return $payload;
    }

    public function makePayment(Request $request)
    {

        $customer_detail_id = $request->id;
        $customer_detail = LearnerDetail::where('id', $customer_detail_id)->first();
        $customerId = $customer_detail->learner_id;
        if ($customer_detail->status == 0 && $customer_detail->is_paid == 0 && $customer_detail->plan_end_date >= date('Y-m-d')) {
            $isRenew = true;
        } else {
            $isRenew = false;
        }

        $learner = Learner::where('id', $customerId)->first();
        $status = $learner->status;
        $detailStatus = $customer_detail->status;

        $customer = LearnerDetail::leftJoin('learner_transactions', 'learner_detail.id', '=', 'learner_transactions.learner_detail_id')->where('learner_detail.id', $customer_detail_id)->with('learner', 'plan', 'plantype')->first();
        $is_payment_pending = LearnerTransaction::where('learner_detail_id', $customer_detail_id)
            ->where('pending_amount', '!=', 0)
            ->exists();
        $pending_payment = LearnerTransaction::where('learner_detail_id', $customer_detail_id)
            ->where('pending_amount', '!=', 0)->select('pending_amount', 'id')->first();
        if ($customer_detail->seat_no) {
            $filteredPlanTypes = filterPlantypeFromseat($customer_detail->seat_no, $customerId);
        } else {
            $filteredPlanTypes = PlanType::generalSeatModes()->select('id', 'name')->get();
        }

        return view('learner.payment', compact('customer',  'isRenew', 'is_payment_pending', 'pending_payment', 'filteredPlanTypes'));
    }

    public function learnerExpire(Request $request, $id = null)
    {

        $customerId = $request->id ?? $id;
        $is_renew = $this->learnerService->getRenewalStatus($customerId);

        $available_seat = $this->learnerService->getAvailableSeats();

        $customer = $this->fetchCustomerData($customerId, $is_renew, $status = 1, $detailStatus = 1, $perPage = 10, $paginate = true);

        return view('learner.expire', compact('customer',  'available_seat'));
    }
    public function editLearnerExpire(Request $request)
    {
        $user_id = $request->input('user_id');

        $customer = Learner::findOrFail($user_id);
        $start_date = Carbon::parse($request->input('plan_start_date'));
        if ($request->input('plan_end_date')) {
            $newEndDate = Carbon::parse($request->input('plan_end_date'));
        }

        $LearnerDetail = LearnerDetail::where('learner_id', $customer->id)->first();
        if ($request->input('plan_start_date')) {
            $LearnerDetail->plan_start_date = $start_date->toDateString();
            $LearnerDetail->join_date = $start_date->toDateString();
        }

        $LearnerDetail->plan_end_date = $newEndDate->toDateString();
        $LearnerDetail->save();
        $LearnerDetail = LearnerDetail::where('learner_id', $customer->id)->first();
        $LearnerDetail->save();

        $this->learnerStatusUpdate($customer->id);
        // $this->dataUpdate();
        return redirect()->route('learners')->with('success', __('Learner updated successfully.'));
    }

    public function learnerLog(Request $request)
    {

        try {
            $validatedData = $request->validate([
                'learner_id' => 'required|integer',
                'field_updated' => 'required',
                'old_value' => 'nullable',
                'new_value' => 'nullable',
                'updated_by' => 'required|integer',
                'operation' => 'required',
            ]);



            $updated_user = $validatedData['updated_by'] ?? getLibraryId();
            $old_value = $validatedData['old_value'] ? $validatedData['old_value'] : $validatedData['operation'];
            if ($validatedData['operation'] == 'renewSeat' || $validatedData['operation'] == 'reactive' || $validatedData['operation'] == 'learnerUpgrade' || $validatedData['operation'] == 'swapseat' || $validatedData['operation'] == 'changePlan') {
                Log::info('Learner Deatail First');
                $learner_detail_id = LearnerDetail::where('learner_id', $validatedData['learner_id'])
                    ->orderBy('id', 'DESC')
                    ->value('id');
            } elseif ($validatedData['operation'] == 'closeSeat' || $validatedData['operation'] == 'deleteSeat') {
                Log::info('Learner Deatail Delete');
                $learner_detail_id = LearnerDetail::withTrashed()->where('learner_id', $validatedData['learner_id'])
                    ->orderBy('id', 'DESC')
                    ->value('id');
            } else {
                Log::info('Learner Deatail Null');
                $learner_detail_id = null;
            }

            /*ALTER TABLE learner_operations_log
            ADD UNIQUE INDEX unique_learner_operation_created_at (learner_id, operation, created_at);
            */
            if ($old_value == 'swapseat') {
                $old_value = "General";
            }

            Log::info('Learner Field Update Info', [
                'learner_id'        => $validatedData['learner_id'],
                'learner_detail_id' => $learner_detail_id,
                'library_id'        => getLibraryId(),
                'field_updated'     => $validatedData['field_updated'],
                'old_value'         => $old_value,
                'new_value'         => $validatedData['new_value'],
                'updated_by'        => $updated_user,
                'operation'         => $validatedData['operation'],
                'branch_id'         => getCurrentBranch(),
                'created_at'        => now(),
            ]);


            $serverHandledOperations = [
                'renewSeat', 'learnerUpgrade', 'changePlan', 'swapseat', 'reactive',
                'closeSeat', 'deleteSeat', 'restoreSeat', 'freezePlan', 'unfreezePlan',
                'giftDays', 'edit', 'editPlanForm', 'other-payment_page', 'pendingPayment',
                'payment_page'
            ];

            $opName = (string) $validatedData['operation'];
            if (in_array($opName, $serverHandledOperations, true) || str_contains(strtolower($opName), 'payment')) {
                // Handled server-side or payment tracked in financial transactions; skip duplicate/stray log
                return response()->json(['success' => true, 'message' => __('Operation handled server-side')]);
            }

            // Check if this operation was already logged for this learner within 5 seconds
            $alreadyLogged = DB::table('learner_operations_log')
                ->where('learner_id', $validatedData['learner_id'])
                ->where('operation', $validatedData['operation'])
                ->where('created_at', '>=', now()->subSeconds(5)->format('Y-m-d H:i:s'))
                ->exists();

            if ($alreadyLogged) {
                return response()->json(['success' => true, 'message' => __('Duplicate log ignored')]);
            }

            // learner_id + operation + created_at is unique; if another log write for the
            // same learner/operation lands in the same second, nudge ours forward instead
            // of throwing (mirrors LearnerOperationLogService::log()).
            $createdAt = now();
            while (DB::table('learner_operations_log')
                ->where('learner_id', $validatedData['learner_id'])
                ->where('operation', $validatedData['operation'])
                ->where('created_at', $createdAt->format('Y-m-d H:i:s'))
                ->exists()) {
                $createdAt = $createdAt->copy()->addSecond();
            }

            DB::table('learner_operations_log')->insert([
                'learner_id' => $validatedData['learner_id'],
                'learner_detail_id' => $learner_detail_id,
                'library_id' => getLibraryId(),
                'field_updated' => $validatedData['field_updated'],
                'old_value' => $old_value,
                'new_value' => $validatedData['new_value'],
                'updated_by' => $updated_user,
                'operation' => $validatedData['operation'],
                'branch_id' =>  getCurrentBranch(),
                'created_at' => $createdAt,
            ]);

            Log::info('Data inserted successfully');
            return response()->json(['success' => true, 'message' => __('Change logged successfully')]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation Error:', $e->errors());
            return response()->json(['success' => false, 'message' => __('Validation error'), 'errors' => $e->errors()]);
        } catch (\Exception $e) {
            Log::error('Insertion Error:', ['message' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => __('Database insertion error')]);
        }
    }


    public function incrementMessageCount(Request $request)
    {

        $id = $request->input('id');
        $type = $request->input('type');
        $message = $request->input('message');

        // Find the learner record
        $learner = Learner::find($id);

        if ($learner) {

            $detailCount = DB::table('email_message')->where('learner_id', $learner->id)->first();

            if ($detailCount) {
                if ($type === 'whatsapp') {

                    DB::table('email_message')->where('learner_id', $learner->id)->create([
                        'learner_message' => $message,
                        'created_at' => now(),
                    ]);
                } elseif ($type === 'email') {

                    DB::table('email_message')->where('learner_id', $learner->id)->create([
                        'learner_email' => $message,
                        'created_at' => now(),
                    ]);
                }

                return response()->json(['success' => true]);
            }
        }

        return response()->json(['success' => false], 404);
    }


    public function generateIdCard(Request $request)
    {

        $learner_detail = LearnerDetail::where('id', $request->detail_id)->with(['plan', 'planType', 'learner'])->first();
        $learner = Learner::where('id', $request->learner_id)->first();
        // Generate the ID Card PDF
        $pdf = PDF::loadView('learner.id_card_template', compact('learner_detail', 'learner'));
        $filePath = storage_path('app/public/id_cards/' . $learner_detail->id . '_id_card.pdf');
        $pdf->save($filePath);

        // Send via WhatsApp
        // $whatsappService = new WhatsAppService();
        // $whatsappService->sendMessageWithAttachment($user->phone, $filePath);
        return redirect()->back()->with('success', __('Learner Id Card Generate successfully!'));
    }


    public function learnerProfile()
    {

        // $learner = LearnerDetail::withoutGlobalScopes()->where('learner_id', getLibraryId())->where('learner_detail.status', 1)->leftJoin('plans', 'learner_detail.plan_id', '=', 'plans.id')->leftJoin('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')->select('learner_detail.*', 'plan_types.name as plan_type_name', 'plans.name as plan_name', 'plan_types.start_time', 'plan_types.end_time')->first();
        $customerId = getAuthenticatedUser()->id;
        // Single source of truth for "does this learner already have a queued next
        // plan" - shared by web and app since both branches of this method (JSON vs
        // blade, below) render from the same $customer array.
        $is_renew_update = ! $this->learnerLifecycleService->shouldShowRenewOption($customerId);
        $is_renew = $is_renew_update ? 1 : 0;

        $available_seat = $this->learnerService->getAvailableSeats();
        $customer_status = getAuthenticatedUser();

        $status = $customer_status->status ?? 0;
        $detailStatus = $customer_status->status ?? 0;
        $customer = $this->fetchCustomerData($customerId, $is_renew, $status, $detailStatus);

        //renew History
        $renew_detail = LearnerDetail::where('learner_detail.learner_id', $customerId)
            ->with(['plan', 'planType'])
            ->get();

        //seat history

        if ($customer->seat_no) {
            $seat_history = $this->getAllLearnersByLibrary()
                ->where('seat_no', $customer->seat_no)
                ->where('id', '!=', $customerId)
                ->get();
        } else {
            $seat_history = null;
        }


        $transaction = LearnerTransaction::where('learner_id', $customerId)->where('learner_detail_id', $customer->learner_detail_id)
            ->orderBy('id', 'DESC')
            ->first();



        $all_transactions = LearnerTransaction::where('learner_id', $customerId)->where('is_paid', 1)->get();


        $customer['renew_update'] = $is_renew_update;
        if (isset($transaction) && $transaction->pending_amount > 0 &&  overdue($customerId, $transaction->pending_amount)) {
            $customer['pending'] = $transaction->pending_amount;
            $customer['overdue'] = "Overdue";
        } elseif (isset($transaction) && $transaction->pending_amount > 0) {
            $customer['pending'] = $transaction->pending_amount;
            $customer['overdue'] = '';
        } else {
            $customer['pending'] = '';
            $customer['overdue'] = '';
        }
        $customer['floor_seat_no'] = getSeatDisplayShortFloorName($customer->seat_no);

        $learner_request = DB::table('learner_request')->where('learner_id', $customerId)->get();

        $learnerlog = $this->buildLearnerActivityLog($customerId);

        return view('learner.profile', compact('customer', 'available_seat', 'renew_detail', 'seat_history', 'transaction', 'all_transactions', 'learner_request', 'learnerlog'));
    }

    /** Student portal: everything about the learner's plan (the only page that shows it). */
    public function subscription()
    {
        $customerId = getAuthenticatedUser()->id;
        $is_renew = $this->learnerLifecycleService->shouldShowRenewOption($customerId) ? 0 : 1;
        $me = getAuthenticatedUser();
        $customer = $this->fetchCustomerData($customerId, $is_renew, $me->status ?? 0, $me->status ?? 0);

        $renew_detail = LearnerDetail::where('learner_detail.learner_id', $customerId)->with(['plan', 'planType'])->get();
        $transaction = $customer
            ? LearnerTransaction::where('learner_id', $customerId)->where('learner_detail_id', $customer->learner_detail_id)->orderBy('id', 'DESC')->first()
            : null;
        if ($customer) {
            $customer['floor_seat_no'] = getSeatDisplayShortFloorName($customer->seat_no);
        }
        $learner_request = DB::table('learner_request')->where('learner_id', $customerId)
            ->whereIn('request_name', ['changePlan', 'upgradePlan', 'renewPlan', 'closePlan', 'swapSeat'])->get();

        return view('learner.subscription', compact('customer', 'renew_detail', 'transaction', 'learner_request'));
    }

    /**
     * Shared by show() (library-staff facing) and learnerProfile() (learner's own
     * self-service page) - both used to build $learnerlog with a lossy
     * `SELECT MAX(operation) ... GROUP BY created_at` query that discarded
     * field_updated/old_value/new_value, so the activity list had nothing to render
     * beyond a bare operation name. This mirrors Api\V1\LearnerController::activity()'s
     * formatting (same HelperService::getOperationDetails() call) so web and the
     * mobile app show identical messages for the same log rows.
     */
    private function buildLearnerActivityLog(int $customerId, int $limit = 50)
    {
        $logs = DB::table('learner_operations_log')
            ->where('learner_id', $customerId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        if ($logs->isEmpty()) {
            return collect();
        }

        $updatedByIds = $logs->pluck('updated_by')->filter()->unique()->values();
        $updatedByMap = DB::table('library_users')->whereIn('id', $updatedByIds)->pluck('name', 'id')->all();
        $missingIds = $updatedByIds->diff(array_keys($updatedByMap))->values();
        if ($missingIds->isNotEmpty()) {
            $updatedByMap += DB::table('libraries')->whereIn('id', $missingIds)->pluck('library_name', 'id')->all();
        }

        $planTypeIds = $logs->whereIn('operation', ['learnerUpgrade', 'changePlan'])
            ->flatMap(fn ($log) => [$log->old_value, $log->new_value])
            ->filter()->unique()->values();
        $planTypeNames = $planTypeIds->isNotEmpty()
            ? PlanType::whereIn('id', $planTypeIds)->pluck('name', 'id')->all()
            : [];

        $seatMap = generateSeatNumbers();

        // buildLearnerActivityLog() reads learner_operations_log via the raw query
        // builder (plain stdClass rows, no ->learner relation), unlike the other
        // getOperationDetails() callers - so the learner is fetched once here and
        // attached to every row instead.
        $learner = Learner::withTrashed()->find($customerId);
        $learnerName = optional($learner)->name ?? 'Learner';
        $learnerSeatNo = optional($learner)->seat_no;

        return $logs->map(function ($log) use ($updatedByMap, $planTypeNames, $seatMap, $learnerName, $learnerSeatNo) {
            $log->updated_by_name = $updatedByMap[$log->updated_by] ?? 'System';
            $log->learner_name = $learnerName;
            $log->learner_seat_no = $learnerSeatNo;
            $details = HelperService::getOperationDetails($log, $planTypeNames, $seatMap);
            $createdAt = Carbon::parse($log->created_at);

            return [
                'date' => $createdAt->format('d M Y'),
                'time' => $createdAt->format('h:i A'),
                'operation_type' => $details['operation_type'],
                'message' => $details['message'],
            ];
        })->values();
    }

    public function learnerRequest()
    {

        $learner_request = DB::table('learner_request')->where('learner_id', getAuthenticatedUser()->id)
            ->orderByDesc('id')->get();

        return view('learner.request', compact('learner_request'));
    }

    public function learnerRequestCreate(Request $request)
    {
        $request->validate([
            'request_name' => 'required|in:renewPlan,changePlan,upgradePlan,swapSeat,closePlan',
            'description' => 'required|string|max:1000',
        ], [
            'request_name.required' => 'Please choose what you need.',
            'request_name.in' => 'Please choose what you need.',
            'description.required' => 'Please write a few words about it.',
        ]);

        DB::table('learner_request')->insert([
            'learner_id' => Auth::id(),
            'request_name' => $request->request_name,
            'description' => $request->description,
            'request_date' => Carbon::now()->toDateString(),

            'created_at' => now(),

        ]);

        return redirect('learner/request')->with('success', 'Request submitted successfully.');
    }

    public function learnerAttendence(Request $request)
    {
        $rawDate = $request->get('date');
        $selectedDate = date('Y-m-d');
        if (!empty($rawDate)) {
            try {
                if (preg_match('/^\d{2}[\/\-]\d{2}[\/\-]\d{4}$/', $rawDate)) {
                    $selectedDate = \Carbon\Carbon::createFromFormat('d/m/Y', str_replace('-', '/', $rawDate))->format('Y-m-d');
                } else {
                    $selectedDate = \Carbon\Carbon::parse($rawDate)->format('Y-m-d');
                }
            } catch (\Exception $e) {
                $selectedDate = date('Y-m-d');
            }
        }
        $selectedDateFormatted = \Carbon\Carbon::parse($selectedDate)->format('d/m/Y');

        $learners = Learner::leftJoin('learner_detail', 'learner_detail.learner_id', '=', 'learners.id')
            ->where('learners.library_id', getLibraryId())
            ->where('learners.branch_id', getCurrentBranch())
            ->whereNull('learner_detail.deleted_at')
            ->leftJoin('attendances', function ($join) use ($selectedDate) {
                $join->on('learners.id', '=', 'attendances.learner_id')
                    ->whereDate('attendances.date', '=', $selectedDate);
            })
            ->where('learners.status', 1)
            ->where('learner_detail.status', 1)
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('learners.name', 'like', '%' . $request->search . '%');
            })
            ->with(['planType'])
            ->select('learners.*', 'learner_detail.*', DB::raw('COALESCE(attendances.attendance, 0) as attendance'), 'attendances.in_time', 'attendances.out_time')
            ->orderByRaw('CAST(learners.seat_no AS UNSIGNED) ASC')
            ->get();

        // Card dot: fee overdue (pending past its due date, or no due date) red, plan in its grace (extension) days amber
        $ids = $learners->pluck('learner_id')->filter()->unique()->values();
        $overdueIds = $ids->isEmpty() ? collect() : LearnerTransaction::whereIn('learner_id', $ids)
            ->where('pending_amount', '>', 0)
            ->where(fn ($q) => $q->whereNull('due_date')->orWhere('due_date', '<', $selectedDate))
            ->pluck('learner_id')->flip();
        $alerts = [];
        foreach ($learners as $l) {
            $ended = !(int) ($l->no_expiry ?? 0) && !empty($l->plan_end_date) && Carbon::parse($l->plan_end_date)->lt(Carbon::parse($selectedDate));
            $alerts[$l->learner_id] = isset($overdueIds[$l->learner_id]) ? 'due' : ($ended ? 'ext' : null);
        }

        // Editing (change a time, Undo, any other day) is for the library owner only; staff only mark In / Out today.
        // QR / scanner punches stay locked for everyone (AttendanceService::manualAttendance checks it too).
        $canEdit = Auth::guard('library')->check();
        $sources = app(AttendanceService::class)->punchSources($learners, $selectedDate);

        return view('learner.attendance', compact('learners', 'selectedDate', 'selectedDateFormatted', 'alerts', 'canEdit', 'sources'));
    }

    public function updateAttendance(Request $request, AttendanceService $service)
    {
        $rawDate = $request->date;
        if (!empty($rawDate)) {
            try {
                if (preg_match('/^\d{2}[\/\-]\d{2}[\/\-]\d{4}$/', $rawDate)) {
                    $rawDate = \Carbon\Carbon::createFromFormat('d/m/Y', str_replace('-', '/', $rawDate))->format('Y-m-d');
                    $request->merge(['date' => $rawDate]);
                } else {
                    $rawDate = \Carbon\Carbon::parse($rawDate)->format('Y-m-d');
                    $request->merge(['date' => $rawDate]);
                }
            } catch (\Exception $e) {
                // Keep original
            }
        }

        $request->validate([
            'learner_id' => 'required|integer',
            'attendance' => 'required|integer',
            'date' => 'required|date',
            'time' => 'required|in:in,out',
            'custom_time' => 'nullable|string',
        ]);

        $learnerId = $request->learner_id;
        $attendance = $request->attendance;
        $date = $request->date;
        $type = $request->time;

        // Staff (library_user) only mark In / Out today, at the server's time. Changing a time,
        // Undo and other days are for the library owner.
        $isOwner = Auth::guard('library')->check();
        if (!$isOwner) {
            if ($date !== now()->toDateString()) {
                return response()->json(['message' => __('Only the library owner can change attendance of another day.')], 403);
            }
            if ((int) $attendance !== 1) {
                return response()->json(['message' => __('Only the library owner can undo a punch.')], 403);
            }
            $already = Attendance::where('learner_id', $learnerId)->whereDate('date', $date)->first();
            if ($already && !empty($type === 'in' ? $already->in_time : $already->out_time)) {
                return response()->json(['message' => __('Only the library owner can change a punch time.')], 403);
            }
        }
        $punchTime = ($isOwner && $attendance == 1 && $request->filled('custom_time')) ? $request->custom_time : $type;

        $service->manualAttendance(
            $learnerId,
            $attendance,
            $date,
            $punchTime,
            $type,
            getLibraryId(),
            getCurrentBranch()
        );

        $learner = Learner::where('id', $learnerId)->select('name')->first();

        $attendanceRecord = Attendance::where('learner_id', $learnerId)
            ->whereDate('date', $date)
            ->first();

        $durationText = '—';
        $isInside = false;
        $inTimeFormatted = null;
        $outTimeFormatted = null;
        $inTime24 = null;
        $outTime24 = null;
        $inTimeRaw = null;
        $outTimeRaw = null;

        if ($attendanceRecord && !empty($attendanceRecord->in_time) && (int)$attendanceRecord->attendance === 1) {
            $inCarbon = Carbon::parse($attendanceRecord->in_time);
            $inTimeFormatted = $inCarbon->format('h:i A');
            $inTime24 = $inCarbon->format('H:i');
            $inTimeRaw = $inCarbon->format('Y-m-d H:i:s');

            if (!empty($attendanceRecord->out_time)) {
                $outCarbon = Carbon::parse($attendanceRecord->out_time);
                $outTimeFormatted = $outCarbon->format('h:i A');
                $outTime24 = $outCarbon->format('H:i');
                $outTimeRaw = $outCarbon->format('Y-m-d H:i:s');

                if ($outCarbon->lt($inCarbon)) {
                    $outCarbon = $outCarbon->copy()->addDay();
                }

                $diffMinutes = $inCarbon->diffInMinutes($outCarbon);
                $hrs = floor($diffMinutes / 60);
                $mins = $diffMinutes % 60;
                $durationText = ($hrs > 0 ? "{$hrs} hr " : "") . "{$mins} min";
                $isInside = false;
            } elseif ($date === date('Y-m-d')) {
                $diffMinutes = $inCarbon->diffInMinutes(now());
                $hrs = floor($diffMinutes / 60);
                $mins = $diffMinutes % 60;
                $durationText = ($hrs > 0 ? "{$hrs} hr " : "") . "{$mins} min";
                $isInside = true;
            } else {
                $durationText = 'In: ' . $inCarbon->format('h:i A');
                $isInside = false;
            }
        }

        if ($attendance == 1) {
            $formattedTime = ($type === 'in' ? $inTimeFormatted : $outTimeFormatted) 
                ?: Carbon::parse($date . ' ' . ($request->filled('custom_time') ? $request->custom_time : now()->format('H:i:s')))->format('h:i A');

            $message = __('Attendance of :name (:kind at :time) saved successfully!', ['name' => $learner->name ?? 'Learner', 'kind' => strtoupper($type), 'time' => $formattedTime]);
            return response()->json([
                'present' => true,
                'message' => $message,
                'punch_time' => $formattedTime,
                'duration' => $durationText,
                'is_inside' => $isInside,
                'in_time_formatted' => $inTimeFormatted,
                'out_time_formatted' => $outTimeFormatted,
                'in_time_24' => $inTime24,
                'out_time_24' => $outTime24,
                'in_time_raw' => $inTimeRaw,
                'out_time_raw' => $outTimeRaw,
            ]);
        } else {
            $message = __('Attendance of :name marked Absent!', ['name' => $learner->name ?? 'Learner']);
            return response()->json([
                'absent' => true,
                'message' => $message,
                'duration' => '—',
                'is_inside' => false,
            ]);
        }
    }

    //updated Code

    //     public function updateAttendance(Request $request, AttendanceService $service)
    // {
    //     $request->validate([
    //         'learner_id' => 'required|integer',
    //         'attendance' => 'required|integer',
    //         'date' => 'required|date',
    //         'time' => 'required|in:in,out',
    //     ]);

    //     $service->manualAttendance(
    //         $request->learner_id,
    //         $request->attendance,
    //         $request->date,
    //         $request->time,
    //         getLibraryId(),
    //         getCurrentBranch()
    //     );

    //     $learner = Learner::where('id', $request->learner_id)
    //         ->select('name')
    //         ->first();

    //     return response()->json([
    //         $request->attendance == 1 ? 'present' : 'absent' => true,
    //         'message' => 'Attendance of ' . $learner->name .
    //             ($request->attendance == 1
    //                 ? ' has been marked Present!'
    //                 : ' has been marked Absent!')
    //     ]);
    // }

    public function getLearnerAttendence(Request $request)
    {
        $rawDate = $request->get('date');
        $selectedDate = date('Y-m-d');
        if (!empty($rawDate)) {
            try {
                if (preg_match('/^\d{2}[\/\-]\d{2}[\/\-]\d{4}$/', $rawDate)) {
                    $selectedDate = \Carbon\Carbon::createFromFormat('d/m/Y', str_replace('-', '/', $rawDate))->format('Y-m-d');
                } else {
                    $selectedDate = \Carbon\Carbon::parse($rawDate)->format('Y-m-d');
                }
            } catch (\Exception $e) {
                $selectedDate = date('Y-m-d');
            }
        }
        $selectedDateFormatted = \Carbon\Carbon::parse($selectedDate)->format('d/m/Y');

        // Dropdown data
        $data = Learner::where('branch_id', getCurrentBranch())
            ->where('status', 1)
            ->pluck('name', 'id');

        // Base Query
        $learners = Learner::leftJoin('learner_detail', 'learner_detail.learner_id', '=', 'learners.id')
            ->leftJoin('plans', 'learner_detail.plan_id', '=', 'plans.id')
            ->leftJoin('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')
            ->leftJoin('attendances', function ($join) use ($selectedDate) {
                $join->on('learners.id', '=', 'attendances.learner_id')
                    ->whereDate('attendances.date', '=', $selectedDate);
            })
            ->where('learners.library_id', getLibraryId())
            ->where('learners.branch_id', getCurrentBranch())
            ->where('learners.status', 1)
            ->where('learner_detail.status', 1)
            ->whereNull('learner_detail.deleted_at')
            ->orderByRaw('CAST(learners.seat_no AS UNSIGNED) ASC');

        // Filter by learner or search
        if ($request->filled('learner_id')) {
            $learners->where('learners.id', $request->learner_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $learners->where(function ($q) use ($search) {
                $q->where('learners.name', 'like', "%{$search}%")
                  ->orWhere('learners.mobile', 'like', "%{$search}%")
                  ->orWhere('learners.seat_no', 'like', "%{$search}%")
                  ->orWhere('learners.email', 'like', "%{$search}%")
                  ->orWhere('learners.learner_no', 'like', "%{$search}%");
            });
        }

        // Select required columns
        $learners = $learners->select(
            'learners.id as learner_id',
            'learners.learner_no',
            'learners.name as name',
            'learners.email as email',
            'learners.dob as dob',
            'learners.mobile',
            'learners.seat_no',
            'learners.profile_picture',
            'learner_detail.plan_start_date',
            'learner_detail.plan_end_date',
            'learners.library_id',
            'learners.status',
            'plans.name as plan_name',
            'plan_types.name as plan_type_name',
            'plan_types.start_time as shift_start_time',
            'plan_types.end_time as shift_end_time',
            'plan_types.slot_hours as shift_slot_hours',
            'attendances.in_time',
            'attendances.out_time',
            'attendances.attendance',
            'attendances.date'
        )->get();

        /* =========================
           COUNTS
        ========================= */

        $totalStudents = $learners->unique('learner_id')->count();

        $presentStudents = $learners
            ->filter(function ($row) {
                return (int)$row->attendance === 1 || !empty($row->in_time);
            })
            ->unique('learner_id')
            ->count();

        $absentStudents = max(0, $totalStudents - $presentStudents);

        // Default active tab filter is 'present'
        $selectedStatus = $request->get('status', 'present');

        // Cards: the same day view as the dashboard's Live Attendance (punches, shifts, plan status, alert dots)
        $attDay = \Carbon\Carbon::parse($selectedDate);
        $att = getCurrentBranch()
            ? app(\App\Services\DashboardInsightsService::class)->liveAttendance((int) getCurrentBranch(), $attDay->isToday() ? now() : $attDay->copy()->endOfDay())
            : ['people' => [], 'shifts' => [], 'counts' => ['all' => 0, 'in' => 0, 'out' => 0, 'late' => 0, 'punches' => 0], 'now' => now()->timestamp];

        return view('library.learner-attendance', compact(
            'att',
            'learners',
            'data',
            'totalStudents',
            'presentStudents',
            'absentStudents',
            'selectedDate',
            'selectedDateFormatted',
            'selectedStatus'
        ));
    }


    /** Learner Guard and in front learner related function**/

    public function IdCard(Request $request)
    {

        $data = LearnerDetail::withoutGlobalScopes()->where('learner_id', Auth::user()->id)->where('learner_detail.status', 1)->leftJoin('plans', 'learner_detail.plan_id', '=', 'plans.id')->leftJoin('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')->select('learner_detail.*', 'plan_types.name as plan_type_name', 'plans.name as plan_name', 'plan_types.start_time', 'plan_types.end_time')->first();

        $library_name = Branch::where('id', Auth::user()->branch_id)->select('name as library_name', 'features', 'library_id')->first();
        $library_no = Library::where('id', $library_name->library_id)->select("library_no")->first();

        // Same encrypted payload as the app's ID card: the library's ID card scanner reads it
        $learner = Auth::guard('learner')->user();
        $qrPayload = generateLearnerQrPayload($learner->branch_id, $learner->learner_no, $learner->mobile, $learner->name);

        return view('learner.idCard', compact('library_name', 'data', 'library_no', 'qrPayload'));
    }
    public function support()
    {
        // contact details come from LearnerPortalService ($lr) via the view composer
        return view('learner.support');
    }
    public function blog()
    {
        $data = Blog::latest()->get();
        return view('learner.blog', compact('data'));
    }
    public function feadback()
    {
        $is_feedback = LearnerFeedback::where('learner_id', Auth::user()->id)->exists();
        return view('learner.feadback', compact('is_feedback'));
    }
    public function suggestions()
    {
        $data = Suggestion::where('learner_id', Auth::user()->id)->orderByDesc('id')->get();
        return view('learner.suggestions', compact('data'));
    }
    /** Month calendar + daily log (same layout as the library panel's attendance page). */
    public function attendance(Request $request, \App\Services\LearnerAttendanceService $service)
    {
        $month = $request->filled('request_name') && preg_match('/^\d{4}-\d{2}$/', $request->request_name)
            ? Carbon::createFromFormat('Y-m-d', $request->request_name . '-01')
            : Carbon::today();

        return view('learner.my-attendance', ['a' => $service->month(Auth::guard('learner')->user(), $month)]);
    }

    /**
     * Attendance page with two ways in: scan the library's attendance QR with the camera,
     * or show the learner's own QR to the library's desk scanner (?show=qr opens that tab).
     */
    public function attendanceScan()
    {
        // "My QR" tab: the same encrypted payload as the ID card, for the library's desk scanner
        $learner = Auth::guard('learner')->user();
        $qrPayload = generateLearnerQrPayload($learner->branch_id, $learner->learner_no, $learner->mobile, $learner->name);

        return view('learner.attendance-scan', ['qrPayload' => $qrPayload, 'learner' => $learner]);
    }

    /**
     * Marks attendance from a scanned library QR (rolling kiosk QR or the printed fixed QR).
     * Only the branch QR counts here: the learner's own ID card QR is for the desk scanner.
     */
    public function attendanceScanStore(Request $request, \App\Services\AttendanceService $service)
    {
        $request->validate(['qr' => 'required|string|max:2000']);

        $learner = Auth::guard('learner')->user();
        $branchId = \App\Services\AttendanceService::validateQrToken($request->input('qr'));

        if (!$branchId) {
            return response()->json([
                'status' => false,
                'type' => 'error',
                'message' => 'This is not a valid attendance QR, or it has expired. Scan the QR shown at your library.',
            ], 422);
        }

        // same key as the app API, so a double scan from two devices counts once
        $lock = 'scan_' . $learner->id;
        if (cache()->has($lock)) {
            return response()->json(['status' => true, 'type' => 'duplicate', 'message' => 'Attendance already captured']);
        }
        cache()->put($lock, true, 5);

        $result = $service->processAttendance($learner->id, $branchId, 'QR');

        return response()->json($result, $result['code'] ?? 200);
    }

    /** One day: status, first in / last out, overstay and punch timeline. */
    public function attendanceDay(string $date, \App\Services\LearnerAttendanceService $service)
    {
        $learner = Auth::guard('learner')->user();
        try {
            $day = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        } catch (\Throwable $e) {
            abort(404);
        }
        abort_unless($day->format('Y-m-d') === $date, 404);

        // never a future day, never before the learner joined
        $today = Carbon::today();
        $min = $service->minDate($learner);
        if ($day->gt($today)) {
            return redirect()->route('learner.attendance.day', $today->format('Y-m-d'));
        }
        if ($day->lt($min)) {
            return redirect()->route('learner.attendance.day', $min->format('Y-m-d'));
        }

        return view('learner.attendance-day', ['d' => $service->day($learner, $day)]);
    }
    public function complaints()
    {
        $data = Complaint::where('learner_id', Auth::user()->id)->orderByDesc('id')->get();
        return view('learner.complaints', compact('data'));
    }
    public function transactions()
    {
        $transaction = LearnerTransaction::withoutGlobalScopes()
            ->where('learner_transactions.learner_id', Auth::user()->id)
            ->whereNull('learner_transactions.deleted_at')
            ->leftJoin('learner_detail', 'learner_transactions.learner_detail_id', '=', 'learner_detail.id')
            ->leftJoin('plans', 'learner_detail.plan_id', '=', 'plans.id')
            ->leftJoin('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')
            ->select('learner_transactions.*', 'plans.name as plan_name', 'plan_types.name as plan_type_name',
                'learner_detail.plan_start_date', 'learner_detail.plan_end_date')
            ->orderByDesc('learner_transactions.paid_date')->orderByDesc('learner_transactions.id')
            ->get()
            ->each(function ($t) {
                // signed link: the old POST went to a library-only route, so learners could never open it
                $t->receipt_url = $t->is_paid
                    ? \Illuminate\Support\Facades\URL::signedRoute('receipt.signed', ['transactionId' => $t->id])
                    : null;
            });

        return view('learner.transactions', compact('transaction'));
    }
    public function booksLibrary()
    {
        return view('learner.booksLibrary');
    }

    public function suggestionsStore(Request $request)
    {

        $data = $request->validate([
            'title' => 'required',
            'description' => 'required',

        ]);

        if ($request->hasFile('attachment')) {
            $this->validate($request, ['attachment' => 'mimes:webp,png,jpg,jpeg|max:200']);
            $attachment = $request->attachment;
            $id_proof_fileNewName = "suggestion" . time() . $attachment->getClientOriginalName();
            $attachment->move('public/uploade/', $id_proof_fileNewName);
            $attachment = 'public/uploade/' . $id_proof_fileNewName;
        } else {
            $attachment = null;
        }
        $data['attachment'] = $attachment;
        $data['learner_id'] = Auth::user()->id;
        $data['library_id'] = Auth::user()->library_id;
        Suggestion::create($data);

        return redirect()->route('learner.suggestions')->with('success', 'Data created Successfully');
    }

    public function complaintsStore(Request $request)
    {

        $data = $request->validate([
            'title' => 'required',
            'description' => 'required',

        ]);

        if ($request->hasFile('attachment')) {
            $this->validate($request, ['attachment' => 'mimes:webp,png,jpg,jpeg|max:200']);
            $attachment = $request->attachment;
            $id_proof_fileNewName = "suggestion" . time() . $attachment->getClientOriginalName();
            $attachment->move('public/uploade/', $id_proof_fileNewName);
            $attachment = 'public/uploade/' . $id_proof_fileNewName;
        } else {
            $attachment = null;
        }
        $data['attachment'] = $attachment;
        $data['learner_id'] = Auth::user()->id;
        $data['library_id'] = Auth::user()->library_id;
        Complaint::create($data);

        return redirect()->route('complaints')->with('success', 'Data created Successfully');
    }


    public function feadbackStore(Request $request)
    {
        $data = $request->validate([
            'frequency' => 'required|integer|in:1,2,3,4', // Must be 1, 2, 3, or 4
            'purpose' => 'required|string|max:255', // Required, max 255 chars
            'resources' => 'required|integer|in:1,2', // Must be 1 (Yes) or 2 (No) [change if needed]
            'resource_suggestions' => 'nullable|string|max:500', // Optional, max 500 chars
            'rating' => 'required|integer|min:1|max:5', // Rating between 1-5
            'staff' => 'required|integer|in:1,2', // Must be 1 (Yes) or 2 (No) [change if needed]
            'comments' => 'nullable|string|max:500', // Optional, max 500 chars
        ]);


        $data['learner_id'] = Auth::user()->id;
        $data['library_id'] = Auth::user()->library_id;
        if (LearnerFeedback::where('learner_id', Auth::user()->id)->exists()) {
            return redirect()->route('learner.feadback')->with('error', ' Your feedback already uploaded');
        }
        LearnerFeedback::create($data);
        return redirect()->route('learner.feadback')->with('success', 'Thank you for your feedback!');
    }


    public function blogDetailShow($slug)
    {

        $data = Blog::where('page_slug', $slug)->firstOrFail();
        $data->tags = json_decode($data->tags, true);
        $categoryIds = json_decode($data->categories_id, true) ?? [];
        $categories = Category::whereIn('id', $categoryIds)->get();
        return view('learner.blog-details', compact('data', 'categories'));
    }

    public function pendingPaymentList(Request $request, DashboardService $dashboardService)
    {
        $request->validate([
            'search' => 'nullable|string',
            'filter' => 'nullable|in:all,pending,adjusted,overdue,expired,received',
            'plan_type_id' => 'nullable',
            'plan_type_id.*' => 'integer|exists:plan_types,id',
            'sort_by' => 'nullable|in:seat_no,name,expire_date,gen',
            'sort_order' => 'nullable|in:asc,desc',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $filters = [
            'search' => $request->search,
            'status' => 'pending_payment',
            'due_filter' => $request->filter ?? 'all',
            'plan_type_id' => is_array($request->plan_type_id)
                ? $request->plan_type_id
                : (isset($request->plan_type_id) ? [(int) $request->plan_type_id] : []),
            'sort_by' => $request->sort_by,
            'sort_order' => $request->sort_order,
            'from_date' => $request->from_date,
            'to_date' => $request->to_date,
        ];

        $learners = $this->learnerService->getLearnersList($filters);
        $summary = $dashboardService->pendingPaymentSummary(getCurrentBranch());
        $planTypes = $this->learnerService->getPlanTypes();

        if ($request->ajax()) {
            return response()->json([
                'html' => view('learner.partials.pending-payment-table', compact('learners', 'summary'))->render(),
                'summary' => $summary,
                'total' => $learners->total(),
            ]);
        }

        return view('learner.pending-payment-list', compact('learners', 'summary', 'planTypes'));
    }

    public function pendingPayment(Request $request)
    {

        $id = $request->id;
        $tran = LearnerTransaction::where('id', $id)->first();

        if (!$tran) {
            abort(404);
        }

        $pendingPayment = LearnerTransaction::where('learner_id', $tran->learner_id)
            ->whereNull('deleted_at')
            ->sum('pending_amount');

        $customer = LearnerDetail::where('id', $tran->learner_detail_id)
            ->with('learner', 'plan', 'planType')
            ->orderBy('id', 'DESC')
            ->first();

        return view('learner.pending-payment', compact('customer', 'pendingPayment', 'tran'));
    }

    public function getTransactionDetail(Request $request)
    {
        $transaction_id = $request->transaction_id;
        $transaction = LearnerTransaction::find($transaction_id);

        if (!$transaction) {
            return response()->json(['error' => __('Transaction not found')], 404);
        }

        $learnerDetail = $transaction->learner_detail_id;
        $data = LearnerDetail::where('id', $learnerDetail)
            ->with('learner', 'plan', 'plantype')
            ->first();

        return response()->json($data);
    }

    public function settlementPage(Request $request, $learnerId = null, $detailId = null)
    {
        if (!$learnerId) {
            return redirect()->route('learners');
        }

        $learner = Learner::withTrashed()
            ->where('id', $learnerId)
            ->where('library_id', getLibraryId())
            ->when(getCurrentBranch(), fn ($q) => $q->where('branch_id', getCurrentBranch()))
            ->firstOrFail();

        $customer = null;
        if ($detailId) {
            $customer = LearnerDetail::withTrashed()
                ->where('learner_id', $learner->id)
                ->where('id', $detailId)
                ->with('learner', 'plan', 'plantype')
                ->first();
        }

        if (!$customer) {
            $customer = LearnerDetail::withTrashed()
                ->where('learner_id', $learner->id)
                ->with('learner', 'plan', 'plantype')
                ->orderByDesc('id')
                ->first();
        }

        if (!$customer) {
            $customer = (object) [
                'id' => null,
                'learner_id' => $learner->id,
                'learner' => $learner,
                'plan' => null,
                'plantype' => null,
                'plan_start_date' => null,
                'plan_end_date' => null,
                'seat_no' => null,
                'mobile' => $learner->mobile,
            ];
        }

        $details = LearnerDetail::query()
            ->where('learner_id', $learner->id)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->get();

        $detailRows = $details->map(function ($detail) use ($learner) {
            $tx = LearnerTransaction::query()
                ->where('learner_id', $learner->id)
                ->where('learner_detail_id', $detail->id)
                ->orderByDesc('id')
                ->first();

            $total = (float) ($tx->total_amount ?? 0);
            $paid = (float) ($tx->paid_amount ?? 0);
            $pending = (float) ($tx->pending_amount ?? 0);
            $used = max($paid - $pending, 0);
            $extra = (float) ($tx->refund ?? 0);

            return [
                'id' => (int) $detail->id,
                'seat_no' => $detail->seat_no ?? 'GEN',
                'plan_name' => optional($detail->plan)->name ?? 'N/A',
                'plan_type_name' => optional($detail->planType)->name ?? 'N/A',
                'plan_start_date' => $detail->plan_start_date,
                'plan_end_date' => $detail->plan_end_date,
                'total_amount' => $total,
                'paid_amount' => $paid,
                'used_amount' => $used,
                'pending_amount' => $pending,
                'extra_amount' => $extra,
            ];
        })->values();

        $selectedDetailId = $detailId ? (int) $detailId : null;

        // Settlement runs on the learner's whole account, so the page shows the same net the service will use.
        $summary = app(LearnerService::class)->amountSatelment($learner->id);
        $netPending = (float) $summary->overall_pending_sum;
        $netExtra = (float) $summary->total_refund_pending;

        return view('learner.settlement', compact('learner', 'customer', 'detailRows', 'selectedDetailId', 'netPending', 'netExtra'));
    }

    public function settlement(Request $request, $learnerId, LearnerService $service)
    {
        if ($request->has('adjust')) {
            $adjust = filter_var($request->input('adjust'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            if ($adjust !== null) {
                $request->merge([
                    'adjust' => $adjust,
                ]);
            }
        }

        $request->merge([
            'learner_id' => $request->input('learner_id', $learnerId),
        ]);

        $validator = Validator::make($request->all(), [
            'learner_id' => 'required|integer|exists:learners,id',
            'pending_amount' => 'nullable|numeric|min:0',
            'refund_amount' => 'nullable|numeric|min:0',
            'payment_mode' => [
                function ($attribute, $value, $fail) use ($request) {

                    $pending = (float) ($request->pending_amount ?? 0);
                    $refund = (float) ($request->refund_amount ?? 0);

                    // payment mode required only when amount entered > 0
                    if (($pending > 0 || $refund > 0) && empty($value)) {
                        $fail('Payment mode is required.');
                    }

                    // validate allowed values only if provided
                    if (!empty($value) && !in_array($value, [1,2,3])) {
                        $fail('Invalid payment mode.');
                    }
                },
            ],
            'adjust' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'success' => false,
                'message' => $validator->errors()->first(),
                'error' => $validator->errors()->first(),
            ], 422);
        }

        $validated = $validator->validated();

        if (($validated['pending_amount'] ?? 0) <= 0 && ($validated['refund_amount'] ?? 0) <= 0 && ! $validated['adjust']) {
            return response()->json([
                'status' => false,
                'success' => false,
                'message' => __('Pending amount or refund amount is required when adjust is false.'),
                'error' => __('Pending amount or refund amount is required when adjust is false.'),
            ], 422);
        }

        try {
            $result = $service->settlement((object) $validated);

            return response()->json([
                'status' => true,
                'success' => true,
                'message' => $result['message'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'success' => false,
                'message' => $e->getMessage(),
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * JSON for learner list modal: transaction summary rows + ledger activity.
     */
    public function learnerTransactionsModalData($learnerId)
    {
        $learnerId = (int) $learnerId;

        $learnerExists = Learner::query()
            ->where('id', $learnerId)
            ->where('library_id', getLibraryId())
            ->when(getCurrentBranch(), function ($q) {
                $q->where('branch_id', getCurrentBranch());
            })
            ->exists();

        if (!$learnerExists) {
            return response()->json(['status' => false, 'message' => __('Learner not found.')], 404);
        }

        $allTransactions = LearnerTransaction::with(['learnerDetail:id,payment_mode'])
            ->where('learner_id', $learnerId)
            ->orderByDesc('id')
            ->get();

        $pendingTransactions = $allTransactions->filter(function ($t) {
            return (float) $t->pending_amount > 0;
        })->values();

        $hasPending = $pendingTransactions->isNotEmpty();
        $transactions = $hasPending ? $pendingTransactions : $allTransactions->take(1)->values();

        $txIds = $transactions->pluck('id')->all();
        $latestActivityByTransactionId = collect();
        if (!empty($txIds)) {
            $latestActivityByTransactionId = LearnerTransactionActivity::where('learner_id', $learnerId)
                ->whereIn('learner_transaction_id', $txIds)
                ->orderByDesc('id')
                ->get()
                ->groupBy('learner_transaction_id')
                ->map(fn ($group) => $group->first());
        }

        $activities = LearnerTransactionActivity::where('learner_id', $learnerId)
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $rows = $transactions->map(function ($t) use ($latestActivityByTransactionId) {
            $total = (float) ($t->total_amount ?? 0);
            $locker = (float) ($t->locker_amount ?? 0);
            $token = (float) ($t->token_money ?? 0);
            $misc = (float) ($t->miscellaneous ?? 0);
            $discount = (float) ($t->discount_amount ?? 0);
            $planPrice = max(0, $total - $locker - $token - $misc + $discount);

            // Raw column order matches UI: locker_amount | miscellaneous | token_money
            $fmt = static function ($v): string {
                return number_format((float) ($v ?? 0), 2, '.', '');
            };
            $addonLabel = $fmt($t->locker_amount ?? 0) . ' | ' . $fmt($t->miscellaneous ?? 0) . ' | ' . $fmt($t->token_money ?? 0);

            $paid = (float) ($t->paid_amount ?? 0);
            $pending = (float) ($t->pending_amount ?? 0);
            $paidDate = $t->paid_date ? Carbon::parse($t->paid_date)->format('j M Y') : '—';

            $act = $latestActivityByTransactionId->get($t->id);
            $modeSource = null;
            if ($act && $act->payment_mode !== null && trim((string) $act->payment_mode) !== '') {
                $modeSource = $act->payment_mode;
            } elseif ($t->learnerDetail
                && $t->learnerDetail->payment_mode !== null
                && trim((string) $t->learnerDetail->payment_mode) !== '') {
                $modeSource = $t->learnerDetail->payment_mode;
            }
            $paymentModeRaw = $this->displayPaymentModeLabel($modeSource);

            $canReceipt = (int) ($t->is_paid ?? 0) === 1;

            return [
                'id' => $t->id,
                'plan_price' => number_format($planPrice, 2, '.', ''),
                'other_addon_label' => $addonLabel,
                'discount_amount' => number_format($discount, 2, '.', ''),
                'paid_amount' => number_format($paid, 2, '.', ''),
                'pending_amount' => number_format($pending, 2, '.', ''),
                'paid_date' => $paidDate,
                'payment_mode' => $paymentModeRaw,
                // 'receipt_url' => $canReceipt ? route('receipt.view', ['transactionId' => $t->id]) : null,
                'receipt_url' => $canReceipt ? \Illuminate\Support\Facades\URL::signedRoute('receipt.signed', ['transactionId' => $t->id]) : null,
            ];
        })->values();

        $activityRows = $activities->map(function ($a) {
            $raw = $a->amount !== null ? (float) $a->amount : 0.0;
            $formatted = number_format($raw, 2, '.', '');
            $signed = ($a->dr_cr ?? '') === 'Cr' ? $formatted : '-' . $formatted;
            $dateLabel = $a->date ? Carbon::parse($a->date)->format('j M Y') : '—';
            $particular = trim((string) ($a->particular ?? ''));

            return [
                'particular' => $particular !== '' ? $particular : '—',
                'payment_type' => ($a->payment_type !== null && $a->payment_type !== '') ? (string) $a->payment_type : '—',
                'payment_mode' => $this->displayPaymentModeLabel($a->payment_mode),
                'amount_display' => $signed,
                'payment_date' => $dateLabel,
                'dr_cr' => ($a->dr_cr !== null && $a->dr_cr !== '') ? (string) $a->dr_cr : '—',
            ];
        })->values();

        return response()->json([
            'status' => true,
            'has_pending' => $hasPending,
            'transactions' => $rows,
            'activities' => $activityRows,
        ]);
    }

    /**
     * learner_detail / legacy codes: 1 => ONLINE, 2 => OFFLINE, 3 => PAYLATER.
     * Non-numeric values (e.g. activity enums) are returned as stored.
     */
    private function displayPaymentModeLabel($value): string
    {
        if ($value === null || trim((string) $value) === '') {
            return '—';
        }

        $s = trim((string) $value);
        if (is_numeric($s)) {
            return match ((int) $s) {
                1 => 'ONLINE',
                2 => 'OFFLINE',
                3 => 'PAYLATER',
                default => $s,
            };
        }

        return $s;
    }

    public function learnerTransactionSection($learnerId)
    {
        try {
            $data = $this->learnerLifecycleService->transactionDashboard((int) $learnerId);
            $data['tabData'] = $this->learnerLifecycleService->transactionTabs((int) $learnerId);
        } catch (\Throwable $e) {
            return redirect()->route('learners')->with('error', $e->getMessage());
        }

        return view('learner.transaction-section', $data);
    }

    public function destroyTransactionActivity($activity)
    {
        $activity = LearnerTransactionActivity::withoutGlobalScopes()
            ->where('id', $activity)
            ->when(getCurrentBranch(), fn ($q) => $q->where('branch_id', getCurrentBranch()))
            ->first();

        if (! $activity) {
            return redirect()->back()->with('error', __('Activity not found.'));
        }

        $activity->delete();

        return redirect()->back()->with('success', __('Transaction activity deleted successfully.'));
    }

    public function destroyTransaction($transaction)
    {
        try {
            $this->learnerLifecycleService->deleteTransaction((int) $transaction);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', __('Transaction deleted successfully.'));
    }

    /**
     * Web page mirror of the app's "Edit Transaction" screen. Reads via the same
     * LearnerLifecycleService::transactionDetail() the app API's
     * transactions/detail endpoint uses.
     */
    public function editTransaction($transaction)
    {
        try {
            $detail = $this->learnerLifecycleService->transactionDetail((int) $transaction);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $learnerId = LearnerTransaction::withTrashed()->where('id', $transaction)->value('learner_id');

        return view('learner.transaction-edit', [
            'transaction' => $detail,
            'learner' => $learnerId ? Learner::withTrashed()->find($learnerId) : null,
        ]);
    }

    /**
     * Updates a single transaction using the same LearnerLifecycleService::updateTransaction()
     * call and field set (paid_amount, due_date, paid_date, payment_mode) as the
     * api/v1/library/learners/transactions/detail endpoint, so web and app stay in sync.
     */
    public function updateTransaction(Request $request, $transaction)
    {
        $validator = Validator::make($request->all(), [
            'paid_amount' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
            'paid_date' => 'nullable|date',
            'payment_mode' => 'nullable|in:1,2,3',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            $this->learnerLifecycleService->updateTransaction((int) $transaction, $validator->validated());
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }

        $learnerId = LearnerTransaction::withTrashed()->where('id', $transaction)->value('learner_id');

        if ($learnerId) {
            return redirect()->route('learners.transactions', $learnerId)
                ->with('success', __('Transaction updated successfully.'));
        }

        return redirect()->route('learners.transactions.edit', $transaction)
            ->with('success', __('Transaction updated successfully.'));
    }

    public function pendingPaymentStore(Request $request)
    {
       
        $this->validate($request, [
            // 'transaction_image' => 'nullable|mimes:webp,png,jpg,jpeg|max:200',
            'learner_id' => 'required|exists:learners,id',
            'total_pending' => 'nullable',
            'amount_to_pay' => 'required|numeric|min:1',
            'payment_mode' => 'required',
            'due_date'=>'nullable'

        ], [
            'amount_to_pay.min' => __('Enter an amount of at least 1.'),
        ]);

        // what is really pending (the form's total can be stale or changed)
        $realPending = (float) LearnerTransaction::where('learner_id', $request->learner_id)->where('pending_amount', '>', 0)->sum('pending_amount');
        if ($realPending <= 0) {
            return redirect()->back()->with('error', __('This learner has no pending amount.'));
        }
        if ((float) $request->amount_to_pay > $realPending) {
            return redirect()->back()->with('error', __('Amount is more than the pending amount (₹:amount).', ['amount' => rtrim(rtrim(number_format($realPending, 2, '.', ''), '0'), '.')]));
        }
        $request->merge(['total_pending' => $realPending]);

        if ((float) $request->total_pending != (float) $request->amount_to_pay && !$request->due_date) {

            return redirect()->back()->with('error', __(' Due date is required'));
        }
        if ($request->due_date) {
            $due_dat = $request->due_date;
        } else {
            $due_dat = null;
        }


        try {

            $this->updateLearnerTransactionPayment($request->learner_id,$request->amount_to_pay, $request->total_pending, $request->payment_mode, $due_dat);

            return redirect()->route('learners')->with('success', __('Payment successfully recorded.'));
        } catch (\Exception $e) {
            \Log::error('Payment Error: ' . $e->getMessage());
            return redirect()->route('learners')->withErrors(['error' => __('An error occurred while processing the payment.')]);
        }
    }
   

    public function makeOtherPayment(Request $request)
    {

        $customer_detail_id = $request->id;
        $customer = LearnerDetail::withTrashed()->where('learner_detail.id', $customer_detail_id)->leftJoin('learner_transactions', 'learner_transactions.learner_detail_id', '=', 'learner_detail.id')->with('learner', 'plan', 'plantype')->select('learner_detail.*', 'learner_transactions.token_money', 'learner_transactions.refund as pending_refund')->first();

        $tokenMoney = token_money();

        return view('learner.other_payment', compact('customer', 'tokenMoney'));
    }

    public function otherPaymentStore(Request $request, LearnerLifecycleService $service)
    {
        $request->validate([
            'learner_id'    => 'required|exists:learner_transactions,learner_id',
            'payment_type'  => 'required|in:token_money,miscellaneous,pending_refund',
            // an other fee says what it is for (shown in transactions, receipts and reports)
            'payment_for'   => 'nullable|required_if:payment_type,miscellaneous|string|max:80',
            'fees'          => 'required|numeric|min:1',
            'payment_mode'  => 'required',
        ], [
            'payment_for.required_if' => __('Write what this payment is for, e.g. Exam form fee.'),
            'learner_id.required'   => __('Learner ID is required.'),
            'learner_id.exists'     => __('Learner transaction record not found.'),
            'payment_type.required' => __('Please select a payment type.'),
            'payment_type.in'       => __('Selected payment type is invalid.'),
            'fees.required'         => __('Please enter fees amount.'),
            'fees.numeric'          => __('Fees must be a valid number.'),
            'fees.min'              => __('Fees must be at least 1.'),
            'payment_mode.required' => __('Please select a payment mode.'),
        ]);

        $response = $service->handleLearnerOtherPayment($request);

        if (!$response['status']) {
            return redirect()->back()->with('error', $response['message'])->withInput();
        }

        if ($response['payment_type'] === 'REFUND') {
            return redirect('library/learners/history/list')
                ->with('success', $response['message']);
        }

        return redirect('library/learners/list')
            ->with('success', $response['message']);
    }

    public function learnerIdCard($id)
    {
        $learner_detail = LearnerDetail::where('id', $id)->with(['learner', 'planType', 'plan', 'slots.planType'])->firstOrFail();
        $branch = Branch::where('id', $learner_detail->branch_id)->with('city', 'state')->first();

        // The app / signed-PDF card keeps using learner.id_card_template via IdCardService.
        $cards = [$this->idCardData($learner_detail, $branch)];
        $bulk = false;

        return view('learner.id-card', compact('learner_detail', 'branch', 'cards', 'bulk'));
    }

    public function printBulkIdCard(Request $request)
    {
        $learnerIds = array_filter((array) $request->input('learner_ids', []));

        if (empty($learnerIds)) {
            return back()->with('error', __('Please select at least one learner.'));
        }

        // One card per member: the plan running today, else the latest active (status 1) booking.
        $today = now()->toDateString();
        $learner_details = LearnerDetail::whereIn('learner_id', $learnerIds)->where('status', 1)
            ->with(['learner', 'planType', 'plan', 'slots.planType'])
            ->orderBy('id')->get()
            ->filter(fn ($detail) => $detail->learner !== null)
            ->groupBy('learner_id')
            ->map(fn ($rows) => $rows->first(fn ($d) => substr((string) $d->plan_start_date, 0, 10) <= $today && substr((string) $d->plan_end_date, 0, 10) >= $today) ?? $rows->last())
            ->sortBy(fn ($d) => mb_strtolower((string) $d->learner->name))
            ->values();

        if ($learner_details->isEmpty()) {
            return redirect()->route('learner.checklist')->with('error', __('None of the selected members has an active plan.'));
        }

        $branch = Branch::where('id', getCurrentBranch())->with('city', 'state')->first();
        $cards = $learner_details->map(fn ($d) => $this->idCardData($d, $branch))->all();
        $bulk = true;
        $backDefault = $request->input('print_type') !== 'single';

        return view('learner.id-card', compact('branch', 'cards', 'bulk', 'backDefault'));
    }

    /** Everything one printable ID card needs (resources/views/learner/partials/id-card-designs.blade.php). */
    private function idCardData(LearnerDetail $learner_detail, $branch): array
    {
        $learner = $learner_detail->learner;
        $fmtTime = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format(\Carbon\Carbon::parse($t)->format('i') === '00' ? 'g A' : 'g:i A') : null;
        $pt = $learner_detail->planType;
        // main shift plus any extra shifts of the same booking
        $shiftTime = collect([$pt])->merge($learner_detail->relationLoaded('slots') ? $learner_detail->slots->pluck('planType') : [])
            ->filter(fn ($t) => $t && $t->start_time && $t->end_time && $t->start_time !== $t->end_time)
            ->map(fn ($t) => $fmtTime($t->start_time) . ' – ' . $fmtTime($t->end_time))
            ->unique()->implode(', ') ?: null;
        $libraryName = $branch->display_name ?? $branch->name ?? (getLibrary()->library_name ?? 'Library');
        $address = trim(implode(', ', array_filter([
            $branch->library_address ?? null,
            $branch->city->city_name ?? null,
            trim(($branch->state->state_name ?? '') . ' ' . ($branch->library_zip ?? '')),
        ])), ', ');
        $logo = ($branch && $branch->library_logo && file_exists(public_path($branch->library_logo))) ? asset($branch->library_logo) : null;
        $photo = ($learner && $learner->profile_picture && file_exists(public_path($learner->profile_picture))) ? asset($learner->profile_picture) : null;
        $initials = fn ($s, $fallback) => collect(explode(' ', trim((string) $s)))->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('') ?: $fallback;

        return [
            'name' => $learner->name ?? 'Learner',
            'initials' => $initials($learner->name ?? '', 'L'),
            'uid' => $learner->learner_no ?? '',
            'photo' => $photo,
            'mobile' => $learner->mobile ? '+91 ' . $learner->mobile : null,
            'dob' => $learner->dob ? \Carbon\Carbon::parse($learner->dob)->format('d M Y') : null,
            'seat' => $learner_detail->seat_no ? (getSeatDisplayShortFloor($learner_detail->seat_no) ?: $learner_detail->seat_no) : 'General',
            'shift' => $pt->name ?? null,
            'shift_time' => $shiftTime,
            'plan' => optional($learner_detail->plan)->name,
            'valid_from' => $learner_detail->plan_start_date ? \Carbon\Carbon::parse($learner_detail->plan_start_date)->format('d M Y') : null,
            'valid_till' => (int) ($learner->no_expiry ?? 0) === 1 ? 'No expiry' : ($learner_detail->plan_end_date ? \Carbon\Carbon::parse($learner_detail->plan_end_date)->format('d M Y') : null),
            'qr' => (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::size(200)->margin(0)->generate(generateLearnerQrPayload($branch->library_id ?? $learner_detail->branch_id, $learner->learner_no ?? '')),
            'library' => $libraryName,
            'library_initials' => $initials($libraryName, 'L'),
            'logo' => $logo,
            'address' => $address ?: null,
            'phone' => $branch->mobile ? '+91 ' . $branch->mobile : null,
            'email' => $branch->email ?? null,
            'issued' => now()->format('d M Y'),
        ];
    }

   public function learnerChecklist()
    {
        $learners = Learner::leftJoin('learner_detail as ld', function ($join) {
                $join->on('learners.id', '=', 'ld.learner_id')
                    ->whereRaw('ld.id = (
                        SELECT MAX(id) 
                        FROM learner_detail 
                        WHERE learner_id = learners.id
                    )');
            })
            ->where('learners.status', 1)
            ->where('learners.branch_id', getCurrentBranch())
            ->select(
                'learners.name',
                'learners.learner_no',
                'learners.mobile',
                'learners.father_name',
                'ld.is_paid',
                'ld.plan_end_date',
                'learners.id',
                'learners.profile_picture'
            )
            ->get();

        return view('learner.checklist', compact('learners'));
    }


    public function learnerTransactionActivity($data)
    {
         if($data['payment_mode'] == 1){
            $paymentmode='ONLINE';
        }elseif($data['payment_mode'] == 2){
            $paymentmode='OFFLINE';
        }else{
            $paymentmode='PAYLATER';
        }

        $payload = [
            'branch_id'      => getCurrentBranch(),
            'learner_id'     => $data['learner_id'],
            'learner_transaction_id' => $data['learner_transaction_id'] ?? null,
            'date'           => now()->format('Y-m-d'),
            'transaction_id' => transaction_id(),
            'particular'     => $data['particular'],
            'payment_type'   => $data['payment_type'],
            'payment_mode'   => $paymentmode,
            'amount'         => $data['amount'] ?? 0,
            'dr_cr'          => $data['dr_cr'],
        ];

        if (!empty($data['learner_transaction_id'])) {
            $payload['learner_transaction_id'] = $data['learner_transaction_id'];
        }

        LearnerTransactionActivity::create($payload);
    }

   

    // public function learnerTransactionAddUpdate($data)
    // {
    //     // 1. Save LearnerTransaction
    //     $effectivePaid = $data['planPrice'] + $data['locker'] - $data['discount'];
    //     $pending_amount =  $effectivePaid - $data['paid_amount'];

    //     if ($data['paid_date']) {
    //         $transaction_date = $data['paid_date']->format('Y-m-d');
    //     } elseif ($data['start_date']->format('Y-m-d')) {
    //         $transaction_date = $data['start_date']->format('Y-m-d');
    //     } else {
    //         $transaction_date = date('Y-m-d');
    //     }

    //     $learnerPendingTran=LearnerTransaction::where('learner_id',$data['learner_id'])->where('pending_amount','>',0)->get();
    //     $oldPendingTotal=LearnerTransaction::where('learner_id',$data['learner_id'])->sum('pending_amount');

    //     if($learnerPendingTran){
    //         foreach($learnerPendingTran as $data){
    //             $new_paid=$data['paid_amount'];
    //             if($new_paid >= $data->pending_amount){
    //                     $paid_new_amount=$data->pending_amount;
    //                     $newPending=0;
    //                     $remaining=$new_paid-$data->pending_amount;
    //             }else{
    //                 $paid_new_amount=$new_paid;
    //                 $newPending=$data->pending_amount-$new_paid;
    //                 $remaining=0;
    //             }

    //             $learnerTransaction = LearnerTransaction::where('id',$data->id)->update([
                   
                   
    //                 'paid_amount'       => $paid_new_amount,
    //                 'pending_amount'    => $newPending,
    //                 'paid_date'         => $transaction_date,
    //                 'due_date'        => $data['due_date'],
                   

    //             ]);

    //             $new_paid=$remaining;

    //         }
    //         $learnerTransaction = LearnerTransaction::create([
    //                 'learner_id'        => $data['learner_id'],
    //                 'library_id'        => getLibraryId(),
    //                 'learner_detail_id' => $data['learner_detail_id'],
    //                 'total_amount'      => $effectivePaid,
    //                 'paid_amount'       => $paid_new_amount,
    //                 'pending_amount'    => $newPending,
    //                 'locker_amount'     => $data['locker'] ?? 0,
    //                 'discount_amount'   => $data['discount'] ?? 0,
    //                 'paid_date'         => $transaction_date,
    //                 'is_paid'           => $data['is_paid'] ?? 0,
    //                 'branch_id'         => getCurrentBranch(),
    //                 'due_date'        => $data['due_date'],
    //                 'transaction_id' => transaction_id(),

    //             ]);
    //          // 2. Add to LearnerTransactionActivity
    //          if( $data['paid_amount'] >=  $oldPendingTotal){
    //                 $activityData1 = [
    //                     'learner_id'   => $data['learner_id'],
    //                     'particular'   => $data['particular'] ? $data['particular'] :'Paid By Trans',
    //                     'payment_type' => 'PENDING',
    //                     'payment_mode' => $data['payment_mode'],
    //                     'amount'       => $oldPendingTotal,
    //                     'dr_cr'        => 'Cr',
    //                 ];
    //                 $this->learnerTransactionActivity($activityData1);
    //                 $activityData2 = [
    //                     'learner_id'   => $data['learner_id'],
    //                     'particular'   => $data['particular'] ? $data['particular'] :'Paid By Trans',
    //                     'payment_type' => $data['payment_type'],
    //                     'payment_mode' => $data['payment_mode'],
    //                     'amount'       => $data['paid_amount']-$oldPendingTotal,
    //                     'dr_cr'        => 'Cr',
    //                 ];
    //                 $this->learnerTransactionActivity($activityData2);
    //          }else{
    //             $activityData1 = [
    //                 'learner_id'   => $data['learner_id'],
    //                 'particular'   => $data['particular'] ? $data['particular'] :'Paid By Trans',
    //                 'payment_type' => 'PENDING',
    //                 'payment_mode' => $data['payment_mode'],
    //                 'amount'       => $data['paid_amount'],
    //                 'dr_cr'        => 'Cr',
    //             ];
    //             $this->learnerTransactionActivity($activityData1);
    //          }
            

    //     }else{
    //         $learnerTransaction = LearnerTransaction::create([
    //             'learner_id'        => $data['learner_id'],
    //             'library_id'        => getLibraryId(),
    //             'learner_detail_id' => $data['learner_detail_id'],
    //             'total_amount'      => $effectivePaid,
    //             'paid_amount'       => $data['paid_amount'],
    //             'pending_amount'    => $pending_amount,
    //             'locker_amount'     => $data['locker'] ?? 0,
    //             'discount_amount'   => $data['discount'] ?? 0,
    //             'paid_date'         => $transaction_date,
    //             'is_paid'           => $data['is_paid'] ?? 0,
    //             'branch_id'         => getCurrentBranch(),
    //             'due_date'        => $data['due_date'],
    //             'transaction_id' => transaction_id(),

    //         ]);
    //          // 2. Add to LearnerTransactionActivity
    //         $activityData = [
    //             'learner_id'   => $data['learner_id'],
    //             'particular'   => $data['particular'] ? $data['particular'] :'Paid By Trans',
    //             'payment_type' => $data['payment_type'],
    //             'payment_mode' => $data['payment_mode'],
    //             'amount'       => $data['paid_amount'],
    //             'dr_cr'        => 'Cr',
    //         ];
    //     }

       
    //     $this->learnerTransactionActivity($activityData);


    //     return $learnerTransaction;
    // }

    public function learnerTransactionAddUpdate($data)
    {
        // 1. Calculate new plan total
        $effectivePaid = $data['planPrice'] + $data['locker'] - $data['discount'];

        if ($data['paid_date']) {
            $transaction_date = $data['paid_date']->format('Y-m-d');
        } elseif ($data['start_date']) {
            $transaction_date = $data['start_date']->format('Y-m-d');
        } else {
            $transaction_date = date('Y-m-d');
        }

        // 2. Get old pending transactions
        $pendingTransactions = LearnerTransaction::where('learner_id', $data['learner_id'])
            ->where('pending_amount', '>', 0)
            ->orderBy('id', 'asc')
            ->get();

        $oldPendingTotal = $pendingTransactions->sum('pending_amount');

        $paidAmount = $data['paid_amount'];

        // 3. Apply payment to old pending first
        $pendingPaid = min($paidAmount, $oldPendingTotal);
        $remainingForNewPlan = $paidAmount - $pendingPaid;

        $remainingPendingPayment = $pendingPaid;

        foreach ($pendingTransactions as $tran) {
            if ($remainingPendingPayment <= 0) {
                break;
            }

            $tranPending = $tran->pending_amount;

            if ($remainingPendingPayment >= $tranPending) {
                // Fully clear this transaction
                $paidNow = $tranPending;
                $newPending = 0;
            } else {
                // Partially clear
                $paidNow = $remainingPendingPayment;
                $newPending = $tranPending - $paidNow;
            }

            $tran->update([
                'paid_amount'    => $tran->paid_amount + $paidNow,
                'pending_amount' => $newPending,
                'paid_date'      => $transaction_date,
            ]);

            $remainingPendingPayment -= $paidNow;
        }

        // 4. New plan payment
        $newPlanPaid = max(0, $remainingForNewPlan);
        $newPlanPending = $effectivePaid - $newPlanPaid;

        if ($newPlanPending < 0) {
            $newPlanPending = 0;
        }

        // 5. Create new plan transaction
        $learnerTransaction = LearnerTransaction::create([
            'learner_id'        => $data['learner_id'],
            'library_id'        => getLibraryId(),
            'learner_detail_id' => $data['learner_detail_id'],
            'total_amount'      => $effectivePaid,
            'paid_amount'       => $newPlanPaid,
            'pending_amount'    => $newPlanPending,
            'locker_amount'     => $data['locker'] ?? 0,
            'discount_amount'   => $data['discount'] ?? 0,
            'paid_date'         => $transaction_date,
            'is_paid'           => $data['is_paid'] ?? 0,
            'branch_id'         => getCurrentBranch(),
            'due_date'          => $data['due_date'],
            'transaction_id'    => transaction_id(),
        ]);

        // // 2. Add to LearnerTransactionActivity
        // $activityData = [
        //     'learner_id'   => $data['learner_id'],
        //     'learner_transaction_id' => $learnerTransaction->id,
        //     'particular'   => $data['particular'] ? $data['particular'] :'Paid By Trans',
        //     'payment_type' => $data['payment_type'],
        //     'payment_mode' => $data['payment_mode'],
        //     'amount'       => $data['paid_amount'],
        //     'dr_cr'        => 'Cr',
        // ];
        // $this->learnerTransactionActivity($activityData);

        // 6. Activity entries

        // Pending payment activity
        if ($pendingPaid > 0) {
            $activityData1 = [
                'learner_id'   => $data['learner_id'],
                'learner_transaction_id' => optional($pendingTransactions->first())->id,
                'particular'   => $data['particular'] ?? 'Paid By Trans',
                'payment_type' => 'PENDING',
                'payment_mode' => $data['payment_mode'],
                'amount'       => $pendingPaid,
                'dr_cr'        => 'Cr',
            ];
            $this->learnerTransactionActivity($activityData1);
        }

        // New plan payment activity
        if ($newPlanPaid >= 0) {
            $activityData2 = [
                'learner_id'   => $data['learner_id'],
                'learner_transaction_id' => $learnerTransaction->id,
                'particular'   => $data['particular'] ?? 'Paid By Trans',
                'payment_type' => $data['payment_type'],
                'payment_mode' => $data['payment_mode'],
                'amount'       => $newPlanPaid,
                'dr_cr'        => 'Cr',
            ];
            $this->learnerTransactionActivity($activityData2);
        }

        return $learnerTransaction;
    }


    public function updateLearnerTransactionPayment($learnerId, $paidAmount,$pending_amount,$payment_mode, $due_date)
    {
            $transaction_date = date('Y-m-d');

                // Get old pending transactions
            $pendingTransactions = LearnerTransaction::where('learner_id', $learnerId)
                ->where('pending_amount', '>', 0)
                ->orderBy('id', 'asc')
                ->get();

            $oldPendingTotal = $pendingTransactions->sum('pending_amount');

            // Apply payment to old pending first
            $pendingPaid = min($paidAmount, $oldPendingTotal);
            $remainingForNewPlan = $paidAmount - $pendingPaid;

            $remainingPendingPayment = $pendingPaid;
            $appliedPayments = [];

            foreach ($pendingTransactions as $tran) {
                if ($remainingPendingPayment <= 0) {
                    break;
                }

                $tranPending = $tran->pending_amount;

                if ($remainingPendingPayment >= $tranPending) {
                    // Fully clear this transaction
                    $paidNow = $tranPending;
                    $newPending = 0;
                } else {
                    // Partially clear
                    $paidNow = $remainingPendingPayment;
                    $newPending = $tranPending - $paidNow;
                }

                $updateData = [
                    'paid_amount'    => $tran->paid_amount + $paidNow,
                    'pending_amount' => $newPending,
                    'paid_date'      => $transaction_date,
                    'is_paid'        => $newPending == 0 ? 1 : 0,
                ];

                // Update due date only if still pending
                if ($newPending > 0 && $due_date) {
                    $updateData['due_date'] = $due_date;
                }

                $tran->update($updateData);

                if ($paidNow > 0) {
                    $appliedPayments[] = [
                        'transaction_id' => $tran->id,
                        'amount' => $paidNow,
                    ];
                }

                $remainingPendingPayment -= $paidNow;
            }

            $type  = 'PENDING';
            $parti = 'REMAINING PAYMENT';

            // Activity split per transaction (same pattern as renew split)
            foreach ($appliedPayments as $row) {
                $activityData = [
                    'branchId'     => getCurrentBranch(),
                    'learner_id'   => $learnerId,
                    'learner_transaction_id' => $row['transaction_id'],
                    'particular'   => $parti ?? 'Paid By Trans',
                    'payment_type' => $type,
                    'payment_mode' => $payment_mode,
                    'amount'       => $row['amount'],
                    'dr_cr'        => 'Cr',
                ];
                $this->learnerTransactionActivity($activityData);
            }


    }


    // The future bookings page now lives in the members list (status=future)
    public function learnerFuture(Request $request)
    {
        return redirect()->route('learners', array_merge($request->except(['status']), ['status' => self::LIST_FUTURE]));
    }

    public function restore(Request $request)
    {
        if (! $request->filled('learner_detail_id') && ! $request->filled('learner_id')) {
            return response()->json([
                'success' => false,
                'message' => 'learner_id or learner_detail_id is required.',
            ], 422);
        }

        $detailId = $request->learner_detail_id ? (int) $request->learner_detail_id : null;
        $learnerId = $request->learner_id ? (int) $request->learner_id : 0;

        if ($detailId) {
            $ld = LearnerDetail::withTrashed()->find($detailId);
            if (! $ld) {
                return response()->json([
                    'success' => false,
                    'message' => __('Learner detail not found.'),
                ], 404);
            }
            if ($learnerId && (int) $ld->learner_id !== $learnerId) {
                return response()->json([
                    'success' => false,
                    'message' => __('Learner detail does not match learner_id.'),
                ], 422);
            }
            $learnerId = (int) $ld->learner_id;
        }

        if (! $learnerId) {
            return response()->json([
                'success' => false,
                'message' => 'learner_id is required when learner_detail_id is omitted.',
            ], 422);
        }

        // nothing to restore: say so instead of "restored successfully"
        $isDeleted = Learner::withTrashed()->whereKey($learnerId)->whereNotNull('deleted_at')->exists()
            || ($detailId && LearnerDetail::withTrashed()->whereKey($detailId)->whereNotNull('deleted_at')->exists());
        if (! $isDeleted) {
            return response()->json([
                'success' => false,
                'message' => __('This learner is not deleted, so there is nothing to restore.'),
            ], 422);
        }

        $result = $this->learnerLifecycleService->restore($learnerId, $detailId);

        if (! $result['ok']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
        ]);
    }

    //assign gift days
    public function giftDaysAssign(Request $request)
    {
        $request->validate([
            'learner_id' => 'required|integer',
            'gift_days' => 'required|integer|min:0|max:3650',
        ], [
            'gift_days.min' => __('Gift days cannot be less than 0.'),
        ]);

        $result = $this->learnerGiftDaysService->assign(
            (int) $request->learner_id,
            (int) $request->gift_days
        );

        if (! $result['ok']) {
            return response()->json([
                'status' => false,
                'message' => $result['message'],
            ], $result['status_code'] ?? 422);
        }

        return response()->json([
            'status' => true,
            'message' => $result['message'],
        ]);
    }

    public function getGiftDays(Request $request)
    {
        $total = $this->learnerGiftDaysService->getTotalGiftDays((int) $request->learner_id);

        return response()->json([
            'total_gift_days' => $total,
        ]);
    }

    public function freezeUnfreeze(Request $request)
    {
        if (! $request->has('status') || ! in_array((int) $request->status, [0, 1], true)) {
            return response()->json(['status' => false, 'message' => 'status 0 (freeze) or 1 (unfreeze) is required.']);
        }

        $learnerId = (int) ($request->learner_id ?? 0);
        $detailId = $request->learnerDetail ?? $request->learner_detail_id;
        if ($detailId) {
            $detailId = (int) $detailId;
        } else {
            $detailId = null;
        }

        if (! $learnerId && ! $detailId) {
            return response()->json(['status' => false, 'message' => 'learner_id or learnerDetail is required.'], 422);
        }

        if (! $learnerId && $detailId) {
            $d = LearnerDetail::find($detailId);
            if (! $d) {
                return response()->json(['status' => false, 'message' => __('Learner detail not found.')], 404);
            }
            $learnerId = (int) $d->learner_id;
        }

        $freeze = (int) $request->status === 0;
        $result = $this->learnerLifecycleService->freezeOrUnfreeze($learnerId, $freeze, $detailId);

        if (! $result['ok']) {
            return response()->json(['status' => false, 'message' => $result['message']]);
        }

        $payload = [
            'status' => true,
            'message' => $result['message'],
        ];
        if (array_key_exists('frozen_days', $result)) {
            $payload['frozen_days'] = $result['frozen_days'];
        }

        return response()->json($payload);
    }

    public function viewReceipt($transactionId, ReceiptService $receiptService)
    {
        $transaction = $receiptService->findPaidTransaction((int) $transactionId);
        
        return $receiptService->downloadResponse($transaction);
    }

    // Deprecated: replaced by ReceiptService + learnerReceiptPayloadByTransactionId()
    // Kept intentionally commented for reference and safe rollback.
    /*
    private function generateReceiptPdf(LearnerTransaction $transaction)
    {
        \Log::info('Generating receipt', ['transaction_id' => $transaction->id]);

        // ✅ Safety check
        if (!$transaction || !$transaction->is_paid) {
            abort(404, __('Receipt not found'));
        }

        $user = Learner::find($transaction->learner_id);

        if (!$user) {
            abort(404, __('Learner not found'));
        }

        $learnerDetail = LearnerDetail::withoutGlobalScopes()
            ->with(['plan', 'planType'])
            ->find($transaction->learner_detail_id);

        if (!$learnerDetail) {
            abort(404, __('Learner detail not found'));
        }

        $library = Library::leftJoin('branches', 'libraries.id', '=', 'branches.library_id')
            ->where('libraries.id', $learnerDetail->library_id)
            ->select(
                'libraries.library_name',
                'libraries.email',
                'libraries.library_mobile',
                'branches.library_address'
            )
            ->first();

        $branch_logo = Branch::where('id', $transaction->branch_id)->value('library_logo');
        $branch_slug = Branch::where('id', $transaction->branch_id)->value('slug');

        $tran = LearnerTransactionActivity::where('learner_id', $transaction->learner_id)
            ->value('transaction_id');

        $start = date('h:i A', strtotime($learnerDetail->planType->start_time));
        $end   = date('h:i A', strtotime($learnerDetail->planType->end_time));

        $shift_timing = $start . ' to ' . $end;

        $send_data = [
            'branch_logo'      => $branch_logo ?? '',
            'subscription'     => $learnerDetail->planType->name ?? 'NA',
            'name'             => $user->name ?? 'NA',
            'email'            => $user->email ?? 'NA',
            'transactiondate'  => $transaction->paid_date ?? 'NA',
            'paid_amount'      => $transaction->paid_amount ?? 'NA',
            'payment_mode'     => $learnerDetail->payment_mode ?? 'NA',
            'invoice_ref_no'   => $tran ?? 'NA',
            'total_amount'     => $transaction->total_amount ?? 'NA',
            'start_date'       => $learnerDetail->plan_start_date ?? 'NA',
            'end_date'         => $learnerDetail->plan_end_date ?? 'NA',
            'monthly_amount'   => $transaction->total_amount ?? 'NA',
            'month'            => $learnerDetail->plan->plan_id ?? 'NA',
            'currency'         => 'Rs.',
            'library_name'     => $library->library_name ?? '',
            'library_email'    => $library->email ?? '',
            'library_mobile'   => $library->library_mobile ?? '',
            'library_address'  => $library->library_address ?? '',
            'branch_slug'      => $branch_slug ?? '',
            'shift_timing'=>$shift_timing
        ];

        

        $pdf = PDF::loadView('recieptPdf', $send_data);

        return $pdf->download(now()->timestamp . '_receipt.pdf');
    }
    */
}
