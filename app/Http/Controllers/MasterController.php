<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Expense;
use App\Models\Feature;
use App\Models\Feedback;
use App\Models\Hour;
use App\Models\Inquiry;
use App\Models\Learner;
use App\Models\Library;
use App\Models\PermissionCategory;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\PlanType;
use App\Models\Seat;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Branch;
use App\Models\Floor;
use App\Models\LearnerDetail;
use Illuminate\Http\Request;
use App\Models\Permission;
use Exception;
use DB;
use Yajra\DataTables\Facades\DataTables;
use Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\File;

use App\Services\MasterRecordAccess;
class MasterController extends Controller
{
    public const PERMISSION_MANAGE_FEATURE_TOGGLES = 'Manage Feature Toggles';

    public function stateWiseCity(Request $request)
    {

        if ($request->state_id) {
            $stateId = $request->state_id;
            $city = City::where('state_id', $stateId)->pluck('city_name', 'id');

            return response()->json($city);
        }
    }
    /** Old "assign permissions" page: a plan's features are now ticked on the plan form. */
    public function index()
    {
        return redirect()->route('admin.subscriptions');
    }

    public function showPlanwisePermission($id)
    {
        return Subscription::withTrashed()->whereKey($id)->exists()
            ? redirect()->route('subscriptions.edit', $id)
            : redirect()->route('admin.subscriptions');
    }
    public function subscriptionMaster(){
        $subscriptions = Subscription::withTrashed()->get();
        $permissions = Permission::where('guard_name','library')->get();
        $subscription=null;
        $users = User::all();
        return view('master.subscriptionMaster', compact('subscriptions', 'permissions', 'users','subscription'));
    }
    public function storeSubscription(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'monthly_fees' => 'required|numeric|min:0',
            'yearly_fees' => 'nullable|numeric|min:0',
            'max_seats' => 'nullable|integer|min:0',
            'max_branches' => 'nullable|integer|min:0',
        ]);
        Subscription::create($validated);
        return redirect()->back()->with('success', 'Subscription created successfully');
    }
    public function subscriptionMasterUpdate(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'monthly_fees' => 'required|numeric|min:0',
            'yearly_fees' => 'nullable|numeric|min:0',
            'max_seats' => 'nullable|integer|min:0',
            'max_branches' => 'nullable|integer|min:0',
        ]);

        $subscription = Subscription::findOrFail($id);
        $subscription->update($validated);

        return redirect()->route('subscription.master')->with('success', 'Subscription updated successfully.');
    }
    public function subscriptionMasterEdit($id = null){
        $subscription = $id ? Subscription::withTrashed()->find($id) : null;
        $subscriptions = Subscription::withTrashed()->get();
        $permissions = Permission::where('guard_name','library')->get();
       
        $users = User::all();
        return view('master.subscriptionMaster', compact('subscriptions', 'permissions', 'users','subscription'));
    }
    public function deactiveSubscription($id)
    {
        
        try {
            DB::transaction(function () use ($id) {
                
                Subscription::where('id', $id)->delete();
            });
    
           
            return response()->json(['success' => 'Subscriptions successfully.']);
        } catch (\Exception $e) {
           
            return response()->json(['error' => 'An error occurred while deleting the customer: ' . $e->getMessage()], 500);
        }
    
        return response()->json(['success' => 'Learner deleted successfully.']);
    }
    // ==========================================
    // PERMISSION CATEGORIES SEPARATE CRUD
    // ==========================================

    public function permissionCategoriesIndex(Request $request)
    {
        $query = PermissionCategory::withCount('permissions');
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        $categories = $query->orderBy('id', 'desc')->paginate(15);
        return view('master.permission_categories.index', compact('categories'));
    }

    public function permissionCategoryCreate()
    {
        return view('master.permission_categories.form');
    }

    public function permissionCategoryEdit($id)
    {
        $category = PermissionCategory::findOrFail($id);
        return view('master.permission_categories.form', compact('category'));
    }

    public function storeOrUpdateCategory(Request $request, $categoryId = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:191|unique:permission_categories,name,' . $categoryId,
        ]);

        $categoryId
            ? PermissionCategory::findOrFail($categoryId)->update($data)
            : PermissionCategory::create($data);

        return redirect()->route('permission-categories.index')->with('success', 'Permission Category saved successfully.');
    }

    public function deleteCategory($categoryId)
    {
        $category = PermissionCategory::findOrFail($categoryId);
        Permission::where('permission_category_id', $categoryId)->update(['permission_category_id' => null]);
        $category->delete();

        return redirect()->route('permission-categories.index')->with('success', 'Permission Category deleted successfully.');
    }

    // ==========================================
    // PERMISSIONS SEPARATE CRUD & SEPARATE PAGES
    // ==========================================

    public function managePermissions(Request $request)
    {
        $query = Permission::where('guard_name', 'library')->with('category');
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        $permissions = $query->orderBy('id', 'desc')->get();
        $categories = PermissionCategory::all();
        // how many subscription plans include each permission (shown in the list, warned on delete)
        $planUse = DB::table('subscription_permission')->select('permission_id', DB::raw('COUNT(*) AS n'))
            ->groupBy('permission_id')->pluck('n', 'permission_id');
        return view('master.permissions.index', compact('permissions', 'categories', 'planUse'));
    }

    public function permissionCreate()
    {
        $categories = PermissionCategory::all();
        return view('master.permissions.form', compact('categories'));
    }

    public function permissionEdit($id)
    {
        $permission = Permission::where('guard_name', 'library')->findOrFail($id);
        $categories = PermissionCategory::all();
        return view('master.permissions.form', compact('permission', 'categories'));
    }

    public function storeOrUpdatePermission(Request $request, $permissionId = null)
    {
        $request->validate([
            'name'                   => [
                'required', 'string', 'max:191',
                // adding an existing name keeps its own warning below; renaming onto one is stopped here
                $permissionId
                    ? \Illuminate\Validation\Rule::unique('permissions', 'name')->where('guard_name', (string) $request->input('guard_name'))->ignore($permissionId)
                    : 'min:1',
            ],
            'description'            => 'nullable|string|max:255',
            'permission_category_id' => 'required|exists:permission_categories,id',
            'slug'                   => 'nullable|string|max:255',
            'guard_name'             => 'required|string|in:library,web,learner',
        ], [
            'name.unique' => 'Another permission already has this name.',
        ]);

        $slug = $request->slug ?? \Illuminate\Support\Str::slug($request->name);

        if ($permissionId) {
            // this page lists library permissions only; admin permissions have their own page
            $permission = Permission::where('guard_name', 'library')->findOrFail($permissionId);
            $permission->update([
                'name'                   => $request->name,
                'description'            => $request->description,
                'permission_category_id' => $request->permission_category_id,
                'guard_name'             => $request->guard_name,
                'slug'                   => $slug,
            ]);
            $message = 'Permission updated successfully.';
        } else {
            $exists = Permission::where('name', $request->name)->where('guard_name', $request->guard_name)->exists();
            if ($exists) {
                return redirect()->route('permissions')->with('warning', $request->name . ' Permission already exists.');
            }
            Permission::create([
                'name'                   => $request->name,
                'description'            => $request->description,
                'permission_category_id' => $request->permission_category_id,
                'guard_name'             => $request->guard_name,
                'slug'                   => $slug,
            ]);
            $message = 'Permission created successfully.';
        }

        return redirect()->route('permissions')->with('success', $message);
    }

    public function deletePermission($permissionId)
    {
        $permission = Permission::where('guard_name', 'library')->findOrFail($permissionId);
        DB::transaction(function () use ($permission) {
            DB::table('subscription_permission')->where('permission_id', $permission->id)->delete();
            $permission->delete();
        });

        return redirect()->route('permissions')->with('success', 'Permission deleted successfully.');
    }
    public function deleteSubscriptionPermission(Request $request, $permissionId)
    {
        $subscriptionId = $request->subscription_id;
    
      
        DB::table('subscription_permission')
            ->where('subscription_id', $subscriptionId)
            ->where('permission_id', $permissionId)
            ->delete();
    
        return redirect()->back()->with('success', 'Permission successfully deleted from the subscription.');
    }
    
    public function getPermissions($id)
    {
        $subscription = Subscription::with('permissions')->find($id);

        if (!$subscription) {
            return response()->json(['error' => 'Subscription not found'], 404);
        }

        $permissions = $subscription->permissions->pluck('id')->toArray();
  
        return response()->json(['permissions' => $permissions]);
    }

    public function assignPermissionsToSubscription(Request $request)
    {
        $request->validate([
            'subscription_id' => 'required',
            'permissions' => 'array', 
        ]);

        $subscription = Subscription::find($request->subscription_id);

        if (!$subscription) {
            return redirect()->back()->withErrors('Subscription not found');
        }

        $subscription->permissions()->sync($request->permissions);
          // $subscription = Subscription::findOrFail($request->subscription_id);
            // $subscription->permissions()->attach($permission->id);
        return redirect()->back()->with('success', 'Permissions assigned/updated successfully.');
    }

    

    public function masterPlan(Request $request){
         $plans=Plan::where('library_id',getLibraryId())->withTrashed()->get();
            
            $plantype=PlanType::withTrashed()->where('library_id',getLibraryId())->get();
            $plantypes=PlanType::where('library_id',getLibraryId())->get();
           
           
            $seat_button=Library::where('id',getLibraryId())->where('status',1)->exists();
            
            
            $notleaner=Learner::where('id',getAuthenticatedUser()->id)->count();
        if(getCurrentBranch()==0){
               $hours=Hour::where('library_id',getLibraryId())->withTrashed()->get();
               $is_extendday=Branch::where('library_id',getLibraryId())->whereNotNull('extend_days')->exists();
               $branches=Branch::where('library_id',getLibraryId())->get();
                $planprice=PlanPrice::where('library_id',getLibraryId())->withTrashed()->with(['plan', 'planType'])->get();
                $expenses=Expense::get();
        }else{
            $hours=Hour::where('library_id',getLibraryId())->where('branch_id',getCurrentBranch())->withTrashed()->get();
            $is_extendday=Branch::where('library_id',getLibraryId())->where('id',getCurrentBranch())->whereNotNull('extend_days')->exists();
            $branches=Branch::where('library_id',getLibraryId())->where('id',getCurrentBranch())->get();
             $planprice=PlanPrice::where('library_id',getLibraryId())->where('branch_id',getCurrentBranch())->withTrashed()->with(['plan', 'planType'])->get();
             $expenses=Expense::get();
        }

       
        return view('master.library-masters',compact('branches','plans','hours','plantype','planprice','plantypes','seat_button','expenses','is_extendday','notleaner'));
    }
    
    public function storemaster(Request $request, $id = null)
    {
       
        $access = app(MasterRecordAccess::class);
        $denied = $this->denyMasterSave($request, $access);
        if ($denied) {
            return response()->json(['error' => true, 'message' => $denied], 403);
        }

        $this->validationfunction($request);
        $modelClass = 'App\\Models\\' . $request->databasemodel;
        $table=$request->databasetable;
        $data=$request->all();
        $plan_type_name=null;
        $branchRecord = Hour::where('branch_id', getCurrentBranch())->first();
        if (in_array($request->databasemodel, ['Plan', 'PlanType'], true)
            && $request->filled('id')
            && $this->hasActiveLearnersForMaster($request->databasemodel, (int) $request->id)) {
            return response()->json([
                'error' => true,
                'message' => $request->databasemodel === 'Plan'
                    ? 'This plan cannot be edited because active learners are assigned to it.'
                    : 'This plan type cannot be edited because active learners are assigned to it.'
            ], 422);
        }

        if ($request->databasemodel == 'Plan'){
            $data['name']=$request->plan_id .' '.$request->type;
            
        }
        if ($request->databasemodel == 'PlanType'){
           
           if ($request->slot_hours > $branchRecord->hour) {
                return response()->json([
                    'error' => true,
                    'message' => 'Selected hours exceed the library’s available hours.'
                ]);
            }
            
            // $minTime = PlanType::min('start_time');
            // $maxTime = PlanType::max('end_time');

            // $start = Carbon::parse($request->start_time);
            // $end   = Carbon::parse($request->end_time);

            // $globalMin = Carbon::parse($minTime);
            // $globalMax = Carbon::parse($maxTime);

            // if ($end->lessThanOrEqualTo($globalMin)) {
            //     $end->addDay();
            // }
            // $totalHours = $globalMin->diffInHours($end);

            // // 1. Check within allowed time range
            // if (PlanType::count() > 0 && $totalHours > $branchRecord->hour) {
            //      return response()->json([
            //         'error' => true,
            //         'message' => 'You can’t add shift timings outside the library’s hours. Please check and adjust your shift time.'
            //     ]);
            // }
            $minTime = PlanType::where('branch_id', getCurrentBranch())
                ->where('id', '!=', $data['id'])
                ->min('start_time');

            $maxTime = PlanType::where('branch_id', getCurrentBranch())
                ->where('id', '!=', $data['id'])
                ->max('end_time');

            if ($minTime && $maxTime) {

                $globalStart = Carbon::parse($minTime);
                $globalEnd   = Carbon::parse($maxTime);

                if ($globalEnd->lessThanOrEqualTo($globalStart)) {
                    $globalEnd->addDay();
                }

                $newStart = Carbon::parse($request->start_time);
                $newEnd   = Carbon::parse($request->end_time);

                if ($newEnd->lessThanOrEqualTo($newStart)) {
                    $newEnd->addDay();
                }

                $finalStart = $newStart->lessThan($globalStart) ? $newStart : $globalStart;
                $finalEnd   = $newEnd->greaterThan($globalEnd) ? $newEnd : $globalEnd;

                $totalHours = $finalStart->diffInHours($finalEnd);

                if ($totalHours > $branchRecord->hour) {
                    return response()->json([
                        'error' => true,
                        'message' => 'You can’t add shift timings outside the library’s hours. Please adjust the timing.'
                    ]);
                }
            }

            $data = $request->except(['timming']);

            if ($request->image == 'orange') {
                $data['image'] = 'public/img/booked.png';
            } elseif ($request->image == 'light_orange') {
                $data['image'] = 'public/img/booked.png';
            } else {
                $data['image'] = 'public/img/booked.png';
            }
    
           if($request->day_type_id==1){
            $plan_type_name='Full Day';
           }elseif($request->day_type_id==2){
            $plan_type_name='First Half';
           }elseif($request->day_type_id==3){
            $plan_type_name='Second Half';
           }elseif($request->day_type_id==4){
            $plan_type_name='Hourly Slot 1';
           }elseif($request->day_type_id==5){
            $plan_type_name='Hourly Slot 2';
           }elseif($request->day_type_id==6){
            $plan_type_name='Hourly Slot 3';
           }elseif($request->day_type_id==7){
            $plan_type_name='Hourly Slot 4';
           }elseif($request->day_type_id==8){
            $plan_type_name='All Day';
           }elseif($request->day_type_id==9){
            $plan_type_name='Full Night';
           }elseif($request->day_type_id==10){
            $plan_type_name='Reserved';
           }elseif($request->day_type_id==11){
            $plan_type_name='VIP';
           }elseif($request->day_type_id==0){
            $plan_type_name=$request->custom_plan_type;
           }

            $data['name'] = $plan_type_name;
          
        }

        if ($request->seats) {
            $existingSeats = Hour::where('branch_id', $request->branch_id)->value('seats');

            if ($existingSeats !== null && $existingSeats > $request->seats) {
                return response()->json([
                    'error' => true,
                    'message' => 'Once you have created the seats, you can only increase the seat count; decreasing the number of seats is not allowed. Reducing the seat count after some seats have been booked may affect the system\'s functionality.'
                ]);
            }
        }

        if ($request->databasemodel == 'Hour' && $request->hour < getBranchShiftTiming()) {
            return response()->json([
                'error' => true,
                'message' => 'Branch Operating hour can not be less then shift hour.'
            ]);
        }

        if ($request->databasemodel == 'Floor') {

            $existing_total = Floor::where('branch_id', $request->branch_id)->sum('total_seats');
           
            $grand_branch_total = $branchRecord ? $branchRecord->seats : 0;

            $fromSeat = (int) $request->from_seat;
            $toSeat   = (int) $request->to_seat;
            $requested_total_seats = $toSeat - $fromSeat + 1;

            // If updating, subtract old total_seats for this floor
            if ($request->id && $request->id != 0) { 
                $oldSeats = Floor::where('id', $request->id)->value('total_seats') ?? 0;
                $existing_total -= $oldSeats;
            }

            if (($existing_total + $requested_total_seats) > $grand_branch_total) {
                return response()->json([
                    'error' => true,
                    'message' => 'Adding or updating this floor exceeds the total allowed seats for this branch. Maximum allowed: ' . $grand_branch_total
                ]);
            }

            unset($data['total_seats']);
            

        }
        if ($request->databasemodel == 'PlanType') {

            $exist_hour = Hour::where('branch_id', $request->branch_id)->value('hour');
           

            // VIP or Reserved must match full day hours
            if (in_array($request->day_type_id, [10, 11]) && $request->slot_hours != $exist_hour) {
                return response()->json([
                    'error' => true,
                    'message' => 'VIP and Reserved shift timing must be equal to Library hours.'
                ]);
            }
        }


    
        try {
            if($request->day_type_id!=0 || !isset($request->day_type_id) ){
             
                $this->conditionFunction($request,$plan_type_name);
            }
            
           
               
            unset($data['databasemodel']); 
            unset($data['databasetable']); 
            unset($data['_token']);
            unset($data['custom_plan_type']);
            
            if($request->redirect){
                $redirectUrl=$request->redirect;
            }else{
                $redirectUrl=null;
            }
            
            if($request->databasemodel=='Hour' && $request->branch_id){
                   $hour= DB::table('hour')->where('branch_id',$request->branch_id)->first();
                  $data['id']=$hour->id;
            }
             
            unset($data['redirect']);
             
            
          
            if($request->databasemodel ){
                $recordId = $data['id'];
                $data = $access->onlyFormFields($request->databasemodel, $data);

                if (is_null($recordId)) {
                    $modelInstance = $modelClass::create($data);
                } else {
                    $modelInstance = $access->find($request->databasemodel, $recordId);

                    if (!$modelInstance) {
                        throw new Exception('Record not found.');
                    }

                    $modelInstance->update($data);
                }
            }
         
          
            return response()->json([
                'success' => true, 
                'message' => 'Data Added/Updated successfully',
                'plan' => $modelInstance , 
                'redirect'=>$redirectUrl
            ]);
        }  catch (Exception $e) {
            return response()->json(['error' => true, 'message' => $e->getMessage()]);
        }
        
    }

    /** Reason why this master form may not be saved, or null when it may. */
    private function denyMasterSave(Request $request, MasterRecordAccess $access): ?string
    {
        $name = $request->databasemodel;

        if (!is_string($name) || !$access->isMaster($name)) {
            return 'Invalid request.';
        }
        if (!$access->canManage($name)) {
            return 'You do not have permission to perform this action.';
        }
        if ($request->filled('id') && !$access->find($name, $request->id)) {
            return 'Record not found.';
        }
        // Branches are created from the branch form; here only their settings are edited.
        if ($name === 'Branch' && !$request->filled('id')) {
            return 'Record not found.';
        }
        if (!in_array((string) $request->branch_id, ['', '0'], true) && !$access->canUseBranch($request->branch_id)) {
            return 'Branch not found.';
        }
        if ($name === 'PlanPrice' && $request->filled('plan_id') && !$access->find('Plan', $request->plan_id, true)) {
            return 'Plan not found.';
        }

        return null;
    }

    public function extendDay(Request $request){
       
        $request->validate([
            'extend_days' => 'required',
        ]);

        $id = $request->id;
        $user=Auth::user();
        if ($user->can('has-permission', 'Extend Seat')){
            $extend_day = $request->extend_days;
        } else {
            $extend_day = 0;
        }
        
       
        if(DB::table('hour')->where('library_id', getLibraryId())){

            $hourData=DB::table('hour')->where('library_id', getLibraryId())->update([
                'extend_days'=>$extend_day
            ]);
        }else{
            return response()->json([
                'error' => true,
                'message' => 'Please Add Hour'
            ], 400);
        }
        
       
        return response()->json([
            'success' => true, 
            'message' => 'Extend Days Added/Updated successfully',
            'hour' => $hourData  
        ]);


    }
    
    public function masterEdit(Request $request){
        
        $id=$request->id;
      
        try {
           $data = is_string($request->modeltable)
                ? app(MasterRecordAccess::class)->find($request->modeltable, $id)
                : null;

            if (!$data) {
                return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
            }

            return response()->json([$request->modeltable => $data]);
           
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
        
    }
    public function planTypeView()
    {
      
        $data = PlanType::withTrashed()
            ->select('plan_types.*')
            ->selectSub(function ($query) {
                $query->from('learner_detail')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('learner_detail.plan_type_id', 'plan_types.id')
                    ->where('learner_detail.status', 1)
                    ->where('learner_detail.branch_id', getCurrentBranch());
            }, 'active_learners_count')
            ->get(); 

        return view('master.plantype-list', compact('data'));
    }
    public function planTypeCreate($id = null)
    {
        
        $planType = null;
        if ($id) {
            $planType = PlanType::find($id);  // Load existing record for edit
            if (!$planType) {
                return redirect()->route('planType.create')->with('error', 'Plan type not found.');
            }
            if ($this->hasActiveLearnersForMaster('PlanType', (int) $id)) {
                return redirect()->route('plantype.index')->with('error', 'This plan type cannot be edited because active learners are assigned to it.');
            }
           
        }
        $operatingHour=Hour::select('hour')->first();
        // Pass $planType to view, it will be null for add and model instance for edit
        return view('master.plantype', compact('planType','operatingHour'));
    }
     public function floorView()
    {
      
        $data = Floor::where('branch_id',getCurrentBranch())->get(); 

        return view('master.floor-list', compact('data'));
    }
    public function floorCreate($id = null)
    {
        $floor = null;
        if ($id) {
            $floor = app(MasterRecordAccess::class)->find('Floor', $id);  // Load existing record for edit
            if (!$floor) {
                return redirect()->route('floor.create')->with('error', 'Floor not found.');
            }
        }
        $total_floor=Floor::where('branch_id',getCurrentBranch())->sum('total_seats');
       
        // Pass $planType to view, it will be null for add and model instance for edit
        return view('master.floor', compact('floor','total_floor'));
    }
    

    public function planView()
    {
      
        $data = Plan::withTrashed()
            ->select('plans.*')
            ->selectSub(function ($query) {
                $query->from('learner_detail')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('learner_detail.plan_id', 'plans.id')
                    ->where('learner_detail.status', 1)
                    ->where('learner_detail.library_id', getLibraryId());
            }, 'active_learners_count')
            ->get(); 

        return view('master.planlist', compact('data'));
    }
    public function planCreate($id = null)
    {
        $plan = null;
        if ($id) {
            $plan = Plan::find($id);  
            if (!$plan) {
                return redirect()->route('plan.create')->with('error', 'Plan not found.');
            }
            if ($this->hasActiveLearnersForMaster('Plan', (int) $id)) {
                return redirect()->route('plan.index')->with('error', 'This plan cannot be edited because active learners are assigned to it.');
            }
        }
       
        return view('master.plan', compact('plan'));
    }

     public function expenseView()
    {
      
        $data = Expense::get(); 

        return view('master.expenselist', compact('data'));
    }
    public function expenseCreate($id = null)
    {
        $expense = null;
        if ($id) {
            $expense = Expense::find($id); 
            if (!$expense) {
                return redirect()->route('expense.create')->with('error', 'Expense not found.');
            }
        }
       
        return view('master.expense', compact('expense'));
    }

    public function seatCreate($id = null)
    {
       
        $seats = null;
        if ($id) {
            $seats =DB::table('hour')->where('library_id',getLibraryId())->where('branch_id',$id)->first();  
              
            if (!$seats) {
                return redirect()->route('branch.list')->with('error', 'Seats not found.');
            }
        }
      
        return view('master.seat-total', compact('seats'));
    }
     public function hourCreate($id = null)
    {
       
        $hour = null;
        if ($id) {
            $hour =DB::table('hour')->where('library_id',getLibraryId())->where('branch_id',$id)->first();  
              
            if (!$hour) {
                return redirect()->route('branch.list')->with('error', 'Hour not found.');
            }
        }
      
        return view('master.hour-total', compact('hour'));
    }
     public function extendDayCreate($id = null)
    {
        $extend = null;
        if ($id) {
            $extend = app(MasterRecordAccess::class)->find('Branch', $id);  
            if (!$extend) {
                return redirect()->route('branch.list')->with('error', 'Branch not found.');
            }
        }
       
        return view('master.extend-day', compact('extend'));
    }
    public function lockerAmountCreate($id = null)
    {
        $locker_amount = null;
        if ($id) {
            $locker_amount = app(MasterRecordAccess::class)->find('Branch', $id);  
            if (!$locker_amount) {
                return redirect()->route('branch.list')->with('error', 'Branch not found.');
            }
        }
       
        return view('master.locker-amount', compact('locker_amount'));
    }
    public function tokenAmountCreate($id = null)
    {
        $token_amount = null;
        if ($id) {
            $token_amount = app(MasterRecordAccess::class)->find('Branch', $id);  
            if (!$token_amount) {
                return redirect()->route('branch.list')->with('error', 'Branch not found.');
            }
        }
       
        return view('master.tokenmoney', compact('token_amount'));
    }
    
    public function examView()
    {
      
        $data = DB::table('exams')->get(); 

        return view('master.examlist', compact('data'));
    }
    public function examCreate($id = null)
    {
        $exam = null;
        if ($id) {
            $exam = DB::table('exams')->find($id); 
            if (!$exam) {
                return redirect()->route('exam.create')->with('error', 'Exam not found.');
            }
        }
       
        return view('master.exam', compact('exam'));
    }
    

    public function activeDeactive(Request $request, $id)
    {
        // Superadmin toggles any master (menus, cities...); a library only its own.
        if (!Auth::guard('web')->check()) {
            $name = (string) $request->dataTable;
            $access = app(MasterRecordAccess::class);

            if (!$access->isMaster($name) || !$access->canManage($name) || !$access->find($name, $id, true)) {
                return response()->json(['status' => 'error', 'message' => 'Data not found'], 404);
            }
        }
      
        $modelClass = 'App\\Models\\' . $request->dataTable;

        if (!class_exists($modelClass)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid model'], 400);
        }
       
        if ($request->dataTable == 'Hour') {
            $hour = Hour::find($id);
            if ($hour) {
                $hour->update(['extend_days' => null]);
                return response()->json(['status' => 'success', 'message' => 'Hour successfully updated', 'data_status' => 'updated']);
            } else {
                return response()->json(['status' => 'error', 'message' => 'Hour not found'], 404);
            }
        } else {
            $data = $modelClass::withTrashed()->find($id);

            if ($data) {
                if ($data->trashed()) {
                    $data->restore();
                    $status = 'activated';
                } else {
                    $data->delete();
                    $status = 'deactivated';
                }

                return response()->json([
                    'status' => 'success',
                    'message' => 'Data successfully ' . $status,
                    'data_status' => $status
                ]);
            } else {
                return response()->json(['status' => 'error', 'message' => 'Data not found'], 404);
            }
        }
    }
    public function deleteMaster(Request $request, $id){
       
        $table = $request->input('table');
        $deleteType = $request->input('deleteType'); // soft | permanent
        
        $access = app(MasterRecordAccess::class);

        if (!is_string($table) || ($table !== 'LibraryUser' && !$access->isMaster($table))) {
            return response()->json(['status' => 'error', 'message' => 'Invalid model'], 400);
        }

        // Branches and staff accounts may only be deleted by the library owner.
        $isOwner = Auth::guard('library')->check();
        if (in_array($table, ['Branch', 'LibraryUser'], true) ? !$isOwner : !$access->canManage($table)) {
            return response()->json(['status' => 'error', 'message' => 'You do not have permission to perform this action.'], 403);
        }

        $modelClass = 'App\\Models\\' . $table;
        $data = $table === 'LibraryUser' ? $access->findStaff($id) : $access->find($table, $id, true);
            if (!$data) {
            return response()->json(['status' => 'error', 'message' => 'Data not found'], 404);
        }

        if (in_array($table, ['Plan', 'PlanType'], true) && $this->hasActiveLearnersForMaster($table, (int) $id)) {
            return response()->json([
                'status' => 'error',
                'message' => $table === 'Plan'
                    ? 'This plan cannot be edited, deactivated, or deleted because active learners are assigned to it.'
                    : 'This plan type cannot be edited, deactivated, or deleted because active learners are assigned to it.'
            ], 422);
        }

        if ($deleteType === 'permanent') {

            // safety check (example: PlanType)
            if ($table == 'PlanType') {
             
                $exists = LearnerDetail::where('plan_type_id', $id)
                   
                    ->exists();
  
                 if (!empty($id) && $exists) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'You cannot delete permanently, contact support'
                    ], 422);
                }
            }
             if ($table == 'Plan') {
                $exists = LearnerDetail::where('plan_id', $id)
                  
                    ->exists();

                 if (!empty($id) && $exists) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'You cannot delete permanently, contact support'
                    ], 422);
                }
            }

            // 🔥 Hard delete
            $data->forceDelete();

            return response()->json([
                'status' => 'success',
                'message' => 'Data permanently deleted',
                'data_status' => 'permanently deleted'
            ]);
        }

        if ($modelClass === 'App\\Models\\Floor') {
            
            $data->delete(); // permanently deletes because no SoftDeletes
            $status = 'permanently deleted';
        } else {
            
            // For models with soft deletes
            if (method_exists($modelClass, 'trashed') && $data->trashed()) {
                $data->restore();
                $status = 'activated';
            } else {
                $data->delete();
                $status = 'deactivated';
            }
        }
            return response()->json([
            'status' => 'success',
            'message' => 'Data successfully ' . $status,
            'data_status' => $status
        ]);


    
    }
    


    protected function conditionFunction(Request $request, $day_type = null)
    {
        
        $modelClass = 'App\\Models\\' . $request->databasemodel;
        $check_from_id = null;
        $check_to_id = null;

        if ($request->databasemodel == 'Plan') {
            $check_from_id = 'plan_id';
            $check_to_id = $request->plan_id;
            $check_from_type='type';
            $check_to_type=$request->type;
        } elseif ($request->databasemodel == 'PlanType') {
            $check_from_id = 'day_type_id';
            $check_to_id = $request->day_type_id;
        }else{
            return response()->json([
                'error' => true,
                'message' => 'Something went wrong',
            ]);
        }

        
        if ($request->databasemodel == 'Plan'  ) {
           
            $query = $modelClass::where($check_from_id, $check_to_id)->where($check_from_type, $check_to_type)
                ->where('library_id', $request->library_id);

        }
        elseif ($request->databasemodel == 'PlanType'  ) {
           
            $query = $modelClass::where($check_from_id, $check_to_id)
                ->where('branch_id', $request->branch_id);

        }elseif($request->databasemodel == 'PlanPrice'){
            $query = $modelClass::where('plan_id', $request->plan_id)->where('plan_type_id',$request->plan_type_id)
            ->where('library_id', $request->library_id)->where('branch_id', $request->branch_id);
            
        }elseif($request->databasemodel=='Hour'){
            
            $query =Hour::where('branch_id', $request->branch_id);
            if($request->hour <24 && (PlanType::where('day_type_id',1)->value('slot_hours') != $request->hour)){
                throw new \Exception('Hour Not valid');
            }
        }else{
            $query = $modelClass::where($check_from_id, $check_to_id)
            ->where('library_id', $request->library_id);

        }

        if (!empty($request->id)) {
            $query->where('id', '!=', $request->id);
        }
        $existing = $query->count();

        if ($existing > 0) {
            throw new \Exception('Data already exists.');
        }
    }


    protected function validationfunction(Request $request){
     
        if ($request->databasemodel == 'Plan'){
            $request->validate([
                'plan_id' => 'required|integer',
            ]);
        }
       
        if($request->databasemodel == 'PlanType'){
           
            $request->validate([
                'day_type_id' => 'required',
                'start_time' => 'required',
                'end_time' => 'required',
                'slot_hours' => 'required', 
                'branch_id' => ['required','not_in:0'],
            ]);
             $request->merge([
                'start_time' => $request->start_time === '00:00' ? '24:00' : $request->start_time,
                'end_time'   => $request->end_time   === '00:00' ? '24:00' : $request->end_time,
            ]);
        }
        if($request->databasemodel == 'PlanPrice'){
            $request->validate([
                'plan_id' => 'required',
                'plan_type_id' => 'required',
                'price' => 'required',
                'branch_id' => ['required','not_in:0'],
            ]);
        }
        if($request->databasemodel == 'Branch'){
            $request->validate([
                'extend_days' => 'nullable|integer|max:30',
                'locker_amount' => 'nullable|integer',
               
            ]);
        }
        if($request->databasemodel == 'Hour'){
           $validator = Validator::make($request->all(), [
                'hour' => 'nullable|integer',
                'seats' => 'nullable|integer',
            ]);
            return $validator->validated();
        }
        
        if ($request->databasemodel == 'Expense'){
            $request->validate([
                'name' => 'required|unique:expenses,name',
            ]);
        }
        if ($request->databasemodel == 'BooksCategory'){
            $request->validate([
                'category_name' => 'required',
                'sub_category_name' => 'required',
            ]);
        }
        if ($request->databasemodel == 'Floor') {
           
            $request->validate([
                'floor_no.*'   => 'required|integer|min:1',   // each floor number required & numeric
                'from_seat.*'  => 'required|integer|min:1',   // each from_seat required & numeric
                'to_seat.*'    => 'required|integer|min:1|gte:from_seat.*', // to_seat >= from_seat
                'name.*'       => 'nullable|string|max:255',  // optional floor name
            ], [
                'floor_no.*.required' => 'Floor number is required.',
                'from_seat.*.required' => 'From Seat is required.',
                'to_seat.*.required' => 'To Seat is required.',
                'to_seat.*.gte' => 'To Seat must be greater than or equal to From Seat.',
            ]);
        }

        
    }

    public function featureCreate(Request $request, $id = null){
        $feature = null;
        $features=Feature::get();
        return view('master.features',compact('features','feature'));
    }
    public function featureEdit($id)
    {
        $feature = Feature::findOrFail($id);
        $features = Feature::all();
        return view('master.features', compact('feature', 'features'));
    }

    public function destroy($id)
    {
        $feature = Feature::findOrFail($id);
        $feature->delete();

        return redirect()->route('feature.create')->with('success', 'Feature deleted successfully!');
    }
   
    public function storeFeature(Request $request, $id = null)
    {
       
        $rules = [
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('features', 'name')->whereNull('deleted_at')->ignore($id)],
            'image' => 'nullable|file|mimes:jpeg,png,jpg,gif|max:2048',
        ];
    
        $request->validate($rules, ['name.required' => 'Enter the feature name.', 'name.unique' => 'This feature already exists.']);
    
        $data = $request->only('name');

        if ($request->hasFile('image') ) {
           
           $image = $request->file('image');
            $imageName = 'icon_' . time() . '.' . $image->getClientOriginalExtension();

            $destinationPath = public_path('upload/icon');

            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0777, true, true);
            }

            $image->move($destinationPath, $imageName);

            $data['image'] = 'upload/icon/' . $imageName;
            if ($id) {
                $feature = Feature::findOrFail($id);
                if ($feature->image && file_exists(upload_file_path($feature->image))) {
                    unlink(upload_file_path($feature->image));
                }
            }
        } elseif ($id) {
            $feature = Feature::findOrFail($id);
            $data['image'] = $feature->image;
        }

        if ($id) {
            $feature = Feature::findOrFail($id);
            $feature->update($data);
            $message = 'Feature updated successfully!';
        } else {
          
            Feature::create($data);
            $message = 'Feature added successfully!';
        }

        return redirect()->route('feature.create')->with('success', $message);
    }

  

    public function getLibraries(Request $request)
    {
        $query = $request->input('query');
        $suggestion = $request->input('suggestion');
        $city = $request->input('city');
        $category = $request->input('category', 'all');

        $buildBaseQuery = function () use ($suggestion, $query, $city) {
            $q = DB::table('branches as b')
                ->join('libraries as l', 'l.id', '=', 'b.library_id')
                ->leftJoin('cities as c', 'c.id', '=', 'b.city_id')
                ->leftJoin('hour as h', 'h.branch_id', '=', 'b.id')
                ->leftJoin('feedback as f', 'f.library_id', '=', 'l.id')
                ->where('b.is_profile', 1)
                ->whereNull('b.deleted_at')
                ->whereNull('l.deleted_at')
                ->select(
                    'b.id as id',
                    'b.library_id',
                    'b.library_address',
                    'b.name as library_name',
                    'b.google_map',
                    'b.state_id',
                    'b.city_id',
                    'c.city_name',
                    'b.library_logo',
                    'b.slug',
                    'h.seats',
                    'b.display_name',
                    'b.library_category',
                    'l.is_paid',
                    'b.features',
                    'b.library_images',
                    'b.description',
                    DB::raw('ROUND(COALESCE(AVG(f.rating), 4.8), 1) as rating'),
                    DB::raw('COUNT(f.id) as review_count')
                )
                ->groupBy(
                    'b.id',
                    'b.library_id',
                    'b.library_address',
                    'b.name',
                    'b.google_map',
                    'b.state_id',
                    'b.city_id',
                    'c.city_name',
                    'b.library_logo',
                    'b.slug',
                    'h.seats',
                    'b.display_name',
                    'b.library_category',
                    'l.is_paid',
                    'b.features',
                    'b.library_images',
                    'b.description'
                );

            if ($suggestion) {
                $q->where(function ($sub) use ($suggestion) {
                    $sub->where('b.name', 'like', "%$suggestion%")
                      ->orWhere('b.display_name', 'like', "%$suggestion%")
                      ->orWhere('b.library_address', 'like', "%$suggestion%");
                });
            } elseif ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('b.name', 'like', "%$query%")
                      ->orWhere('b.display_name', 'like', "%$query%")
                      ->orWhere('b.library_address', 'like', "%$query%");
                });
            }

            if ($city) {
                $q->where('b.city_id', $city);
            }

            return $q;
        };

        // If grouped is requested (for separate categorized lists on directory page)
        if ($category === 'grouped') {
            $premium = $buildBaseQuery()->where('l.is_paid', 1)->orderBy('b.id', 'desc')->take(12)->get();
            $topRated = $buildBaseQuery()->where(function ($q) {
                $q->where('f.rating', '>=', 4)
                  ->orWhere(function ($sub) {
                      $sub->where('l.is_paid', 1)->where('h.seats', '>=', 40);
                  });
            })->orderBy('rating', 'desc')->orderBy('b.id', 'desc')->take(10)->get();
            $other = $buildBaseQuery()->where('l.is_paid', 0)->orderBy('b.id', 'desc')->take(10)->get();

            $totalPremium = $buildBaseQuery()->where('l.is_paid', 1)->get()->count();
            $totalTopRated = $buildBaseQuery()->where(function ($q) {
                $q->where('f.rating', '>=', 4)
                  ->orWhere(function ($sub) {
                      $sub->where('l.is_paid', 1)->where('h.seats', '>=', 40);
                  });
            })->get()->count();
            $totalOther = $buildBaseQuery()->where('l.is_paid', 0)->get()->count();

            return response()->json([
                'status' => 'grouped',
                'premium' => $premium,
                'top_rated' => $topRated,
                'other' => $other,
                'counts' => [
                    'premium' => $totalPremium,
                    'top_rated' => $totalTopRated,
                    'other' => $totalOther,
                    'total' => $totalPremium + $totalOther
                ]
            ]);
        }

        $libraries = $buildBaseQuery();

        // Apply category filter (premium, top_rated, other)
        if ($category === 'premium') {
            $libraries->where('l.is_paid', 1);
        } elseif ($category === 'top_rated') {
            $libraries->where(function ($q) {
                $q->where('f.rating', '>=', 4)
                  ->orWhere(function ($sub) {
                      $sub->where('l.is_paid', 1)->where('h.seats', '>=', 40);
                  });
            });
        } elseif ($category === 'other') {
            $libraries->where('l.is_paid', 0);
        }

        // Prioritize paid/verified libraries first, then latest
        $libraries->orderBy('l.is_paid', 'desc')
                  ->orderBy('b.id', 'desc');

        $results = $libraries->take(100)->get();

        return response()->json($results);
    }

    public function planPriceView()
    {
        
        if(getCurrentBranch() !=0){
            $data = PlanPrice::where('branch_id',getCurrentBranch())->with([
            'plan' => function ($query) {
                $query->withTrashed();
            },
            'planType' => function ($query) {
                $query->withTrashed();
            }
        ])->withTrashed()->get();

        }else{
            $data =[];
        }
        
        
        return view('master.planPricelist', compact('data'));
    }
    public function planPriceCreate($id = null)
    {
        $planPrice = null;
        if ($id) {
            $planPrice = PlanPrice::find($id);  
            if (!$planPrice) {
                return redirect()->route('plan.create')->with('error', 'Plan not found.');
            }
        }
        $plantypes =PlanType::get();       
        return view('master.planPrice', compact('planPrice','plantypes'));
    }

    public function menu(){
        return view('master.menu');
    }

    public function toggleFeature()
    {
        Gate::authorize('has-permission', self::PERMISSION_MANAGE_FEATURE_TOGGLES);

        $data = DB::table('toggle_features')->get();
        $branch = Branch::where('id', getCurrentBranch())->first();
        $hiddenFields = [];

        if ($branch && $branch->hide_field) {
            $hiddenFields = json_decode($branch->hide_field, true) ?? [];
        }
       return view('master.hide_field', compact('data', 'hiddenFields'));
    }

    public function updateHidefield(Request $request)
    {
        Gate::authorize('has-permission', self::PERMISSION_MANAGE_FEATURE_TOGGLES);

        $branch = Branch::where('id', getCurrentBranch())->first(); 

        if ($branch  ) {
            if($request->hidden_ids){
                  $branch->hide_field = json_encode($request->hidden_ids);
            }else{
                $branch->hide_field=null;
            }
          
            $branch->save();

            return response()->json(['status' => true, 'message' => 'Updated successfully']);
        }

        return response()->json(['status' => false, 'message' => 'Branch not found'], 404);
    }

    public function deletePlanType(Request $request)
    {
        
        $planType = PlanType::where('id', $request->id)
            ->where('branch_id', getCurrentBranch())
            ->first();

        if (!$planType) {
            return response()->json([
                'status' => false,
                'message' => 'Shift not found'
            ]);
        }

        $exists = $this->hasActiveLearnersForMaster('PlanType', (int) $request->id);
               
               
        if (!empty($request->id) && $exists) {
            return response()->json([
                'error' => true,
                'message' => 'This plan type cannot be deleted because one or more learners are currently enrolled in it. Please remove or reassign the learners before deleting this plan type.'
            ], 422);
        }


       DB::beginTransaction();

            try {
                 PlanPrice::where('plan_type_id', $planType->id)->forceDelete();
                 $planType->forceDelete();

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Shift deleted successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Failed to delete shift'
            ], 500);
        }

    }

    private function hasActiveLearnersForMaster(string $table, int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $query = LearnerDetail::where('status', 1);

        if ($table === 'Plan') {
            return $query->where('plan_id', $id)
                ->where('library_id', getLibraryId())
                ->exists();
        }

        if ($table === 'PlanType') {
            return $query->where('plan_type_id', $id)
                ->where('branch_id', getCurrentBranch())
                ->exists();
        }

        return false;
    }

    
  public function getPriceMaster(Request $request)
    {
        $plan_type_id = $request->plan_type_id;
        $plan_id      = $request->plan_id;
        $branchId     = getCurrentBranch();

        if (!$plan_type_id || !$plan_id) {
            return response()->json(0);
        }

        $PlanpPrice = getPlanPrice(
                $plan_id,
                $plan_type_id
            );
        return response()->json($PlanpPrice);
    }





}
