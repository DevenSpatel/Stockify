@extends('layouts.app')

@section('title', 'Stock Out')
@section('breadcrumb', 'Movements / Stock Out')

@section('content')
    <x-page-header
        title="Stock Out"
        description="Record outbound dispatches and stock reductions while preventing negative inventory."
    >
        <x-slot:actions>
            <a
                href="{{ route('stock-transactions.index') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Transaction History
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="max-w-3xl rounded-lg border border-line bg-surface p-6">
        <x-form-errors />

        <form
            method="POST"
            action="{{ route('stock-out.store') }}"
            class="space-y-6"
            data-stock-movement-form
            data-disable-on-submit
            novalidate
        >
            @csrf

            @include('stock-movements._form', [
                'mode' => 'stock_out',
                'products' => $products,
                'selectedProductId' => $selectedProductId,
                'correctingTransaction' => $correctingTransaction,
                'submissionToken' => $submissionToken,
                'defaultTransactionDate' => $defaultTransactionDate,
                'defaultReferenceNumber' => $defaultReferenceNumber,
                'defaultNotes' => $defaultNotes,
            ])

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <a
                    href="{{ route('stock-transactions.index') }}"
                    class="rounded-md border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                >
                    Cancel
                </a>
                <button
                    type="submit"
                    data-submit-button
                    class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    Confirm Stock Out
                </button>
            </div>
        </form>
    </div>
@endsection
