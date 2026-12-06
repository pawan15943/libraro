<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use App\Models\Learner;
use App\Models\LearnerDetail;
use App\Models\LearnerDetailSlot;
use App\Services\ShiftTimingService;
use App\Models\PlanType;
use Exception;
use Illuminate\Support\Facades\Log;

class LearnerOperationRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation()
    {
        Log::info('LearnerOperationRequest raw input', [
            'all' => $this->except(['profile_picture_image', 'id_proof']),
            'route' => optional($this->route())->getName() ?? $this->path(),
            'method' => $this->method(),
        ]);

        $data = [];

        if ($this->exists('discountType')) {
            $discountType = is_string($this->discountType) ? trim($this->discountType) : $this->discountType;
            $data['discountType'] = $discountType === '' ? null : $discountType;
        }

        if ($this->exists('discount_amount')) {
            $discountAmount = is_string($this->discount_amount) ? trim($this->discount_amount) : $this->discount_amount;
            $data['discount_amount'] = $discountAmount === '' && $this->filled('discountType') ? 0 : ($discountAmount === '' ? null : $discountAmount);
        }

        if ($this->exists('difference_amount') && ! $this->exists('diffrence_amount')) {
            $data['diffrence_amount'] = $this->normalizeMoneyInput($this->input('difference_amount'), 0);
        }

        if ($this->exists('diffrence_amount')) {
            $data['diffrence_amount'] = $this->normalizeMoneyInput($this->input('diffrence_amount'), 0);
        }

        if ($this->exists('locker')) {
            $locker = is_string($this->locker) ? trim($this->locker) : $this->locker;
            $data['locker'] = $locker === '' ? null : $locker;
        }

        if ($this->exists('locker_no')) {
            $lockerNo = is_string($this->locker_no) ? trim($this->locker_no) : $this->locker_no;
            $data['locker_no'] = $lockerNo === '' ? null : $lockerNo;
        }

        if ($this->exists('locker_amount')) {
            $lockerAmount = is_string($this->locker_amount) ? trim($this->locker_amount) : $this->locker_amount;
            $data['locker_amount'] = $lockerAmount === '' ? null : $lockerAmount;
        }

        if ($this->exists('refund_pay_timing')) {
            $timing = is_string($this->refund_pay_timing) ? trim($this->refund_pay_timing) : $this->refund_pay_timing;
            if ($timing === '') {
                $data['refund_pay_timing'] = null;
            }
        }

        if (! $this->filled('refund_pay_timing')) {
            if ((int) $this->input('payment_mode') === 3) {
                $data['refund_pay_timing'] = 'later';
            } elseif ($this->filled('payment_mode')) {
                $data['refund_pay_timing'] = 'now';
            }
        }

        // lockers switched off for the branch (Branches → Lockers, docs/LOCKERS.md): a renewal, upgrade or
        // reactivation carries no locker and frees the old one; Edit / Change Plan / profile edits leave the
        // running bill's locker as it is (no locker keys = carried over, LearnerOperationService::resolveLockerInput)
        if (! lockerEnabled($this->input('branch_id') ?: null)) {
            if (in_array($this->payment_type, ['CHANGE PLAN', 'EDIT', 'EDITLEARNER'], true)) {
                foreach (['locker', 'locker_no', 'locker_amount'] as $k) {
                    unset($data[$k]);
                    $this->request->remove($k);
                    $this->query->remove($k);
                    if ($this->isJson()) {
                        $this->json()->remove($k);
                    }
                }
            } else {
                $data['locker'] = 'no';
                $data['locker_no'] = null;
                $data['locker_amount'] = 0;
            }
        }

        if ($data !== []) {
            $this->merge($data);
        }
    }

    protected function failedValidation(ValidatorContract $validator)
    {
        Log::warning('LearnerOperationRequest validation failed', [
            'all' => $this->except(['profile_picture_image', 'id_proof']),
            'errors' => $validator->errors()->toArray(),
            'route' => optional($this->route())->getName() ?? $this->path(),
            'method' => $this->method(),
        ]);

        parent::failedValidation($validator);
    }

    private function normalizeMoneyInput($value, $emptyValue = null)
    {
        if ($value === null) {
            return $emptyValue;
        }

        if (is_string($value)) {
            $value = trim($value);

            if ($value === '') {
                return $emptyValue;
            }

            $value = preg_replace('/[^\d.\-]/', '', $value);

            if ($value === '' || $value === '-' || $value === '.' || $value === '-.') {
                return $emptyValue;
            }
        }

        return $value;
    }

    public function rules()
    {
         
        $isEditLearner = $this->payment_type === 'EDITLEARNER';
        $isEditOperation = $this->payment_type === 'EDIT';
        // RENEW never uses seat_no (LearnerOperationService keeps the learner's
        // existing seat for every operation except REACTIVE), so a malformed/
        // display-string seat_no from the app shouldn't block a renewal.
        $isReactive = ($this->payment_type ?? 'REACTIVE') === 'REACTIVE';
        return [

            'plan_start_date' => 'nullable|date',

            'plan_id' => [
                'nullable',
                Rule::requiredIf(fn () => !$isEditLearner && !$isEditOperation),
                Rule::exists('plans', 'id')->where(fn ($q) =>
                    $q->where('library_id', getLibraryId())
                )
            ],

           // ✅ plan_type_id (NOT required for EDITLEARNER)
            'plan_type_id' => [
                'nullable',
                Rule::requiredIf(fn () => !$isEditLearner && !$isEditOperation),
                Rule::exists('plan_types', 'id')->where(fn ($q) =>
                    $q->where('branch_id', getCurrentBranch())
                )
            ],

            // ✅ plan_price_id (NOT required for EDITLEARNER)
            'plan_price_id' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::requiredIf(fn () => !$isEditLearner && !$isEditOperation),
            ],

                // ✅ Paid Amount
            'paid_amount' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::requiredIf(fn () =>
                    !in_array($this->payment_type, ['CHANGE PLAN', 'EDIT', 'EDITLEARNER'])
                ),
            ],

            // ✅ Payment Mode
            'payment_mode' => [
                'nullable',
                Rule::requiredIf(fn () => !$isEditLearner),
                'in:1,2,3',
            ],

            'user_id' => 'nullable|exists:learners,id',
            'learner_id'=>'required|exists:learners,id',

            'discountType' => 'nullable|in:amount,percentage',

            'discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
                function ($attribute,$value,$fail){

                    if(
                        in_array($this->discountType,['amount','percentage'])
                        && ($value === null || $value === '')
                    ){
                        $fail('Discount amount required when discount type selected.');
                    }

                    if(
                        !in_array($this->discountType,['amount','percentage'])
                        && (float) ($value ?? 0) > 0
                    ){
                        $fail('Discount type must be selected.');
                    }

                    if(
                        $this->discountType==='percentage'
                        && (float) ($value ?? 0) > 100
                    ){
                        $fail('Discount percentage cannot exceed 100.');
                    }

                }
            ],
            'locker'=>'nullable|in:yes,no',

            'locker_no'=>[
                'nullable',
                'required_if:locker,yes',
            ],

            'locker_amount'=>'nullable|numeric|min:0',

            'seat_no' => [
                'nullable',
                Rule::when($isReactive, ['numeric']),
            ],
            'learner_detail'=>'nullable',
           
            'payment_type'=>'nullable|in:RENEW,UPGRADE,CHANGE PLAN,EDIT,REACTIVE,EDITLEARNER',
            'previous_pending'=>'nullable|min:0',
            // renew / reactivate / upgrade: use the learner's advance for this bill (default on; docs/LEARNER_ADVANCE.md)
            'use_advance' => 'nullable|boolean',
            // paid more than the bill: an advance (default) or a higher price for this plan (docs/LEARNER_ADVANCE.md)
            'extra_as' => 'nullable|in:advance,price',
            'pending_amount'=>'nullable',
            'due_date'=>[
                'nullable',
                'date',
                Rule::requiredIf(fn () => (int) $this->payment_mode === 3 || $this->refund_pay_timing === 'later' || ((float) ($this->pending_amount ?? 0)) > 0),
            ],
             'diffrence_amount' => [
                    'nullable',
                ],

            // Only meaningful when there's actually something to pay/refund
            // (CHANGE PLAN / EDIT with a non-zero diffrence_amount).
            'refund_pay_timing' => [
                'nullable',
                'in:now,later',
                Rule::requiredIf(fn () =>
                    in_array($this->payment_type, ['CHANGE PLAN', 'EDIT'])
                    && (float) ($this->diffrence_amount ?? 0) != 0
                ),
            ],
            'dob'=>'nullable|date',

            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email',
            'mobile' => 'nullable|digits:10',
            'father_name' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'remark' => 'nullable|string|max:1000',
            'alternate_mobile' => 'nullable|digits:10',
            'exam_id' => 'nullable|exists:exams,id',
            // 1=Aadhar, 2=Driving License, 3=Other, 4=Pan Card, 5=Voter Id (same as learner forms)
            'id_proof_name' => 'nullable|in:1,2,3,4,5',
            'id_proof_number' => 'nullable|string|max:255',

            'profile_picture' => 'nullable|string',
            'profile_picture_image' => 'nullable|file|mimes:jpg,png,jpeg,webp|max:3072',
            'id_proof' => 'nullable|file|mimes:jpg,png,jpeg,webp,pdf|max:5120',
            'id_proof_file' => 'nullable|string',

            'no_expiry' => 'nullable|in:0,1',
            'sended_message_type' => 'nullable|in:whatsapp,text,both,no',

            // Advanced shifts (docs/ADVANCED_SHIFTS.md): timing for a duration/free main shift,
            // and fixed shifts added to the booking on top of the ones it keeps
            'shift_start_time' => 'nullable|date_format:H:i',
            'shift_end_time' => 'nullable|date_format:H:i',
            'extra_shifts' => 'nullable|array',
            'extra_shifts.*.seat_no' => 'required|integer|min:1',
            'extra_shifts.*.plan_type_id' => [
                'required',
                Rule::exists('plan_types', 'id')->where(fn ($q) => $q->where('branch_id', getCurrentBranch())),
            ],
            'extra_shifts.*.price' => 'required|numeric|min:0',

        ];
    }

    public function messages()
    {
        return [
            'refund_pay_timing.required' => 'Please select whether to pay/refund the amount now or later.',
            'due_date.required' => 'Due date is required when payment mode is Pay Later or pending amount exists.',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {

            $lockerNo = $this->input('locker_no');

            // free and (with the branch's locker series) inside it; the learner's own locker is fine
            if ($this->locker === 'yes' && $lockerNo !== null && $lockerNo !== '') {
                if ($lockerError = \App\Services\LockerService::validate($lockerNo, getCurrentBranch(), $this->learner_id ? (int) $this->learner_id : null)) {
                    $validator->errors()->add('locker_no', $lockerError);
                }
            }

            if ($validator->errors()->isEmpty()) {
                $this->validateShiftMode($validator);
                $this->validateExtraShifts($validator);
            }

        });
    }

    // The seat the operation books: reactivate picks one, the others keep the booking's seat
    private function operationSeat(): int
    {
        if (($this->payment_type ?? 'RENEW') === 'REACTIVE') {
            return (int) $this->input('seat_no');
        }

        return (int) LearnerDetail::withTrashed()->where('learner_id', $this->learner_id)->latest('id')->value('seat_no');
    }

    // A shift row the learner already holds (main or extra), e.g. a hidden timing row
    private function ownShift(int $planTypeId): bool
    {
        return LearnerDetail::withTrashed()->where('learner_id', $this->learner_id)->where('plan_type_id', $planTypeId)->exists()
            || LearnerDetailSlot::where('learner_id', $this->learner_id)->where('plan_type_id', $planTypeId)->exists();
    }

    // Same rules as the booking form: duration/free templates on a numbered seat with a valid
    // timing, flexible shifts on a general seat only
    private function validateShiftMode($validator): void
    {
        if (! $this->filled('plan_type_id')) {
            return;
        }

        $planType = PlanType::where('id', $this->plan_type_id)->first();
        if (! $planType) {
            return;
        }

        $mode = $planType->booking_mode ?: PlanType::MODE_FIXED;
        if ($mode === PlanType::MODE_FIXED && $planType->parent_id === null) {
            return;
        }

        if ($planType->parent_id !== null) {
            if (! $this->ownShift((int) $planType->id)) {
                $validator->errors()->add('plan_type_id', 'This shift cannot be booked from this form.');
            }
            return;
        }

        $seatNo = $this->operationSeat();

        if ($planType->isFlexible()) {
            if ($seatNo > 0) {
                $validator->errors()->add('plan_type_id', 'A flexible shift can only be booked on a general seat.');
            }
            return;
        }

        if (! $planType->isTimedTemplate()) {
            $validator->errors()->add('plan_type_id', 'This shift cannot be booked from this form.');
            return;
        }

        if ($seatNo <= 0) {
            $validator->errors()->add('plan_type_id', 'This shift can only be booked on a numbered seat.');
            return;
        }

        $timing = app(ShiftTimingService::class)->validateTiming($planType, $this->input('shift_start_time'), $this->input('shift_end_time'));
        if ($timing['error']) {
            $validator->errors()->add('shift_start_time', $timing['message']);
            return;
        }

        // the same time already taken on this seat by another learner (their own booking is replaced)
        $branchId = (int) ($planType->branch_id ?: getCurrentBranch());
        if ($branchId && $this->filled('plan_id')) {
            try {
                $startDate = \Carbon\Carbon::parse($this->input('plan_start_date') ?: today());
                $endDate = \Carbon\Carbon::parse(getEndDate($this->input('plan_id'), $startDate, $branchId));
                $clash = app(ShiftTimingService::class)->clashOnSeat($branchId, $seatNo, $startDate, $endDate, $timing['start'], $timing['minutes'], (int) $this->learner_id);
                if ($clash) {
                    $validator->errors()->add('shift_start_time', ShiftTimingService::clashMessage($clash));
                }
            } catch (\Throwable $e) {
                // dates the service works out itself; its seat check still runs
            }
        }
    }

    // Added shifts: numbered seat, fixed shifts only (as on the booking form's shift cards)
    private function validateExtraShifts($validator): void
    {
        $extras = $this->input('extra_shifts');
        if (! is_array($extras) || empty($extras)) {
            return;
        }

        if ($this->operationSeat() <= 0) {
            $validator->errors()->add('extra_shifts', 'More shifts can only be added to a booking on a numbered seat.');
            return;
        }

        $n = 1;
        foreach ($extras as $key => $extra) {
            $n++;
            $planType = PlanType::where('id', $extra['plan_type_id'] ?? null)->first();
            if (! $planType || $planType->parent_id !== null || ($planType->booking_mode ?: PlanType::MODE_FIXED) !== PlanType::MODE_FIXED) {
                $validator->errors()->add("extra_shifts.$key.plan_type_id", "Shift $n: only a fixed-time shift can be added here.");
            }
        }
    }

}
