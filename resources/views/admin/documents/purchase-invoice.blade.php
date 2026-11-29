@extends('layouts.app')
@section('title', 'فاتورة توريد بضاعة ' . $purchase->reference_number)
@section('header', 'فاتورة توريد بضاعة رسمية: ' . $purchase->reference_number)

@section('content')
@php
    $sym = $store->currency_symbol ?: 'ر.ي';
    $dp = $store->decimal_places;
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 print:hidden">
        <a href="{{ route('purchases.index') }}" class="rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            ← العودة لفواتير المشتريات
        </a>
        <div class="flex items-center gap-2 text-xs">
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
               class="rounded-xl bg-emerald-600 px-4 py-2.5 font-bold text-white hover:bg-emerald-700">
                📱 إرسال للمورد عبر واتساب
            </a>
            <button type="button" onclick="window.print()"
                    class="rounded-xl bg-slate-900 px-5 py-2.5 font-bold text-white hover:bg-slate-800">
                🖨️ طباعة / حفظ PDF
            </button>
        </div>
    </div>

    <div class="mx-auto max-w-4xl rounded-2xl border-2 border-slate-800 bg-white p-6 sm:p-10 text-xs sm:text-sm text-slate-900 print:max-w-none print:rounded-none print:border print:shadow-none">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-slate-900 pb-5">
            <div>
                <h2 class="text-xl font-extrabold">{{ $store->name }}</h2>
                <div class="text-xs text-slate-500 mt-1">مستند إدخال وتوريد بضاعة للمخزن</div>
            </div>
            <div class="text-left space-y-1">
                <div class="inline-block rounded-xl border-2 border-indigo-700 bg-indigo-50 px-4 py-1 font-extrabold text-indigo-900">
                    {{ $purchase->type === 'purchase' ? 'فاتورة توريد ومشتريات رسمية' : 'إشعار مرتجع مشتريات' }}
                </div>
                <div class="text-xs">المرجع: <strong class="font-mono">{{ $purchase->reference_number }}</strong></div>
                <div class="text-xs">التاريخ: <strong dir="ltr">{{ $purchase->purchased_at?->format('Y-m-d H:i') }}</strong></div>
            </div>
        </div>

        <div class="my-4 grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl border border-slate-300 bg-slate-50 p-3.5 text-xs">
            <div>المورد / الشركة: <strong class="text-sm">{{ $purchase->supplier?->name ?? 'شراء نقدي مباشر' }}</strong></div>
            <div class="sm:text-left">المسؤول عن الاستلام: <strong>{{ $purchase->user?->name ?? '—' }}</strong></div>
        </div>

        <table class="w-full border-collapse border border-slate-300 text-right text-xs">
            <thead class="bg-slate-900 text-white print:bg-slate-200 print:text-slate-900">
                <tr>
                    <th class="border border-slate-300 p-2.5 text-center w-10">#</th>
                    <th class="border border-slate-300 p-2.5">اسم الصنف المورّد</th>
                    <th class="border border-slate-300 p-2.5 text-center">الكمية المضافة للجرد</th>
                    <th class="border border-slate-300 p-2.5 text-left">تكلفة الوحدة</th>
                    <th class="border border-slate-300 p-2.5 text-left">الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @foreach($purchase->items as $idx => $it)
                <tr>
                    <td class="border border-slate-300 p-2 text-center">{{ $idx + 1 }}</td>
                    <td class="border border-slate-300 p-2 font-bold">{{ $it->product?->name ?? 'صنف' }}</td>
                    <td class="border border-slate-300 p-2 text-center font-bold tabular-nums">{{ format_qty($it->quantity) }}</td>
                    <td class="border border-slate-300 p-2 text-left tabular-nums">{{ format_money($it->unit_cost, $dp) }}</td>
                    <td class="border border-slate-300 p-2 text-left font-bold tabular-nums">{{ format_money($it->net_total, $dp) }} {{ $sym }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-12 gap-4">
            <div class="sm:col-span-7 rounded-xl border border-slate-300 bg-slate-50 p-3 text-xs">
                <div class="text-slate-500">المبلغ بالحروف:</div>
                <div class="font-extrabold text-sm mt-0.5">{{ $amountWords }}</div>
            </div>
            <div class="sm:col-span-5 rounded-xl border-2 border-slate-800 p-3.5 space-y-1.5 text-xs">
                <div class="flex justify-between font-extrabold text-sm">
                    <span>إجمالي التوريد:</span>
                    <span>{{ format_money($purchase->total_amount, $dp) }} {{ $sym }}</span>
                </div>
                <div class="flex justify-between text-emerald-700">
                    <span>المدفوع للمورد:</span>
                    <strong>{{ format_money($purchase->paid_amount, $dp) }} {{ $sym }}</strong>
                </div>
                <div class="flex justify-between text-rose-700 font-bold">
                    <span>المتبقي آجل للمورد:</span>
                    <span>{{ format_money($purchase->credit_amount, $dp) }} {{ $sym }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
