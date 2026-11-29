@extends('layouts.app')
@section('title', 'سندات القبض والصرف الرسمية')
@section('header', 'سندات القبض والصرف الرسمية (بديل الدفاتر الورقية)')

@section('content')
@php
    $sym = $store->currency_symbol ?: 'ر.ي';
    $dp = $store->decimal_places;
@endphp

<div x-data="{ modal: null }" class="space-y-5 text-xs">

    {{-- Top Filter Tabs & Quick Issue Buttons --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
        <div class="inline-flex rounded-xl border border-slate-200 bg-slate-100 p-1">
            <a href="{{ route('vouchers.index', ['type' => 'all']) }}"
               class="rounded-lg px-3.5 py-1.5 font-bold {{ $filter === 'all' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600' }}">
                الكل
            </a>
            <a href="{{ route('vouchers.index', ['type' => 'receipt']) }}"
               class="rounded-lg px-3.5 py-1.5 font-bold {{ $filter === 'receipt' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600' }}">
                سندات القبض (العملاء)
            </a>
            <a href="{{ route('vouchers.index', ['type' => 'payment']) }}"
               class="rounded-lg px-3.5 py-1.5 font-bold {{ $filter === 'payment' ? 'bg-white text-amber-800 shadow-2xs' : 'text-slate-600' }}">
                سندات الصرف (موردين وعمال)
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="modal = 'receipt'"
                    class="rounded-xl bg-emerald-600 px-4 py-2 font-bold text-white hover:bg-emerald-700">
                + إصدار سند قبض عميل
            </button>
            @can('suppliers.manage')
            <button type="button" @click="modal = 'supplier'"
                    class="rounded-xl bg-amber-600 px-4 py-2 font-bold text-white hover:bg-amber-700">
                + سند صرف لمورد
            </button>
            @endcan
            @can('employees.manage')
            <button type="button" @click="modal = 'employee'"
                    class="rounded-xl bg-slate-900 px-4 py-2 font-bold text-white hover:bg-slate-800">
                + سند صرف لعامل
            </button>
            @endcan
        </div>
    </div>

    {{-- Vouchers Ledger Table --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
        {{-- Mobile Cards View (Phones < md only) --}}
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($vouchers as $v)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-mono text-xs font-extrabold text-slate-900">{{ $v['voucher_number'] }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $v['voucher_kind'] === 'receipt' ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">
                                    {{ $v['label'] }}
                                </span>
                            </div>
                            <div class="text-sm font-bold text-slate-900 mt-1">{{ $v['party_name'] }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">{{ $v['method_label'] }} • {{ $v['date'] }}</div>
                        </div>
                        <div class="font-extrabold text-sm tabular-nums shrink-0 {{ $v['voucher_kind'] === 'receipt' ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ format_money($v['amount'], $dp) }} {{ $sym }}
                        </div>
                    </div>

                    @if($v['notes'])
                        <div class="text-xs text-slate-600 bg-slate-50 rounded-xl px-3 py-2">{{ $v['notes'] }}</div>
                    @endif

                    <a href="{{ $v['url'] }}"
                       class="flex items-center justify-center gap-1.5 w-full rounded-xl bg-slate-900 active:bg-slate-800 py-2.5 px-3 text-xs font-bold text-white">
                        <span>📄 فتح وطباعة السند الرسمي</span>
                    </a>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-400">
                    لا توجد سندات مسجلة حالياً. يمكنك إصدار سند قبض أو سند صرف رسمي من الأزرار أعلاه.
                </div>
            @endforelse
        </div>

        {{-- Desktop Table View (>= md, 100% Untouched) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead class="border-b bg-slate-50 text-slate-600">
                    <tr>
                        <th class="p-3.5">رقم السند</th>
                        <th class="p-3.5">نوع السند</th>
                        <th class="p-3.5">العميل / المستفيد</th>
                        <th class="p-3.5">طريقة الدفع</th>
                        <th class="p-3.5">المبلغ</th>
                        <th class="p-3.5">البيان</th>
                        <th class="p-3.5">التاريخ</th>
                        <th class="p-3.5">عرض / طباعة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($vouchers as $v)
                    <tr class="hover:bg-slate-50/70">
                        <td class="p-3.5 font-mono font-bold text-slate-900">{{ $v['voucher_number'] }}</td>
                        <td class="p-3.5">
                            <span class="rounded-full px-2.5 py-1 font-bold {{ $v['voucher_kind'] === 'receipt' ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">
                                {{ $v['label'] }}
                            </span>
                        </td>
                        <td class="p-3.5 font-semibold text-slate-900">{{ $v['party_name'] }}</td>
                        <td class="p-3.5 text-slate-600">{{ $v['method_label'] }}</td>
                        <td class="p-3.5 font-extrabold tabular-nums {{ $v['voucher_kind'] === 'receipt' ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ format_money($v['amount'], $dp) }} {{ $sym }}
                        </td>
                        <td class="p-3.5 text-slate-500 max-w-xs truncate">{{ $v['notes'] }}</td>
                        <td class="p-3.5 text-slate-500" dir="ltr">{{ $v['date'] }}</td>
                        <td class="p-3.5">
                            <a href="{{ $v['url'] }}" class="inline-flex items-center gap-1 rounded-lg bg-slate-900 px-3 py-1.5 font-bold text-white hover:bg-slate-800">
                                <span>📄 فتح السند الرسمي</span>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="p-8 text-center text-slate-400">
                            لا توجد سندات مسجلة حالياً. يمكنك إصدار سند قبض أو سند صرف رسمي من الأزرار أعلاه.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal 1: Issue Customer Receipt Voucher --}}
    <div x-show="modal === 'receipt'" style="display:none;" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/50 p-0 sm:p-4">
        <form method="POST" action="{{ route('vouchers.receipt.store') }}" @click.outside="modal = null"
              class="w-full max-w-md space-y-3 rounded-t-3xl sm:rounded-2xl bg-white p-6 shadow-xl max-h-[90dvh] overflow-y-auto pwa-safe-bottom">
            @csrf
            <h3 class="text-sm font-bold text-emerald-800">إصدار سند قبض رسمي (تسديد عميل)</h3>
            <select name="customer_id" required class="w-full rounded-xl border px-3 py-2">
                <option value="">— اختر العميل —</option>
                @foreach($customers as $c)
                    <option value="{{ $c->id }}">{{ $c->name }} (الرصيد المستحق: {{ format_money($c->current_balance, $dp) }} {{ $sym }})</option>
                @endforeach
            </select>
            <input type="number" step="any" name="amount" required placeholder="المبلغ المستلم *" class="w-full rounded-xl border px-3 py-2">
            <select name="method" class="w-full rounded-xl border px-3 py-2">
                <option value="cash">نقداً</option>
                <option value="kuraimi">حوالة الكريمي</option>
                <option value="jawali">محفظة جوالي</option>
                <option value="floosak">محفظة فلوسك</option>
                <option value="onecash">محفظة ون كاش</option>
            </select>
            <select name="shift_id" class="w-full rounded-xl border px-3 py-2">
                <option value="">— بدون ربط بدرج كاشير مفتوح —</option>
                @foreach($openShifts as $sh)
                    <option value="{{ $sh->id }}">{{ $sh->terminal?->name }} (#{{ $sh->id }})</option>
                @endforeach
            </select>
            <input type="text" name="reference_number" placeholder="رقم الحوالة / الإشعار (اختياري)" class="w-full rounded-xl border px-3 py-2">
            <input type="text" name="notes" placeholder="البيان / ملاحظة السند" class="w-full rounded-xl border px-3 py-2">
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modal = null" class="rounded-lg border px-3.5 py-1.5">إلغاء</button>
                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-1.5 font-bold text-white">حفظ وعرض السند الرسمي</button>
            </div>
        </form>
    </div>

    {{-- Modal 2: Issue Supplier Payment Voucher --}}
    @can('suppliers.manage')
    <div x-show="modal === 'supplier'" style="display:none;" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/50 p-0 sm:p-4">
        <form method="POST" action="{{ route('vouchers.supplier.store') }}" @click.outside="modal = null"
              class="w-full max-w-md space-y-3 rounded-t-3xl sm:rounded-2xl bg-white p-6 shadow-xl max-h-[90dvh] overflow-y-auto pwa-safe-bottom">
            @csrf
            <h3 class="text-sm font-bold text-amber-800">إصدار سند صرف رسمي لمورد</h3>
            <select name="supplier_id" required class="w-full rounded-xl border px-3 py-2">
                <option value="">— اختر المورد —</option>
                @foreach($suppliers as $s)
                    <option value="{{ $s->id }}">{{ $s->name }} (له: {{ format_money($s->current_balance, $dp) }} {{ $sym }})</option>
                @endforeach
            </select>
            <input type="number" step="any" name="amount" required placeholder="المبلغ المصروف *" class="w-full rounded-xl border px-3 py-2">
            <select name="method" class="w-full rounded-xl border px-3 py-2">
                <option value="cash">نقداً</option>
                <option value="kuraimi">حوالة الكريمي</option>
                <option value="jawali">محفظة جوالي</option>
                <option value="floosak">محفظة فلوسك</option>
                <option value="onecash">محفظة ون كاش</option>
                <option value="bank_transfer">تحويل بنكي</option>
            </select>
            <select name="payment_source" class="w-full rounded-xl border px-3 py-2">
                <option value="owner_pocket">من حساب الإدارة / المالك</option>
                <option value="cash_drawer">من درج الكاشير المفتوح</option>
                <option value="bank">من البنك</option>
            </select>
            <select name="shift_id" class="w-full rounded-xl border px-3 py-2">
                <option value="">— الوردية (فقط عند الصرف من الدرج) —</option>
                @foreach($openShifts as $sh)
                    <option value="{{ $sh->id }}">{{ $sh->terminal?->name }} (#{{ $sh->id }})</option>
                @endforeach
            </select>
            <input type="text" name="reference_number" placeholder="رقم الحوالة / الإشعار (اختياري)" class="w-full rounded-xl border px-3 py-2">
            <input type="text" name="notes" placeholder="البيان / مقابل" class="w-full rounded-xl border px-3 py-2">
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modal = null" class="rounded-lg border px-3.5 py-1.5">إلغاء</button>
                <button type="submit" class="rounded-lg bg-amber-600 px-4 py-1.5 font-bold text-white">حفظ وعرض السند الرسمي</button>
            </div>
        </form>
    </div>
    @endcan

    {{-- Modal 3: Issue Employee Advance / Payout Voucher --}}
    @can('employees.manage')
    <div x-show="modal === 'employee'" style="display:none;" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/50 p-0 sm:p-4">
        <form method="POST" action="{{ route('vouchers.employee.store') }}" @click.outside="modal = null"
              class="w-full max-w-md space-y-3 rounded-t-3xl sm:rounded-2xl bg-white p-6 shadow-xl max-h-[90dvh] overflow-y-auto pwa-safe-bottom">
            @csrf
            <h3 class="text-sm font-bold text-slate-900">إصدار سند صرف لعامل / موظف</h3>
            <select name="employee_id" required class="w-full rounded-xl border px-3 py-2">
                <option value="">— اختر العامل —</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}">{{ $emp->name }} (رصيده: {{ format_money($emp->current_balance, $dp) }} {{ $sym }})</option>
                @endforeach
            </select>
            <select name="type" class="w-full rounded-xl border px-3 py-2">
                <option value="advance">سند صرف سلفة</option>
                <option value="salary_payout">سند صرف راتب</option>
            </select>
            <input type="number" step="any" name="amount" required placeholder="المبلغ المصروف *" class="w-full rounded-xl border px-3 py-2">
            <select name="payment_source" class="w-full rounded-xl border px-3 py-2">
                <option value="owner_pocket">من حساب الإدارة / المالك</option>
                <option value="cash_drawer">من درج الكاشير المفتوح</option>
                <option value="kuraimi">حوالة الكريمي</option>
                <option value="jawali">محفظة جوالي</option>
            </select>
            <select name="shift_id" class="w-full rounded-xl border px-3 py-2">
                <option value="">— الوردية (فقط عند الصرف من الدرج) —</option>
                @foreach($openShifts as $sh)
                    <option value="{{ $sh->id }}">{{ $sh->terminal?->name }} (#{{ $sh->id }})</option>
                @endforeach
            </select>
            <input type="text" name="notes" placeholder="البيان / سبب الصرف" class="w-full rounded-xl border px-3 py-2">
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modal = null" class="rounded-lg border px-3.5 py-1.5">إلغاء</button>
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-1.5 font-bold text-white">حفظ وعرض السند الرسمي</button>
            </div>
        </form>
    </div>
    @endcan

</div>
@endsection
