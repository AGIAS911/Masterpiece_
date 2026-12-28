@extends('doctor.layouts.app')

@section('title', 'Care Requests — Tawazun')

@section('doctor-content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Monthly Care Subscription Requests</h1>
            <p class="mt-0.5 text-xs font-medium text-slate-500">Preview each child's medical summary before approving, optionally apply a custom discount, or decline.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button data-status="all" class="req-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white">All</button>
            <button data-status="pending_review" class="req-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Pending Review</button>
            <button data-status="approved_unpaid" class="req-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Awaiting Payment</button>
            <button data-status="active" class="req-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Active</button>
            <button data-status="rejected" class="req-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Declined</button>
        </div>
    </div>

    <div id="careRequestsList" class="space-y-3">
        <div class="rounded-3xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-400">
            Loading care requests...
        </div>
    </div>
</div>
@endsection

@section('doctor-modals')
<div id="reviewRequestModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl">
        <div class="flex items-start justify-between border-b border-slate-100 pb-4">
            <div>
                <h2 id="previewModalTitle" class="text-lg font-extrabold text-slate-900">Care Request Review</h2>
                <p id="previewModalMeta" class="mt-0.5 text-xs font-medium text-slate-500"></p>
            </div>
            <button id="closeReviewModalBtn" type="button" class="text-sm font-bold text-slate-400 hover:text-slate-700">✕</button>
        </div>

        <div id="previewGuardianNote" class="mt-4 hidden rounded-2xl border border-indigo-100 bg-indigo-50/70 p-3.5 text-xs font-semibold text-indigo-900"></div>

        <div id="previewChildrenContainer" class="mt-4 space-y-4">
            <p class="py-6 text-center text-xs text-slate-400">Loading child clinical preview...</p>
        </div>

        <form id="reviewDecisionForm" class="mt-5 hidden space-y-4 border-t border-slate-100 pt-5">
            <input type="hidden" id="reviewSubId">

            <div class="grid gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-3">
                <div>
                    <p class="text-[11px] font-bold text-slate-500">Standard Subtotal</p>
                    <p id="reviewSubtotalText" class="mt-0.5 text-base font-extrabold text-slate-900">0 JOD</p>
                </div>
                <div>
                    <label for="reviewDiscountInput" class="block text-[11px] font-bold text-slate-600">Doctor Discount (JOD)</label>
                    <input id="reviewDiscountInput" type="number" step="0.5" min="0" value="0"
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-sm font-bold text-slate-900 outline-none focus:border-indigo-500">
                </div>
                <div>
                    <p class="text-[11px] font-bold text-indigo-600">Final Monthly Invoice</p>
                    <p id="reviewFinalText" class="mt-0.5 text-base font-extrabold text-indigo-700">0 JOD</p>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold text-slate-600">Note to Parent (Optional)</label>
                <textarea id="reviewDoctorNote" rows="2" placeholder="Add welcome note, discount note, or reason if declining..."
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500"></textarea>
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <button id="cancelReviewModalBtn" type="button"
                    class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600">
                    Close
                </button>
                <button id="rejectRequestBtn" type="button"
                    class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-extrabold text-rose-600 hover:bg-rose-100 disabled:opacity-60">
                    Decline Request
                </button>
                <button id="approveRequestBtn" type="submit"
                    class="rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-extrabold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-60">
                    Approve &amp; Request Stripe Payment
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/doctor/requests.js') }}"></script>
@endpush