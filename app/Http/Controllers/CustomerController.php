<?php

namespace App\Http\Controllers;

use App\Models\Anamnesis;
use App\Models\Customer;
use App\Models\Store;
use App\Services\CustomerCreator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $customers = Customer::query()->with('store')
            ->when(! config('app.legacy_sales'), fn (Builder $q) => $q->visibleTo($request->user()))
            ->when(config('app.legacy_sales'), fn (Builder $q) => $q
                ->withCount('transactions')
                ->withSum(['transactions as total_spending' => fn ($q) => $q->whereNotIn('sales_status', ['cancelled', 'refunded'])], 'grandtotal')
                ->withMax(['transactions as last_transaction_at' => fn ($q) => $q->whereNotIn('sales_status', ['cancelled', 'refunded'])], 'sales_date')
                ->withMax(['transactions as last_exam_at' => fn ($q) => $q->whereHas('prescriptions')], 'sales_date'))
            ->when($request->filled('q'), fn ($q) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$request->string('q')}%")
                    ->orWhere('phone', 'like', "%{$request->string('q')}%")
                    ->orWhere('member_id', 'like', "%{$request->string('q')}%"),
            ))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->user()->canManage() && $request->boolean('unassigned'), fn (Builder $query) => $query->whereNull('store_id'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        if (config('app.legacy_sales')) {
            $customers->getCollection()->each(function (Customer $customer): void {
                $lastExam = $customer->last_exam_at ?: $customer->last_transaction_at;
                $customer->needs_exam_reminder = $lastExam === null || strtotime((string) $lastExam) < strtotime('-1 year');
            });
        }

        return view('customers.index', [
            'customers' => $customers,
            'filters' => $request->only(['q', 'status', 'unassigned']),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Customer);
    }

    public function store(Request $request, CustomerCreator $creator): RedirectResponse
    {
        if (config('app.legacy_sales')) {
            $data = $this->validated($request);
            $data['member_id'] = Customer::generateMemberId();
            $data['registered_at'] = $data['registered_at'] ?? now()->toDateString();
            $data['status'] = $request->input('status', 'active');

            $customer = Customer::create($data);
        } else {
            $customer = $creator->create($request->all(), $request->user());
        }

        return redirect()->route('customers.show', $customer)
            ->with('success', "Customer {$customer->name} terdaftar dengan Customer ID {$customer->member_id}.");
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $this->authorizeCustomer($customer);
        if (Anamnesis::withTrashed()->where('customer_id', $customer->getKey())->exists() || $customer->transactions()->exists()) {
            return back()->withErrors(['delete' => 'Customer memiliki data terkait dan tidak dapat dihapus.']);
        }
        try {
            $customer->delete();
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23503', '19'], true)) {
                return back()->withErrors(['delete' => 'Customer memiliki data terkait dan tidak dapat dihapus.']);
            }
            throw $exception;
        }

        return redirect()->route('customers.index')->with('success', 'Customer dihapus.');
    }

    public function show(Customer $customer): View
    {
        $this->authorizeCustomer($customer);
        $customer->load(['store', 'creator']);
        if (config('app.legacy_sales')) {
            $customer->load([
                'transactionPrescriptions' => fn ($q) => $q->orderByDesc('transactions.sales_date'),
                'transactions' => fn ($q) => $q->with('items')->latest('sales_date'),
            ]);
        }

        $exams = config('app.legacy_sales') ? collect() : Anamnesis::visibleTo(auth()->user())->where('customer_id', $customer->getKey())->with('refractionist')->orderByDesc('input_date')->orderByDesc('code')->get();

        return view('customers.show', ['customer' => $customer, 'exams' => $exams]);
    }

    public function edit(Customer $customer): View
    {
        $this->authorizeCustomer($customer);
        abort_unless(auth()->user()->canManage(), 403);

        return $this->form($customer);
    }

    private function authorizeCustomer(Customer $customer): void
    {
        if (! config('app.legacy_sales')) {
            abort_unless(Customer::visibleTo(auth()->user())->whereKey($customer)->exists(), 404);
        }
    }

    private function form(Customer $customer): View
    {
        $stores = auth()->user()->canManage() && ! config('app.legacy_sales') ? Store::where('is_active', true)->orderBy('name')->get() : collect();

        return view('customers.form', compact('customer', 'stores'));
    }

    public function update(Request $request, Customer $customer, CustomerCreator $creator): RedirectResponse
    {
        $this->authorizeCustomer($customer);
        abort_unless($request->user()->canManage(), 403);
        if (config('app.legacy_sales')) {
            $data = $this->validated($request, $customer);
            $data['status'] = $request->input('status', $customer->status);
        } else {
            $data = $creator->validated($request->all(), $request->user(), $customer);
        }

        $customer->update($data);

        return redirect()->route('customers.show', $customer)->with('success', 'Data customer diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Customer $customer = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20', 'unique:customers,phone'.($customer ? ','.$customer->id : '')],
            'email' => ['nullable', 'email', 'max:120', 'unique:customers,email'.($customer ? ','.$customer->id : '')],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:Laki-laki,Perempuan'],
            'address' => ['nullable', 'string', 'max:255'],
            'registered_at' => ['nullable', 'date'],
        ]);
    }
}
