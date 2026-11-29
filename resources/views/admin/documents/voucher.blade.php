@extends('layouts.app')
@section('title', $document['title'] . ' — ' . $document['voucher_number'])
@section('header', $document['title'] . ' (' . $document['voucher_number'] . ')')

@section('content')
@php
    $sym = $store->currency_symbol ?: 'ر.ي';
    $dp = $store->decimal_places;
    $isReceipt = $document['kind'] === 'receipt';
@endphp

<div x-data="{ paperMode: 'voucher' }" class="space-y-4">
    {{-- Top Actions (Hidden when printing) --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs print:hidden">
        <div class="flex items-center gap-2 text-xs">
            <a href="{{ $document['back_url'] }}" class="rounded-xl border border-slate-300 px-3.5 py-2 font-semibold text-slate-700 hover:bg-slate-50">
                ← رجوع
            </a>
            <a href="{{ route('vouchers.index') }}" class="rounded-xl border border-slate-200 px-3.5 py-2 font-semibold text-slate-600 hover:bg-slate-50">
                سجل السندات
            </a>
            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-100 p-1">
                <button type="button" @click="paperMode = 'voucher'"
                        :class="paperMode === 'voucher' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600'"
                        class="rounded-lg px-3 py-1.5 font-bold">
                    📄 سند رسمي (A5 / PDF)
                </button>
                <button type="button" @click="paperMode = 'thermal'"
                        :class="paperMode === 'thermal' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600'"
                        class="rounded-lg px-3 py-1.5 font-bold">
                    🧾 إيصال حراري 80mm
                </button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ $document['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2.5 font-bold text-white hover:bg-emerald-700">
                <span>📱 إرسال السند عبر واتساب</span>
            </a>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-5 py-2.5 font-bold text-white hover:bg-slate-800">
                <span>🖨️ طباعة السند / حفظ PDF</span>
            </button>
        </div>
    </div>

    {{-- Official Accounting Voucher Frame --}}
    <div :class="paperMode === 'thermal' ? 'max-w-[330px] p-4 text-[11px]' : 'max-w-3xl p-6 sm:p-8 text-xs sm:text-sm'"
         class="mx-auto rounded-2xl border-2 {{ $isReceipt ? 'border-emerald-800' : 'border-amber-800' }} bg-white text-slate-900 shadow-sm print:max-w-none print:rounded-none print:shadow-none">

        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4 border-b-2 {{ $isReceipt ? 'border-emerald-800' : 'border-amber-800' }} pb-4">
            <div class="flex items-center gap-3">
                @if($store->logo_path)
                    <img src="{{ asset('storage/' . $store->logo_path) }}" alt="{{ $store->name }}"
                         class="h-14 w-14 rounded-xl border border-slate-200 object-cover">
                @else
                    <x-brand-logo size="lg" />
                @endif
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">{{ $store->name }}</h2>
                    @if($store->phone)
                        <div class="text-xs text-slate-500" dir="ltr">{{ $store->phone }}</div>
                    @endif
                    @if($store->address)
                        <div class="text-xs text-slate-500">{{ $store->address }}</div>
                    @endif
                </div>
            </div>

            <div class="text-center">
                <div class="rounded-xl px-5 py-2 font-extrabold text-base border-2 {{ $isReceipt ? 'border-emerald-700 bg-emerald-50 text-emerald-900' : 'border-amber-700 bg-amber-50 text-amber-900' }}">
                    {{ $document['title'] }}
                </div>
                <div class="text-[10px] tracking-widest text-slate-400 font-bold mt-0.5">{{ $document['subtitle'] }}</div>
            </div>

            <div class="text-left space-y-1 text-xs">
                <div>رقم السند: <strong class="font-mono text-sm">{{ $document['voucher_number'] }}</strong></div>
                <div>التاريخ: <strong dir="ltr">{{ $document['date'] }}</strong></div>
            </div>
        </div>

        {{-- Amount Box --}}
        <div class="my-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border-2 border-dashed {{ $isReceipt ? 'border-emerald-300 bg-emerald-50/50' : 'border-amber-300 bg-amber-50/50' }} p-4">
            <div>
                <div class="text-xs text-slate-500 font-semibold">المبلغ كتابةً:</div>
                <div class="font-extrabold text-slate-900 text-sm sm:text-base mt-0.5">{{ $document['amount_words'] }}</div>
            </div>
            <div class="rounded-xl border-2 border-slate-900 bg-white px-4 py-2 text-center">
                <div class="text-[10px] text-slate-500 font-semibold">المبلغ رقماً</div>
                <div class="font-extrabold text-lg sm:text-xl tabular-nums"># {{ format_money($document['amount'], $dp) }} {{ $sym }} #</div>
            </div>
        </div>

        {{-- Formal Voucher Lines --}}
        <div class="space-y-3 rounded-xl border border-slate-200 p-4 text-xs sm:text-sm">
            <div class="flex flex-wrap justify-between gap-2 border-b border-dotted border-slate-300 pb-2.5">
                <span class="text-slate-500 font-semibold">{{ $document['party_label'] }}:</span>
                <strong class="text-slate-900">{{ $document['party_name'] }} @if($document['party_phone']) ({{ $document['party_phone'] }}) @endif</strong>
            </div>

            <div class="flex flex-wrap justify-between gap-2 border-b border-dotted border-slate-300 pb-2.5">
                <span class="text-slate-500 font-semibold">طريقة الدفع / الصرف:</span>
                <strong>{{ $document['method_label'] }} @if($document['reference_number']) — رقم المرجع: {{ $document['reference_number'] }} @endif</strong>
            </div>

            <div class="flex flex-wrap justify-between gap-2 border-b border-dotted border-slate-300 pb-2.5">
                <span class="text-slate-500 font-semibold">وذلك مقابل (البيان):</span>
                <strong class="text-slate-800">{{ $document['description'] }}</strong>
            </div>

            @if($document['balance_after'] !== null)
            <div class="flex flex-wrap justify-between gap-2 pt-1 text-xs">
                <span class="text-slate-600 font-semibold">{{ $document['balance_after_label'] }}:</span>
                <strong class="rounded-lg bg-slate-100 px-2.5 py-1 font-extrabold text-slate-900 tabular-nums">
                    {{ format_money($document['balance_after'], $dp) }} {{ $sym }}
                </strong>
            </div>
            @endif
        </div>

        {{-- Signatures --}}
        <div class="mt-8 grid grid-cols-3 gap-4 pt-4 text-center text-xs">
            <div>
                <div class="font-bold text-slate-700">{{ $isReceipt ? 'توقيع الدافع / المسلّم' : 'توقيع المستلم' }}</div>
                <div class="mt-8 border-b border-dotted border-slate-400 mx-3"></div>
            </div>
            <div>
                <div class="font-bold text-slate-700">المحاسب / أمين الصندوق</div>
                <div class="mt-1 text-slate-500">{{ $document['issuer_name'] }}</div>
                <div class="mt-5 border-b border-dotted border-slate-400 mx-3"></div>
            </div>
            <div>
                <div class="font-bold text-slate-700">الختم والاعتماد</div>
                <div class="mt-2 mx-auto h-12 w-24 rounded-xl border border-dashed border-slate-300 flex items-center justify-center text-[10px] text-slate-400">
                    ختم المنشأة
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
