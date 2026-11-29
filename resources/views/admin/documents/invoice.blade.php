@extends('layouts.app')
@section('title', ($order->type === 'return' ? 'إشعار مرتجع رسمي ' : 'فاتورة رسمية ') . $order->invoice_number)
@section('header', ($order->type === 'return' ? 'إشعار مرتجع رسمي: ' : 'فاتورة مبيعات رسمية: ') . $order->invoice_number)

@section('content')
@php
    $sym = $store->currency_symbol ?: 'ر.ي';
    $dp = $store->decimal_places;
    $isReturn = $order->type === 'return';
    $isCredit = \App\Support\MoneyMath::isPositive($order->credit_amount);
    $methodLabels = [
        'cash' => 'نقداً',
        'kuraimi' => 'الكريمي',
        'jawali' => 'جوالي',
        'floosak' => 'فلوسك',
        'onecash' => 'ون كاش',
        'card' => 'بطاقة',
        'bank_transfer' => 'تحويل بنكي',
    ];
    $totalDiscount = \App\Support\MoneyMath::add($order->item_discount_total ?? '0', $order->order_discount_amount ?? '0');
@endphp

<div x-data="{ paperMode: 'a4' }" class="space-y-4">
    {{-- Action Toolbar (Hidden when printing) --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs print:hidden">
        <div class="flex items-center gap-2 text-xs">
            <a href="{{ route('orders.show', $order->id) }}" class="rounded-xl border border-slate-300 px-3.5 py-2 font-semibold text-slate-700 hover:bg-slate-50">
                ← تفاصيل الفاتورة
            </a>
            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-100 p-1">
                <button type="button" @click="paperMode = 'a4'"
                        :class="paperMode === 'a4' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600'"
                        class="rounded-lg px-3 py-1.5 font-bold transition">
                    📄 فاتورة رسمية A4 / PDF
                </button>
                <button type="button" @click="paperMode = 'thermal'"
                        :class="paperMode === 'thermal' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600'"
                        class="rounded-lg px-3 py-1.5 font-bold transition">
                    🧾 إيصال حراري 80mm
                </button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2.5 font-bold text-white shadow-2xs transition hover:bg-emerald-700">
                <span>📱 إرسال للعميل عبر واتساب</span>
            </a>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-5 py-2.5 font-bold text-white shadow-2xs transition hover:bg-slate-800">
                <span>🖨️ طباعة / حفظ كملف PDF</span>
            </button>
        </div>
    </div>

    {{-- Official Printable Document --}}
    <div :class="paperMode === 'thermal' ? 'max-w-[330px] p-4 text-[11px]' : 'max-w-4xl p-6 sm:p-10 text-xs sm:text-sm'"
         class="mx-auto rounded-2xl border-2 border-slate-800 bg-white text-slate-900 shadow-sm print:max-w-none print:rounded-none print:border print:shadow-none">

        {{-- Store Official Letterhead --}}
        <div class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-slate-900 pb-5">
            <div class="flex items-center gap-3.5">
                @if($store->logo_path)
                    <img src="{{ asset('storage/' . $store->logo_path) }}" alt="{{ $store->name }}"
                         class="h-16 w-16 rounded-xl border border-slate-200 object-cover">
                @else
                    <x-brand-logo size="xl" />
                @endif
                <div class="space-y-0.5">
                    <h2 class="text-lg sm:text-2xl font-extrabold text-slate-900">{{ $store->name }}</h2>
                    @if($store->address)
                        <div class="text-xs text-slate-600">📍 {{ $store->address }}</div>
                    @endif
                    @if($store->phone)
                        <div class="text-xs text-slate-600" dir="ltr">📞 {{ $store->phone }}</div>
                    @endif
                    @if($store->tax_number)
                        <div class="text-xs font-semibold text-slate-700">الرقم الضريبي: {{ $store->tax_number }}</div>
                    @endif
                </div>
            </div>

            <div class="text-left space-y-1.5">
                <div class="inline-block rounded-xl px-4 py-1.5 font-extrabold text-sm border-2 {{ $isReturn ? 'border-rose-700 bg-rose-50 text-rose-800' : 'border-emerald-700 bg-emerald-50 text-emerald-900' }}">
                    {{ $isReturn ? 'إشعار مرتجع مبيعات رسمي' : ($isCredit ? 'فاتورة مبيعات رسمية (آجل)' : 'فاتورة مبيعات رسمية (نقدية)') }}
                </div>
                <div class="text-xs text-slate-600">رقم الفاتورة: <strong class="font-mono text-sm text-slate-900">{{ $order->invoice_number }}</strong></div>
                <div class="text-xs text-slate-600">تاريخ الإصدار: <strong dir="ltr">{{ $order->sold_at?->format('Y-m-d H:i') }}</strong></div>
            </div>
        </div>

        {{-- Customer & Branch Metadata Box --}}
        <div class="my-4 grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl border border-slate-300 bg-slate-50/70 p-3.5 text-xs">
            <div class="space-y-1">
                <div><span class="text-slate-500">المطلوب من السيد / السادة:</span> <strong class="text-slate-900 text-sm">{{ $order->customer?->name ?? 'عميل نقدي مباشر' }}</strong></div>
                @if($order->customer?->phone)
                    <div><span class="text-slate-500">رقم الهاتف:</span> <strong dir="ltr">{{ $order->customer->phone }}</strong></div>
                @endif
                @if($order->customer?->address)
                    <div><span class="text-slate-500">العنوان:</span> <strong>{{ $order->customer->address }}</strong></div>
                @endif
            </div>
            <div class="space-y-1 sm:text-left">
                <div><span class="text-slate-500">الفرع / النقطة:</span> <strong>{{ $order->branch?->name ?? 'الفرع الرئيسي' }}</strong></div>
                <div><span class="text-slate-500">البائع / المحاسب:</span> <strong>{{ $order->user?->name ?? '—' }}</strong></div>
                <div><span class="text-slate-500">حالة الفاتورة:</span>
                    <strong>{{ $order->status === 'completed' ? 'معتمدة ونهائية' : ($order->status === 'partially_refunded' ? 'مرتجع جزئي' : 'مرتجع كلي') }}</strong>
                </div>
            </div>
        </div>

        {{-- Items Table --}}
        <div class="overflow-x-auto">
            <table class="w-full border-collapse border border-slate-300 text-right text-xs">
                <thead class="bg-slate-900 text-white print:bg-slate-200 print:text-slate-900">
                    <tr>
                        <th class="border border-slate-300 p-2.5 text-center w-10">#</th>
                        <th class="border border-slate-300 p-2.5">البيان / اسم الصنف</th>
                        <th class="border border-slate-300 p-2.5 text-center">الوحدة</th>
                        <th class="border border-slate-300 p-2.5 text-center">الكمية</th>
                        <th class="border border-slate-300 p-2.5 text-left">سعر الوحدة</th>
                        @if(\App\Support\MoneyMath::isPositive($totalDiscount))
                        <th class="border border-slate-300 p-2.5 text-left">الخصم</th>
                        @endif
                        <th class="border border-slate-300 p-2.5 text-left">الإجمالي الصافي</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $idx => $it)
                    <tr class="even:bg-slate-50/50">
                        <td class="border border-slate-300 p-2 text-center font-semibold">{{ $idx + 1 }}</td>
                        <td class="border border-slate-300 p-2 font-bold">{{ $it->product_name }}</td>
                        <td class="border border-slate-300 p-2 text-center">{{ $it->unit_name_snapshot ?: 'حبة' }}</td>
                        <td class="border border-slate-300 p-2 text-center font-bold tabular-nums">{{ format_qty($it->quantity) }}</td>
                        <td class="border border-slate-300 p-2 text-left tabular-nums">{{ format_money($it->unit_price, $dp) }}</td>
                        @if(\App\Support\MoneyMath::isPositive($totalDiscount))
                        <td class="border border-slate-300 p-2 text-left text-rose-700 tabular-nums">{{ format_money($it->discount_amount, $dp) }}</td>
                        @endif
                        <td class="border border-slate-300 p-2 text-left font-bold tabular-nums">{{ format_money($it->net_total, $dp) }} {{ $sym }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Totals & Amount in Words --}}
        <div class="mt-4 grid grid-cols-1 sm:grid-cols-12 gap-4 items-start">
            <div class="sm:col-span-7 space-y-2.5">
                <div class="rounded-xl border border-slate-300 bg-emerald-50/60 p-3 text-xs">
                    <div class="text-slate-500 font-semibold mb-0.5">المبلغ الصافي بالحروف (التفقيط):</div>
                    <div class="font-extrabold text-emerald-950 text-sm">{{ $amountWords }}</div>
                </div>

                @if($order->payments->isNotEmpty())
                <div class="rounded-xl border border-slate-200 p-3 text-xs space-y-1">
                    <div class="font-bold text-slate-700">تفاصيل الدفعات المستلمة:</div>
                    @foreach($order->payments as $pay)
                        <div class="flex justify-between text-slate-600">
                            <span>{{ $methodLabels[$pay->method] ?? $pay->method }} @if($pay->reference_number) (مرجع: {{ $pay->reference_number }}) @endif</span>
                            <strong class="tabular-nums">{{ format_money($pay->amount, $dp) }} {{ $sym }}</strong>
                        </div>
                    @endforeach
                </div>
                @endif

                @if($order->notes)
                    <div class="text-xs text-slate-600"><strong>ملاحظات:</strong> {{ $order->notes }}</div>
                @endif
            </div>

            <div class="sm:col-span-5 rounded-xl border-2 border-slate-800 p-3.5 space-y-2 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-600">إجمالي الأصناف:</span>
                    <strong class="tabular-nums">{{ format_money($order->subtotal, $dp) }} {{ $sym }}</strong>
                </div>
                @if(\App\Support\MoneyMath::isPositive($totalDiscount))
                <div class="flex justify-between text-rose-700">
                    <span>إجمالي الخصم:</span>
                    <strong class="tabular-nums">-{{ format_money($totalDiscount, $dp) }} {{ $sym }}</strong>
                </div>
                @endif
                @if(\App\Support\MoneyMath::isPositive($order->tax_total ?? '0'))
                <div class="flex justify-between">
                    <span class="text-slate-600">الضريبة:</span>
                    <strong class="tabular-nums">{{ format_money($order->tax_total, $dp) }} {{ $sym }}</strong>
                </div>
                @endif
                <div class="flex justify-between border-t-2 border-slate-800 pt-2 text-sm font-extrabold">
                    <span>الصافي النهائي:</span>
                    <span class="text-emerald-800 tabular-nums">{{ format_money($order->total_amount, $dp) }} {{ $sym }}</span>
                </div>
                <div class="flex justify-between text-emerald-700">
                    <span>المدفوع:</span>
                    <strong class="tabular-nums">{{ format_money($order->paid_amount, $dp) }} {{ $sym }}</strong>
                </div>
                @if($isCredit)
                <div class="flex justify-between rounded-lg bg-rose-50 px-2 py-1 font-bold text-rose-800">
                    <span>المتبقي آجل على الفاتورة:</span>
                    <span class="tabular-nums">{{ format_money($order->credit_amount, $dp) }} {{ $sym }}</span>
                </div>
                @endif
                @if($order->customer)
                <div class="flex justify-between border-t border-dashed border-slate-300 pt-1.5 text-[11px] text-slate-600">
                    <span>إجمالي رصيد ذمة العميل الحالي:</span>
                    <strong class="tabular-nums">{{ format_money($order->customer->current_balance, $dp) }} {{ $sym }}</strong>
                </div>
                @endif
            </div>
        </div>

        {{-- Official Signatures & Stamp Footer --}}
        <div class="mt-8 grid grid-cols-3 gap-4 border-t border-dashed border-slate-300 pt-5 text-center text-xs">
            <div>
                <div class="font-bold text-slate-700">توقيع المستلم / العميل</div>
                <div class="mt-8 border-b border-dotted border-slate-400 mx-4"></div>
            </div>
            <div>
                <div class="font-bold text-slate-700">البائع / المحاسب</div>
                <div class="mt-2 text-slate-500">{{ $order->user?->name }}</div>
                <div class="mt-4 border-b border-dotted border-slate-400 mx-4"></div>
            </div>
            <div>
                <div class="font-bold text-slate-700">الختم الرسمي للمحل</div>
                <div class="mt-2 mx-auto h-14 w-28 rounded-xl border border-dashed border-slate-300 flex items-center justify-center text-[10px] text-slate-400">
                    ختم معتمد
                </div>
            </div>
        </div>

        <div class="mt-4 text-center text-[11px] text-slate-500">
            {{ $store->receipt_settings['footer_note'] ?? 'فاتورة إلكترونية رسمية صادرة وموثقة في السجل المحاسبي للمنشأة.' }}
        </div>
    </div>
</div>
@endsection
