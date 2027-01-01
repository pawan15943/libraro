<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\State;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Admin "Masters" hub: State + City CRUD (admin panel only).
 * Library forms read these tables with is_active = 1, so "Inactive" hides a row from those dropdowns.
 * A state/city that a branch uses cannot be deleted (it would break that branch's address).
 */
class MastersController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'cities' ? 'cities' : 'states';

        $branchStates = DB::table('branches')->whereNull('deleted_at')->whereNotNull('state_id')
            ->select('state_id', DB::raw('COUNT(*) AS n'))->groupBy('state_id')->pluck('n', 'state_id');
        $branchCities = DB::table('branches')->whereNull('deleted_at')->whereNotNull('city_id')
            ->select('city_id', DB::raw('COUNT(*) AS n'))->groupBy('city_id')->pluck('n', 'city_id');
        $cityCounts = DB::table('cities')->whereNull('deleted_at')
            ->select('state_id', DB::raw('COUNT(*) AS n'))->groupBy('state_id')->pluck('n', 'state_id');

        $states = State::orderBy('state_name')->get()->each(function ($s) use ($branchStates, $cityCounts) {
            $s->branches_count = (int) ($branchStates[$s->id] ?? 0);
            $s->cities_count = (int) ($cityCounts[$s->id] ?? 0);
        });

        $cities = City::query()
            ->leftJoin('states', 'states.id', '=', 'cities.state_id')
            ->select('cities.*', 'states.state_name')
            ->orderBy('states.state_name')->orderBy('cities.city_name')
            ->get()
            ->each(fn ($c) => $c->branches_count = (int) ($branchCities[$c->id] ?? 0));

        return view('administrator.masters.index', compact('tab', 'states', 'cities'));
    }

    /* ---------------- States ---------------- */

    public function storeState(Request $request)
    {
        $data = $this->validateState($request);
        State::create($data + ['is_active' => 1]);

        return redirect()->route('admin.masters', ['tab' => 'states'])->with('success', 'State added.');
    }

    public function updateState(Request $request, State $state)
    {
        $data = $this->validateState($request, $state->id);
        $state->update($data);

        return redirect()->route('admin.masters', ['tab' => 'states'])->with('success', 'State updated.');
    }

    public function toggleState(State $state)
    {
        $state->update(['is_active' => $state->is_active ? 0 : 1]);

        return redirect()->route('admin.masters', ['tab' => 'states'])
            ->with('success', $state->state_name . ($state->is_active ? ' is active again.' : ' is now inactive.'));
    }

    public function destroyState(State $state)
    {
        $branches = DB::table('branches')->whereNull('deleted_at')->where('state_id', $state->id)->count();
        $cities = City::where('state_id', $state->id)->count();

        if ($branches || $cities) {
            $why = $branches ? "{$branches} " . str('branch')->plural($branches) . ($branches === 1 ? ' uses' : ' use') . ' it' : "it still has {$cities} " . str('city')->plural($cities);

            return redirect()->route('admin.masters', ['tab' => 'states'])
                ->with('error', "{$state->state_name} cannot be deleted because {$why}. Mark it inactive instead.");
        }

        $state->delete();

        return redirect()->route('admin.masters', ['tab' => 'states'])->with('success', 'State deleted.');
    }

    /* ---------------- Cities ---------------- */

    public function storeCity(Request $request)
    {
        $data = $this->validateCity($request);
        City::create($data + ['is_active' => 1]);

        return redirect()->route('admin.masters', ['tab' => 'cities'])->with('success', 'City added.');
    }

    public function updateCity(Request $request, City $city)
    {
        $data = $this->validateCity($request, $city->id);
        $city->update($data);

        return redirect()->route('admin.masters', ['tab' => 'cities'])->with('success', 'City updated.');
    }

    public function toggleCity(City $city)
    {
        $city->update(['is_active' => $city->is_active ? 0 : 1]);

        return redirect()->route('admin.masters', ['tab' => 'cities'])
            ->with('success', $city->city_name . ($city->is_active ? ' is active again.' : ' is now inactive.'));
    }

    public function destroyCity(City $city)
    {
        $branches = DB::table('branches')->whereNull('deleted_at')->where('city_id', $city->id)->count();
        if ($branches) {
            return redirect()->route('admin.masters', ['tab' => 'cities'])
                ->with('error', "{$city->city_name} cannot be deleted because {$branches} " . str('branch')->plural($branches) . ($branches === 1 ? ' uses' : ' use') . ' it. Mark it inactive instead.');
        }

        $city->delete();

        return redirect()->route('admin.masters', ['tab' => 'cities'])->with('success', 'City deleted.');
    }

    /* ---------------- Validation ---------------- */

    private function validateState(Request $request, ?int $ignoreId = null): array
    {
        $request->merge(['state_name' => $this->clean($request->input('state_name'))]);

        $data = $request->validate([
            'state_name' => ['required', 'string', 'max:191',
                Rule::unique('states', 'state_name')->whereNull('deleted_at')->ignore($ignoreId)],
        ], [
            'state_name.required' => 'Enter the state name.',
            'state_name.unique' => 'This state already exists.',
        ]);

        return ['state_name' => $data['state_name']];
    }

    private function validateCity(Request $request, ?int $ignoreId = null): array
    {
        $request->merge(['city_name' => $this->clean($request->input('city_name'))]);

        $data = $request->validate([
            'state_id' => ['required', 'integer', Rule::exists('states', 'id')->whereNull('deleted_at')],
            'city_name' => ['required', 'string', 'max:191',
                Rule::unique('cities', 'city_name')->where('state_id', $request->input('state_id'))->whereNull('deleted_at')->ignore($ignoreId)],
        ], [
            'state_id.required' => 'Choose the state.',
            'state_id.exists' => 'Choose a valid state.',
            'city_name.required' => 'Enter the city name.',
            'city_name.unique' => 'This city already exists in the selected state.',
        ]);

        return ['state_id' => (int) $data['state_id'], 'city_name' => $data['city_name']];
    }

    /** Existing rows are stored in capitals ("RAJASTHAN"), so new ones follow the same style. */
    private function clean(?string $value): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string) $value)));
    }
}
