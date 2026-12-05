@extends('layouts.app')

@section('title', 'Stock In')
@section('breadcrumb', 'Movements / Stock In')

@section('content')
    <x-page-header
        title="Stock In"
        description="Record inbound supplier deliveries and restocks to increase product inventory."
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
            action="{{ route('stock-in.store') }}"
            class="space-y-6"
            data-stock-movement-form
            data-disable-on-submit
            novalidate
        >
            @csrf

            @include('stock-movements._form', [
                'mode' => 'stock_in',
                'products' => $products,
                'suppliers' => $suppliers,
                'selectedProductId' => $selectedProductId,
                'selectedSupplierId' => $selectedSupplierId,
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
                    Confirm Stock In
                </button>
            </div>
        </form>
    </div>
@endsection
