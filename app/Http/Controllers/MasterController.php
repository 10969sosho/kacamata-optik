<?php

namespace App\Http\Controllers;

use App\Models\Anamnesis;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Refractionist;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterController extends Controller
{
    private const TITLES = ['outlets' => 'Outlet', 'products' => 'Produk', 'sales' => 'Sales Person', 'supervisors' => 'Supervisor Toko', 'refractionists' => 'Refractionist'];

    private function section(Request $request): string
    {
        return explode('.', $request->route()->getName())[0];
    }

    private function records(string $section): Builder
    {
        return match ($section) {
            'sales' => User::where('role', 'staff')->with('store'),
            'supervisors' => User::where('role', 'supervisor')->with('store'),
            'outlets' => Store::query(),
            'products' => Product::query(),
            'refractionists' => Refractionist::with('store'),
        };
    }

    public function index(Request $request): View
    {
        $section = $this->section($request);
        $query = $this->records($section);
        if ($request->user()->isStaff()) {
            $query->where('is_active', true);
        }
        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(function (Builder $builder) use ($term, $section): void {
                $builder->where('name', 'like', $term)->orWhere(in_array($section, ['sales', 'supervisors'], true) ? 'email' : 'code', 'like', $term);
                if (in_array($section, ['sales', 'supervisors'], true)) {
                    $builder->orWhere('user_id', 'like', $term);
                }
                if ($section === 'products') {
                    $builder->orWhere('brand', 'like', $term);
                }
            });
        }
        if ($section === 'products' && $request->filled('category')) {
            $query->where('category', (string) $request->string('category'));
        }

        return view('masters.index', ['section' => $section, 'title' => self::TITLES[$section], 'records' => $query->orderBy('name')->orderBy($query->getModel()->getKeyName())->paginate(15)->withQueryString()]);
    }

    public function form(Request $request, ?string $id = null): View
    {
        $section = $this->section($request);
        $query = $this->records($section);
        $record = $id !== null ? $query->findOrFail($id) : $query->getModel();

        return view('masters.form', ['section' => $section, 'title' => self::TITLES[$section], 'record' => $record, 'stores' => in_array($section, ['sales', 'supervisors', 'refractionists']) ? Store::where('is_active', true)->orWhere((new Store)->getKeyName(), $record->store_id)->orderBy('name')->get() : []]);
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $section = $this->section($request);
        $record = $this->records($section)->findOrFail($id);
        $key = $record->getKey();
        $linked = match ($section) {
            'sales', 'supervisors' => Anamnesis::withTrashed()->where('input_by', $key)->exists()
                || Customer::where('input_by', $key)->orWhere('user_id', $key)->exists()
                || (Schema::hasColumn('transactions', 'user_id') && DB::table('transactions')->where('user_id', $key)->exists())
                || (Schema::hasColumn('transactions', 'input_by') && DB::table('transactions')->whereIn('input_by', [$key, $record->name])->exists())
                || (Schema::hasTable('transaction_users') && Schema::hasColumn('transaction_users', 'user_id') && DB::table('transaction_users')->where('user_id', $key)->exists()),
            'products' => Anamnesis::withTrashed()->where('product_id', $key)->exists(),
            'refractionists' => Anamnesis::withTrashed()->where('refractionist_id', $key)->exists(),
            'outlets' => User::where('store_id', $key)->exists() || Customer::where('store_id', $key)->exists()
                || Refractionist::where('store_id', $key)->exists() || Anamnesis::withTrashed()->where('store_id', $key)->exists(),
        };
        if ($linked) {
            return back()->withErrors(['delete' => 'Data terkait dengan data lain dan tidak dapat dihapus.']);
        }
        try {
            $record->delete();
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23503', '19'], true)) {
                return back()->withErrors(['delete' => 'Data terkait dengan data lain dan tidak dapat dihapus.']);
            }
            throw $exception;
        }

        return redirect()->route($section.'.index')->with('success', 'Data dihapus.');
    }

    public function save(Request $request, ?string $id = null): RedirectResponse
    {
        $section = $this->section($request);
        $query = $this->records($section);
        $record = $id !== null ? $query->findOrFail($id) : $query->getModel();
        $storeRules = ['required', config('app.business_keys') ? 'string' : 'integer', Rule::exists('stores', (new Store)->getKeyName())->where('is_active', true)];
        if ($id !== null && $record->store_id && (string) $record->store_id === (string) $request->input('store_id')) {
            $storeRules = ['required', config('app.business_keys') ? 'string' : 'integer', Rule::in([$record->store_id])];
        }
        $rules = match ($section) {
            'outlets' => ['code' => [$id !== null ? 'exclude' : 'required', 'alpha_dash:ascii', 'max:6', Rule::unique('stores', 'code')], 'email' => 'nullable|email|max:100', 'address' => 'nullable|string|max:200', 'phone' => 'nullable|string|max:50'],
            'sales', 'supervisors' => ['role' => ['sometimes', Rule::in(['staff', 'supervisor'])], 'store_id' => $storeRules, 'phone' => ['nullable', 'string', 'max:50', Rule::unique('users', 'phone')->ignore($record)], 'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($record)], 'password' => [$id !== null ? 'nullable' : 'required', 'string', 'min:8', 'max:72']],
            'refractionists' => ['store_id' => $storeRules, 'notes' => 'nullable|string|max:5000'],
            'products' => ['code' => ['required', 'string', 'max:191', 'not_regex:~[/#?]~', Rule::unique('products', 'code')->ignore($record)], 'category' => ['required', Rule::in(Product::CATEGORIES)], 'type' => 'nullable|string|max:191', 'brand' => 'nullable|string|max:191', 'price' => 'required|numeric|decimal:0,2|min:0|max:999999999999.99', 'notes' => 'nullable|string|max:5000'],
        };
        $data = $request->validate($rules + ['name' => ['required', 'string', $section === 'outlets' ? 'max:50' : 'max:191'], 'is_active' => 'required|boolean']);
        if (in_array($section, ['sales', 'supervisors'], true)) {
            $data['role'] = $section === 'supervisors' ? 'supervisor' : 'staff';
            $data['status'] = $data['is_active'] ? 'active' : 'inactive';
            unset($data['is_active']);
            if (empty($data['password'])) {
                unset($data['password']);
            }
        }
        DB::transaction(function () use ($record, $section, $data): void {
            if (in_array($section, ['sales', 'supervisors'], true) && ! $record->exists) {
                Store::orderBy('code')->lockForUpdate()->firstOrFail();
            }
            if ($section === 'refractionists' && ! $record->exists) {
                Store::orderBy('code')->lockForUpdate()->firstOrFail();
                $prefix = 'ESY-R-'.now()->format('y').'-';
                $number = Refractionist::where('code', 'like', $prefix.'%')->count();
                do {
                    $data['code'] = $prefix.sprintf('%03d', ++$number);
                } while (Refractionist::where('code', $data['code'])->exists());
            }
            $record->fill($data)->save();
        }, 3);

        return redirect()->route($section.'.index')->with('success', self::TITLES[$section].' berhasil disimpan.');
    }
}
