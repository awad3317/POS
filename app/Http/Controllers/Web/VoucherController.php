<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\EmployeeTransaction;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Shift;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\CustomerAccountService;
use App\Services\EmployeeAccountService;
use App\Services\SupplierAccountService;
use App\Support\ArabicMoneyWords;
use App\Support\DisplayFormat;
use App\Support\MoneyMath;
use App\Support\WhatsAppLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function __construct(
        protected CustomerAccountService $customerAccountService,
        protected SupplierAccountService $supplierAccountService,
        protected EmployeeAccountService $employeeAccountService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $store = $user->store;
        $filter = (string) $request->query('type', 'all');

        $vouchers = collect();

        if (in_array($filter, ['all', 'receipt'], true)) {
            $receipts = Payment::forStore($store->id)
                ->where('payment_type', 'credit_settlement')
                ->with(['customer', 'user'])
                ->latest('paid_at')
                ->limit(60)
                ->get();

            foreach ($receipts as $r) {
                $vouchers->push([
                    'ts' => $r->paid_at?->getTimestamp() ?? $r->created_at?->getTimestamp() ?? 0,
                    'voucher_kind' => 'receipt',
                    'voucher_number' => $this->formatVoucherNumber('RV', $r->id, $r->paid_at),
                    'label' => 'سند قبض عميل',
                    'party_name' => $r->customer?->name ?? 'عميل',
                    'method_label' => $this->methodLabel($r->method),
                    'amount' => $r->amount,
                    'date' => DisplayFormat::formatDateTime($r->paid_at ?? $r->created_at),
                    'notes' => $r->notes ?: 'تسديد من حساب مديونية العميل',
                    'url' => route('vouchers.receipt.show', $r->id),
                ]);
            }
        }

        if (in_array($filter, ['all', 'payment'], true) && $user->can('suppliers.manage')) {
            $supplierPayments = SupplierPayment::forStore($store->id)
                ->with(['supplier', 'user'])
                ->latest('paid_at')
                ->limit(60)
                ->get();

            foreach ($supplierPayments as $sp) {
                $vouchers->push([
                    'ts' => $sp->paid_at?->getTimestamp() ?? $sp->created_at?->getTimestamp() ?? 0,
                    'voucher_kind' => 'payment',
                    'voucher_number' => $this->formatVoucherNumber('PV-S', $sp->id, $sp->paid_at),
                    'label' => 'سند صرف مورد',
                    'party_name' => $sp->supplier?->name ?? 'مورد',
                    'method_label' => $this->methodLabel($sp->method),
                    'amount' => $sp->amount,
                    'date' => DisplayFormat::formatDateTime($sp->paid_at ?? $sp->created_at),
                    'notes' => $sp->notes ?: 'دفعة من حساب المورد',
                    'url' => route('vouchers.supplier.show', $sp->id),
                ]);
            }
        }

        if (in_array($filter, ['all', 'payment'], true) && $user->can('employees.manage')) {
            $empPayouts = EmployeeTransaction::forStore($store->id)
                ->whereIn('type', ['advance', 'salary_payout'])
                ->with(['employee', 'user'])
                ->latest('transaction_date')
                ->limit(60)
                ->get();

            foreach ($empPayouts as $et) {
                $vouchers->push([
                    'ts' => $et->transaction_date?->getTimestamp() ?? $et->created_at?->getTimestamp() ?? 0,
                    'voucher_kind' => 'payment',
                    'voucher_number' => $this->formatVoucherNumber('PV-E', $et->id, $et->transaction_date),
                    'label' => $et->type === 'salary_payout' ? 'سند صرف راتب' : 'سند صرف سلفة عامل',
                    'party_name' => $et->employee?->name ?? 'عامل',
                    'method_label' => $this->sourceLabel($et->payment_source),
                    'amount' => $et->amount,
                    'date' => DisplayFormat::formatDateTime($et->transaction_date ?? $et->created_at),
                    'notes' => $et->notes ?: ($et->type === 'salary_payout' ? 'صرف مستحقات راتب' : 'سلفة عامل'),
                    'url' => route('vouchers.employee.show', $et->id),
                ]);
            }
        }

        $vouchers = $vouchers->sortByDesc('ts')->values();

        $customers = Customer::forStore($store->id)->orderBy('name')->get(['id', 'name', 'phone', 'current_balance']);
        $suppliers = $user->can('suppliers.manage')
            ? Supplier::forStore($store->id)->orderBy('name')->get(['id', 'name', 'phone', 'current_balance'])
            : collect();
        $employees = $user->can('employees.manage')
            ? Employee::forStore($store->id)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone', 'current_balance'])
            : collect();
        $openShifts = Shift::forStore($store->id)->where('status', 'open')->with('terminal')->get();

        return view('admin.vouchers.index', compact(
            'store',
            'filter',
            'vouchers',
            'customers',
            'suppliers',
            'employees',
            'openShifts'
        ));
    }

    public function storeReceipt(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', 'string', 'in:cash,kuraimi,jawali,floosak,onecash,card,bank_transfer'],
            'shift_id' => ['nullable', 'integer'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $customer = Customer::forStore($request->user()->store_id)->findOrFail($validated['customer_id']);
        $res = $this->customerAccountService->recordCreditSettlement($customer, $validated, $request->user());

        return redirect()
            ->route('vouchers.receipt.show', $res['payment']->id)
            ->with('success', 'تم إصدار سند القبض الرسمي وخصم المبلغ من مديونية العميل.');
    }

    public function storeSupplierVoucher(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('suppliers.manage'), 403);

        $validated = $request->validate([
            'supplier_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', 'string', 'in:cash,kuraimi,jawali,floosak,onecash,bank_transfer'],
            'payment_source' => ['required', 'string', 'in:cash_drawer,owner_pocket,bank'],
            'shift_id' => ['nullable', 'integer'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $supplier = Supplier::forStore($request->user()->store_id)->findOrFail($validated['supplier_id']);
        $res = $this->supplierAccountService->recordSupplierPayment($supplier, $validated, $request->user());

        return redirect()
            ->route('vouchers.supplier.show', $res['supplier_payment']->id)
            ->with('success', 'تم إصدار سند الصرف الرسمي للمورد وتحديث رصيده.');
    }

    public function storeEmployeeVoucher(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('employees.manage'), 403);

        $validated = $request->validate([
            'employee_id' => ['required', 'integer'],
            'type' => ['required', 'string', 'in:advance,salary_payout'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_source' => ['required', 'string', 'in:cash_drawer,owner_pocket,kuraimi,jawali,floosak,bank'],
            'shift_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $employee = Employee::forStore($request->user()->store_id)->findOrFail($validated['employee_id']);
        $res = $this->employeeAccountService->recordAdvanceOrPayout($employee, $validated, $request->user());

        return redirect()
            ->route('vouchers.employee.show', $res['transaction']->id)
            ->with('success', 'تم إصدار سند الصرف الرسمي للعامل وتحديث حسابه.');
    }

    public function showReceipt(Request $request, Payment $payment): View
    {
        $store = $request->user()->store;
        $payment->load(['customer', 'user', 'branch', 'order']);

        $customer = $payment->customer;
        $currentBalance = $customer ? MoneyMath::money($customer->current_balance) : null;

        $voucherNumber = $this->formatVoucherNumber('RV', $payment->id, $payment->paid_at);
        $amountWords = ArabicMoneyWords::toWords($payment->amount, $store->currency_code, $store->decimal_places);
        $methodText = $this->methodLabel($payment->method);
        $currency = $store->currency_symbol ?: 'ر.ي';
        $amountFmt = DisplayFormat::formatMoney($payment->amount, $store->decimal_places);
        $remainingFmt = $currentBalance !== null ? DisplayFormat::formatMoney($currentBalance, $store->decimal_places) : null;

        $waLines = [
            "🧾 *سند قبض رسمي — {$store->name}*",
            "رقم السند: *{$voucherNumber}*",
            'التاريخ: ' . DisplayFormat::formatDateTime($payment->paid_at ?? $payment->created_at),
            'استلمنا من الأخ/السادة: *' . ($customer?->name ?? 'عميل') . '*',
            "المبلغ المستلم: *{$amountFmt} {$currency}*",
            "({$amountWords})",
            "طريقة الدفع: {$methodText}" . ($payment->reference_number ? " — مرجع: {$payment->reference_number}" : ''),
            'البيان: ' . ($payment->notes ?: 'تسديد دفعة من الحساب الآجل'),
        ];
        if ($remainingFmt !== null) {
            $waLines[] = "الرصيد المتبقي في حسابكم حالياً: *{$remainingFmt} {$currency}*";
        }
        $waLines[] = 'شكراً لتعاملكم معنا.';

        $document = [
            'kind' => 'receipt',
            'title' => 'سند قبض رسمي',
            'subtitle' => 'RECEIPT VOUCHER',
            'voucher_number' => $voucherNumber,
            'date' => DisplayFormat::formatDateTime($payment->paid_at ?? $payment->created_at),
            'party_label' => 'استلمنا من السيد / السادة',
            'party_name' => $customer?->name ?? 'عميل نقدي',
            'party_phone' => $customer?->phone,
            'amount' => $payment->amount,
            'amount_words' => $amountWords,
            'method_label' => $methodText,
            'reference_number' => $payment->reference_number,
            'description' => $payment->notes ?: ($payment->order ? "دفعة على الفاتورة رقم {$payment->order->invoice_number}" : 'دفعة تسديد من حساب المديونية الآجلة'),
            'balance_before' => null,
            'balance_after' => $currentBalance,
            'balance_after_label' => 'إجمالي الرصيد المتبقي على العميل حالياً',
            'issuer_name' => $payment->user?->name ?? $request->user()->name,
            'whatsapp_url' => WhatsAppLink::build($customer?->whatsapp ?: $customer?->phone, implode("\n", $waLines)),
            'back_url' => $customer ? route('customers.statement', $customer->id) : route('vouchers.index'),
        ];

        return view('admin.documents.voucher', compact('store', 'document'));
    }

    public function showSupplierPayment(Request $request, SupplierPayment $supplierPayment): View
    {
        abort_unless($request->user()->can('suppliers.manage'), 403);

        $store = $request->user()->store;
        $supplierPayment->load(['supplier', 'user', 'branch', 'purchase']);
        $supplier = $supplierPayment->supplier;

        $voucherNumber = $this->formatVoucherNumber('PV-S', $supplierPayment->id, $supplierPayment->paid_at);
        $amountWords = ArabicMoneyWords::toWords($supplierPayment->amount, $store->currency_code, $store->decimal_places);
        $methodText = $this->methodLabel($supplierPayment->method);
        $currency = $store->currency_symbol ?: 'ر.ي';
        $amountFmt = DisplayFormat::formatMoney($supplierPayment->amount, $store->decimal_places);
        $afterFmt = DisplayFormat::formatMoney($supplierPayment->balance_after, $store->decimal_places);

        $waLines = [
            "🧾 *سند صرف رسمي — {$store->name}*",
            "رقم السند: *{$voucherNumber}*",
            'التاريخ: ' . DisplayFormat::formatDateTime($supplierPayment->paid_at ?? $supplierPayment->created_at),
            'يصرف للإخوة / السادة: *' . ($supplier?->name ?? 'مورد') . '*',
            "المبلغ المصروف: *{$amountFmt} {$currency}*",
            "({$amountWords})",
            "طريقة الصرف: {$methodText}" . ($supplierPayment->reference_number ? " — مرجع: {$supplierPayment->reference_number}" : ''),
            'البيان: ' . ($supplierPayment->notes ?: 'تسديد دفعة من حساب التوريد'),
            "الرصيد المتبقي لكم بعد السند: *{$afterFmt} {$currency}*",
        ];

        $document = [
            'kind' => 'payment',
            'title' => 'سند صرف رسمي (مورد)',
            'subtitle' => 'PAYMENT VOUCHER',
            'voucher_number' => $voucherNumber,
            'date' => DisplayFormat::formatDateTime($supplierPayment->paid_at ?? $supplierPayment->created_at),
            'party_label' => 'يصرف للسيد / السادة (المورد)',
            'party_name' => $supplier?->name ?? 'مورد',
            'party_phone' => $supplier?->phone,
            'amount' => $supplierPayment->amount,
            'amount_words' => $amountWords,
            'method_label' => $methodText . ' (' . $this->sourceLabel($supplierPayment->payment_source) . ')',
            'reference_number' => $supplierPayment->reference_number,
            'description' => $supplierPayment->notes ?: 'دفعة سداد من حساب المشتريات والتوريد',
            'balance_before' => $supplierPayment->balance_before,
            'balance_after' => $supplierPayment->balance_after,
            'balance_after_label' => 'الرصيد المتبقي للمورد بعد هذا السند',
            'issuer_name' => $supplierPayment->user?->name ?? $request->user()->name,
            'whatsapp_url' => WhatsAppLink::build($supplier?->whatsapp ?: $supplier?->phone, implode("\n", $waLines)),
            'back_url' => $supplier ? route('suppliers.statement', $supplier->id) : route('vouchers.index'),
        ];

        return view('admin.documents.voucher', compact('store', 'document'));
    }

    public function showEmployeeVoucher(Request $request, EmployeeTransaction $employeeTransaction): View
    {
        abort_unless($request->user()->can('employees.manage'), 403);

        $store = $request->user()->store;
        $employeeTransaction->load(['employee', 'user', 'branch']);
        $employee = $employeeTransaction->employee;

        $voucherNumber = $this->formatVoucherNumber('PV-E', $employeeTransaction->id, $employeeTransaction->transaction_date);
        $amountWords = ArabicMoneyWords::toWords($employeeTransaction->amount, $store->currency_code, $store->decimal_places);
        $typeLabel = match ($employeeTransaction->type) {
            'salary_payout' => 'سند صرف راتب موظف / عامل',
            'advance' => 'سند صرف سلفة عامل',
            'bonus' => 'إشعار استحقاق مكافأة',
            'deduction' => 'إشعار خصم إداري',
            default => 'سند حركة حساب عامل',
        };
        $currency = $store->currency_symbol ?: 'ر.ي';
        $amountFmt = DisplayFormat::formatMoney($employeeTransaction->amount, $store->decimal_places);
        $afterFmt = DisplayFormat::formatMoney($employeeTransaction->balance_after, $store->decimal_places);

        $waLines = [
            "🧾 *{$typeLabel} — {$store->name}*",
            "رقم السند: *{$voucherNumber}*",
            'التاريخ: ' . DisplayFormat::formatDateTime($employeeTransaction->transaction_date ?? $employeeTransaction->created_at),
            'الموظف / العامل: *' . ($employee?->name ?? 'عامل') . '*',
            "المبلغ: *{$amountFmt} {$currency}*",
            "({$amountWords})",
            'البيان: ' . ($employeeTransaction->notes ?: $typeLabel),
            "صافي الرصيد بعد الحركة: *{$afterFmt} {$currency}*",
        ];

        $document = [
            'kind' => 'payment',
            'title' => $typeLabel,
            'subtitle' => 'EMPLOYEE VOUCHER',
            'voucher_number' => $voucherNumber,
            'date' => DisplayFormat::formatDateTime($employeeTransaction->transaction_date ?? $employeeTransaction->created_at),
            'party_label' => 'يصرف للعامل / الموظف',
            'party_name' => $employee?->name ?? 'عامل',
            'party_phone' => $employee?->phone,
            'amount' => $employeeTransaction->amount,
            'amount_words' => $amountWords,
            'method_label' => $this->sourceLabel($employeeTransaction->payment_source),
            'reference_number' => null,
            'description' => $employeeTransaction->notes ?: $typeLabel,
            'balance_before' => $employeeTransaction->balance_before,
            'balance_after' => $employeeTransaction->balance_after,
            'balance_after_label' => 'صافي رصيد العامل بعد هذا السند',
            'issuer_name' => $employeeTransaction->user?->name ?? $request->user()->name,
            'whatsapp_url' => WhatsAppLink::build($employee?->whatsapp ?: $employee?->phone, implode("\n", $waLines)),
            'back_url' => $employee ? route('employees.statement', $employee->id) : route('vouchers.index'),
        ];

        return view('admin.documents.voucher', compact('store', 'document'));
    }

    public function showPurchaseInvoice(Request $request, Purchase $purchase): View
    {
        abort_unless($request->user()->can('suppliers.manage'), 403);

        $store = $request->user()->store;
        $purchase->load(['supplier', 'user', 'branch', 'items.product', 'items.variant', 'items.unit']);
        $amountWords = ArabicMoneyWords::toWords($purchase->total_amount, $store->currency_code, $store->decimal_places);

        $currency = $store->currency_symbol ?: 'ر.ي';
        $totalFmt = DisplayFormat::formatMoney($purchase->total_amount, $store->decimal_places);
        $paidFmt = DisplayFormat::formatMoney($purchase->paid_amount, $store->decimal_places);
        $creditFmt = DisplayFormat::formatMoney($purchase->credit_amount, $store->decimal_places);

        $waLines = [
            "📦 *فاتورة توريد بضاعة رسمية — {$store->name}*",
            "رقم المرجع: *{$purchase->reference_number}*",
            'المورد: *' . ($purchase->supplier?->name ?? 'توريد نقدي مباشر') . '*',
            'التاريخ: ' . DisplayFormat::formatDateTime($purchase->purchased_at),
            "إجمالي الفاتورة: *{$totalFmt} {$currency}*",
            "المدفوع: {$paidFmt} {$currency} | المتبقي آجل: *{$creditFmt} {$currency}*",
        ];

        $whatsappUrl = WhatsAppLink::build($purchase->supplier?->whatsapp ?: $purchase->supplier?->phone, implode("\n", $waLines));

        return view('admin.documents.purchase-invoice', compact('store', 'purchase', 'amountWords', 'whatsappUrl'));
    }

    protected function formatVoucherNumber(string $prefix, int $id, mixed $date = null): string
    {
        $year = $date ? $date->format('Y') : now()->format('Y');

        return sprintf('%s-%s-%05d', $prefix, $year, $id);
    }

    protected function methodLabel(?string $method): string
    {
        return match ($method) {
            'cash' => 'نقداً',
            'kuraimi' => 'حوالة الكريمي',
            'jawali' => 'محفظة جوالي',
            'floosak' => 'محفظة فلوسك',
            'onecash' => 'محفظة ون كاش',
            'card' => 'بطاقة إلكترونية',
            'bank_transfer' => 'تحويل بنكي',
            default => $method ?: 'نقداً',
        };
    }

    protected function sourceLabel(?string $source): string
    {
        return match ($source) {
            'cash_drawer' => 'نقداً من صندوق الكاشير',
            'owner_pocket' => 'من حساب الإدارة / المالك',
            'bank' => 'حساب البنك',
            'kuraimi' => 'حوالة الكريمي',
            'jawali' => 'محفظة جوالي',
            'floosak' => 'محفظة فلوسك',
            default => 'قيد محاسبي معتمد',
        };
    }
}
