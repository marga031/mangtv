<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use App\Services\RecordArchiveService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OwnerController extends Controller
{
    public function services(Request $request): View
    {
        $this->requireOwner($request);
        $services = DB::table('services')->orderBy('service_name')->paginate(20);

        return view('owner.services', compact('services'));
    }

    public function storeService(Request $request): RedirectResponse
    {
        $this->requireOwner($request);
        $data = $this->validatedServiceData($request);
        $data['is_special_service'] = in_array($data['service_type'], ['rush', 'linen', 'comforter'], true);
        DB::table('services')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Service created.');
    }

    public function updateService(Request $request, int $serviceId): RedirectResponse
    {
        $this->requireOwner($request);
        $data = $this->validatedServiceData($request);
        $data['is_special_service'] = in_array($data['service_type'], ['rush', 'linen', 'comforter'], true);
        abort_unless(DB::table('services')->where('service_id', $serviceId)->exists(), 404);
        DB::table('services')->where('service_id', $serviceId)->update($data + ['updated_at' => now()]);

        return back()->with('success', 'Service updated.');
    }

    private function validatedServiceData(Request $request): array
    {
        return $request->validate(['service_name' => ['required', 'string', 'max:120'],            'description' => ['nullable', 'string', 'max:1000'],            'service_type' => ['required', 'in:full_service,self_service,linen,comforter,rush,other'],            'pricing_method' => ['required', 'in:per_kg,fixed'],            'price' => ['required', 'numeric', 'min:0'],            'price_8_to_8_5' => ['nullable', 'numeric', 'min:0'],            'status' => ['required', 'in:active,inactive']]);
    }

    public function deleteService(Request $request, int $serviceId): RedirectResponse
    {
        $this->requireOwner($request);
        abort_unless(DB::table('services')->where('service_id', $serviceId)->exists(), 404);
        DB::table('services')->where('service_id', $serviceId)->update(['status' => 'inactive', 'updated_at' => now()]);

        return back()->with('success', 'Service deactivated. Existing records are preserved.');
    }

    public function expenses(Request $request): View
    {
        $this->requireOwner($request);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'string', 'max:100'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $query = DB::table('expenses')->leftJoin('users', 'users.user_id', '=', 'expenses.recorded_by')->select('expenses.*', 'users.full_name as recorded_by_name')
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(fn ($s) => $s->where('expenses.description', 'like', "%{$search}%")->orWhere('expenses.category', 'like', "%{$search}%")))
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('expenses.category', $category))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('expenses.expense_date', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('expenses.expense_date', '<=', $date));
        $total = (clone $query)->sum('expenses.amount');
        $expenses = $query->orderByDesc('expense_date')->paginate(20)->withQueryString();
        $categories = $this->expenseCategories();
        $expenseKey = Schema::hasColumn('expenses', 'expense_id') ? 'expense_id' : 'id';

        return view('owner.expenses', compact('expenses', 'total', 'categories', 'filters', 'expenseKey'));
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $this->requireOwner($request);
        $data = $this->validatedExpense($request);
        $this->ensureExpenseUnique($data);
        DB::table('expenses')->insert($data + ['recorded_by' => $request->user()->user_id, 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Expense recorded.');
    }

    public function updateExpense(Request $request, int $expenseId): RedirectResponse
    {
        $this->requireOwner($request);
        $expenseKey = Schema::hasColumn('expenses', 'expense_id') ? 'expense_id' : 'id';
        abort_unless(DB::table('expenses')->where($expenseKey, $expenseId)->exists(), 404);
        $data = $this->validatedExpense($request);
        $this->ensureExpenseUnique($data, $expenseId);
        DB::table('expenses')->where($expenseKey, $expenseId)->update($data + ['updated_at' => now()]);

        return back()->with('success', 'Expense updated.');
    }

    public function deleteExpense(Request $request, int $expenseId): RedirectResponse
    {
        $this->requireOwner($request);
        $expenseKey = Schema::hasColumn('expenses', 'expense_id') ? 'expense_id' : 'id';
        abort_unless(DB::table('expenses')->where($expenseKey, $expenseId)->exists(), 404);
        DB::transaction(fn () => app(RecordArchiveService::class)->archive('expenses', $expenseKey, $expenseId, $request->user()->user_id));

        return back()->with('success', 'Expense moved to the archive. It can be restored before permanent removal.');
    }

    private function validatedExpense(Request $request): array
    {
        return $request->validate([
            'category' => ['required', 'string', 'in:'.implode(',', $this->expenseCategories())],
            'description' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function ensureExpenseUnique(array $data, ?int $exceptId = null): void
    {
        $duplicate = DB::table('expenses')->where('category', $data['category'])->where('description', $data['description'])
            ->where('amount', $data['amount'])->whereDate('expense_date', $data['expense_date'])
            ->when($exceptId, function ($q) use ($exceptId): void {
                $expenseKey = Schema::hasColumn('expenses', 'expense_id') ? 'expense_id' : 'id';
                $q->where($expenseKey, '<>', $exceptId);
            })->exists();
        if ($duplicate) {
            throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'This expense appears to be a duplicate. Review the existing expense before saving.']);
        }
    }

    private function expenseCategories(): array
    {
        return ['Electricity', 'Water Bill', 'Detergents and Cleaning Supplies', 'Laundry Supplies', 'Equipment Maintenance', 'Equipment Repair', 'Employee Salaries', 'Rent', 'Transportation', 'Internet and Communication', 'Other Expenses'];
    }

    public function reports(Request $request): View|RedirectResponse|StreamedResponse
    {
        $this->requireOwner($request);
        $data = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $from = $data['from'] ?? now()->startOfMonth()->toDateString();
        $to = $data['to'] ?? now()->toDateString();
        $paymentsQuery = DB::table('payments')->leftJoin('reservations', 'reservations.reservation_id', '=', 'payments.reservation_id')->leftJoin('customers', 'customers.customer_id', '=', 'reservations.customer_id')->where('payments.payment_status', 'paid')->whereBetween('payments.paid_at', [$from.' 00:00:00', $to.' 23:59:59']);
        $paymentRows = (clone $paymentsQuery)->selectRaw("'Payment' as entry_type, payments.payment_reference as reference, reservations.reservation_code as reservation_reference, customers.full_name as customer_name, payments.payment_method as method, payments.paid_at as recorded_at, payments.amount as amount");
        $completedReservationRows = DB::table('reservations')->leftJoin('customers', 'customers.customer_id', '=', 'reservations.customer_id')->where('reservations.status', 'completed')->whereBetween('reservations.completed_at', [$from.' 00:00:00', $to.' 23:59:59'])->selectRaw("'Completed reservation' as entry_type, NULL as reference, reservations.reservation_code as reservation_reference, customers.full_name as customer_name, NULL as method, reservations.completed_at as recorded_at, reservations.total_price as amount");
        $analyticsRows = (clone $paymentRows)->unionAll($completedReservationRows);
        $transactions = DB::query()->fromSub(clone $analyticsRows, 'analytics_rows')->orderByDesc('recorded_at')->paginate(30)->withQueryString();
        $sales = (float) (clone $paymentsQuery)->sum('payments.amount');
        $expenses = (float) DB::table('expenses')->whereBetween('expense_date', [$from, $to])->sum('amount');
        if ($request->query('export') === 'csv') {
            $rows = DB::query()->fromSub(clone $analyticsRows, 'analytics_rows')->orderBy('recorded_at')->get();

            return response()->streamDownload(function () use ($rows): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Type', 'Payment reference', 'Reservation', 'Customer', 'Method', 'Recorded at', 'Amount']);
                foreach ($rows as $row) {
                    fputcsv($out, (array) $row);
                } fclose($out);
            }, 'sales-report.csv', ['Content-Type' => 'text/csv']);
        }

        return view('owner.reports', compact('transactions', 'sales', 'expenses', 'from', 'to'));
    }

    private function requireOwner(Request $request): void
    {
        abort_unless($request->user()?->role === 'owner', 403);
    }
}
