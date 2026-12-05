@extends('layouts.app')

@section('title', 'Add Supplier')
@section('breadcrumb', 'Suppliers / Create')

@section('content')
    <x-page-header
        title="Add Supplier"
        description="Register a new vendor and contact details in Stockify."
    >
        <x-slot:actions>
            <a
                href="{{ route('suppliers.index') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Back to Suppliers
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="max-w-3xl rounded-lg border border-line bg-surface p-6">
        <x-form-errors />

        <form method="POST" action="{{ route('suppliers.store') }}" class="space-y-6" novalidate>
            @csrf

            @include('suppliers._form')

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <a
                    href="{{ route('suppliers.index') }}"
                    class="rounded-md border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                >
                    Cancel
                </a>
                <button
                    type="submit"
                    class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-1"
                >
                    Save Supplier
                </button>
            </div>
        </form>
    </div>
@endsection
