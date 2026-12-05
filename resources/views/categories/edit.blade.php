@extends('layouts.app')

@section('title', 'Edit Category')
@section('breadcrumb', 'Categories / Edit')

@section('content')
    <x-page-header
        title="Edit Category"
        :description="'Update details for ' . $category->name . '.'"
    >
        <x-slot:actions>
            <a
                href="{{ route('categories.show', $category) }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                View Details
            </a>
            <a
                href="{{ route('categories.index') }}"
                class="inline-flex items-center rounded-md border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
            >
                Back to Categories
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="max-w-2xl rounded-lg border border-line bg-surface p-6">
        <x-form-errors />

        <form method="POST" action="{{ route('categories.update', $category) }}" class="space-y-6" novalidate>
            @csrf
            @method('PUT')

            @include('categories._form', ['category' => $category])

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <a
                    href="{{ route('categories.index') }}"
                    class="rounded-md border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                >
                    Cancel
                </a>
                <button
                    type="submit"
                    class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-white transition-colors duration-150 hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-1"
                >
                    Save Changes
                </button>
            </div>
        </form>
    </div>
@endsection
