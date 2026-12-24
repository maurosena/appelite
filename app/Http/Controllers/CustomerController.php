<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $birthdayAlerts = Customer::buildBirthdayAlertsPayload(3);
        if ($birthdayAlerts !== null) {
            $request->session()->now('birthday_alerts', $birthdayAlerts);
        }

        $query = Customer::with([
            'activeCreditAccounts.installments',
            'pendingInstallments.creditAccount.sale',
        ])->withCount(['sales', 'creditAccounts']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('document_number', "%{$search}%")
                    ->orWhereLike('phone', "%{$search}%");
            });
        }

        $customers = $query->orderByDesc('current_balance')->orderBy('name')->paginate(12)->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'in:CC,NIT,CE,TI,PAS'],
            'document_number' => ['required', 'string', 'max:50', 'unique:customers,document_number'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'personal_reference_name' => ['nullable', 'string', 'max:255'],
            'personal_reference_phone' => ['nullable', 'string', 'max:50'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['current_balance'] = 0;
        $validated['is_active'] = true;

        $customer = Customer::create($validated);

        $redirect = back()->with('success', "Cliente {$customer->name} registrado con éxito.");

        $daysUntil = $customer->daysUntilNextBirthday();
        if ($daysUntil !== null && $daysUntil <= 3) {
            $birthdayAlerts = Customer::buildBirthdayAlertsPayload(3);
            if ($birthdayAlerts !== null) {
                $redirect->with('birthday_alerts', $birthdayAlerts);
            }
        }

        return $redirect;
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'in:CC,NIT,CE,TI,PAS'],
            'document_number' => ['required', 'string', 'max:50', Rule::unique('customers', 'document_number')->ignore($customer->id)],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'personal_reference_name' => ['nullable', 'string', 'max:255'],
            'personal_reference_phone' => ['nullable', 'string', 'max:50'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $customer->update($validated);

        $redirect = back()->with('success', "Datos de {$customer->name} actualizados.");

        $daysUntil = $customer->daysUntilNextBirthday();
        if ($daysUntil !== null && $daysUntil <= 3) {
            $birthdayAlerts = Customer::buildBirthdayAlertsPayload(3);
            if ($birthdayAlerts !== null) {
                $redirect->with('birthday_alerts', $birthdayAlerts);
            }
        }

        return $redirect;
    }
}
