<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveAnamnesisRequest;
use App\Models\Anamnesis;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Refractionist;
use App\Models\Store;
use App\Models\User;
use App\Services\SaveAnamnesis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnamnesisController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Anamnesis::visibleTo($user)->select(['input_date', 'code', (new Anamnesis)->getKeyName(), 'customer_id', 'store_id', 'refractionist_id'])->with(['customer', 'store', 'refractionist']);
        foreach (['customer_id', 'refractionist_id', 'store_id'] as $key) {
            if ($request->filled($key)) {
                $query->where($key, $request->input($key));
            }
        }
        if ($request->filled('date')) {
            $request->validate(['date' => 'date_format:Y-m-d']);
            $query->whereDate('input_date', $request->input('date'));
        }
        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(fn ($q) => $q->where('code', 'like', $term)->orWhereHas('customer', fn ($customers) => $customers->where('name', 'like', $term)));
        }

        return view('anamnesis.index', [
            ...$this->options($user),
            'exams' => $query->orderByDesc('input_date')->orderByDesc('code')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request->user(), new Anamnesis);
    }

    public function edit(Request $request, Anamnesis $anamnesis): View
    {
        abort_unless($request->user()->canManage(), 403);
        $anamnesis->authorizeAccess($request->user());

        return $this->form($request->user(), $anamnesis->load('attachments'));
    }

    /** @return array<string,mixed> */
    private function options(User $user, ?Anamnesis $exam = null): array
    {
        $storeId = $user->canManage() ? null : $user->store_id;
        abort_unless($user->canManage() || $storeId, 403);

        return [
            'customers' => Customer::visibleTo($user)->whereNotNull('store_id')->orderBy('name')->get([(new Customer)->getKeyName(), 'member_id', 'name', 'store_id', 'phone', 'email', 'birth_date']),
            'stores' => Store::when($storeId, fn ($q) => $q->whereKey($storeId))->when($exam, fn ($q) => $q->where('is_active', true))->orderBy('name')->get(),
            'refractionists' => Refractionist::when($storeId, fn ($q) => $q->where('store_id', $storeId))->when($exam, fn ($q) => $q->where(fn ($r) => $r->where('is_active', true)->orWhere((new Refractionist)->getKeyName(), $exam->refractionist_id)))->orderBy('name')->get(),
        ];
    }

    private function form(User $user, Anamnesis $anamnesis): View
    {
        return view('anamnesis.form', [
            ...$this->options($user, $anamnesis),
            'anamnesis' => $anamnesis,
            'products' => Product::where('category', 'Lens')->where(fn ($q) => $q->where('is_active', true)->orWhere((new Product)->getKeyName(), $anamnesis->product_id))->orderBy('name')->get(),
        ]);
    }

    public function store(SaveAnamnesisRequest $request, SaveAnamnesis $service): RedirectResponse
    {
        $exam = $service->save(new Anamnesis, $request->validated(), $request->user());

        return redirect()->route('anamnesis.show', $exam)->with('success', 'Anamnesis tersimpan.');
    }

    public function update(SaveAnamnesisRequest $request, Anamnesis $anamnesis, SaveAnamnesis $service): RedirectResponse
    {
        abort_unless($request->user()->canManage(), 403);
        $service->save($anamnesis, $request->validated(), $request->user());

        return redirect()->route('anamnesis.show', $anamnesis)->with('success', 'Anamnesis diperbarui.');
    }

    public function show(Request $request, Anamnesis $anamnesis): View
    {
        $anamnesis->authorizeAccess($request->user());

        return view('anamnesis.show', ['anamnesis' => $anamnesis->load(['store', 'customer', 'product', 'refractionist', 'user', 'attachments'])]);
    }

    public function file(Request $request, Anamnesis $anamnesis, string $attachment): StreamedResponse
    {
        $anamnesis->authorizeAccess($request->user());
        $file = $anamnesis->attachments()->findOrFail($attachment);

        return Storage::disk('local')->response($file->file_path, $file->file_name, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(Request $request, Anamnesis $anamnesis): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        if ($anamnesis->attachments()->exists() || collect(['purpose', 'glasses_usage', 'lifestyle', 'health_history'])->contains(fn (string $group): bool => count($anamnesis->choices($group)) > 0)) {
            return back()->withErrors(['delete' => 'Anamnesis memiliki data terkait dan tidak dapat dihapus.']);
        }
        $anamnesis->delete();

        return redirect()->route('anamnesis.index')->with('success', 'Anamnesis dihapus.');
    }
}
