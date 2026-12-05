@props([
    'supplier' => null,
])

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <label for="name" class="block text-sm font-medium text-ink">
            Supplier Name <span class="text-danger" aria-hidden="true">*</span>
        </label>
        <input
            id="name"
            name="name"
            type="text"
            value="{{ old('name', $supplier?->name) }}"
            required
            maxlength="150"
            autofocus
            placeholder="e.g. Northwind Distribution"
            class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('name') ? 'border-danger' : 'border-line-strong' }}"
        >
        @error('name')
            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="company_name" class="block text-sm font-medium text-ink">
            Company Name <span class="text-xs font-normal text-ink-subtle">(optional)</span>
        </label>
        <input
            id="company_name"
            name="company_name"
            type="text"
            value="{{ old('company_name', $supplier?->company_name) }}"
            maxlength="150"
            placeholder="e.g. Northwind Supply Co. Ltd."
            class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('company_name') ? 'border-danger' : 'border-line-strong' }}"
        >
        @error('company_name')
            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="block text-sm font-medium text-ink">
            Email Address <span class="text-xs font-normal text-ink-subtle">(optional)</span>
        </label>
        <input
            id="email"
            name="email"
            type="email"
            value="{{ old('email', $supplier?->email) }}"
            maxlength="150"
            placeholder="orders@supplier.com"
            class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('email') ? 'border-danger' : 'border-line-strong' }}"
        >
        @error('email')
            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="phone" class="block text-sm font-medium text-ink">
            Phone Number <span class="text-xs font-normal text-ink-subtle">(optional)</span>
        </label>
        <input
            id="phone"
            name="phone"
            type="tel"
            value="{{ old('phone', $supplier?->phone) }}"
            maxlength="40"
            placeholder="+1-555-234-5678"
            class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('phone') ? 'border-danger' : 'border-line-strong' }}"
        >
        @error('phone')
            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="contact_person" class="block text-sm font-medium text-ink">
            Contact Person <span class="text-xs font-normal text-ink-subtle">(optional)</span>
        </label>
        <input
            id="contact_person"
            name="contact_person"
            type="text"
            value="{{ old('contact_person', $supplier?->contact_person) }}"
            maxlength="120"
            placeholder="Primary account manager or dispatch contact"
            class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('contact_person') ? 'border-danger' : 'border-line-strong' }}"
        >
        @error('contact_person')
            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="address" class="block text-sm font-medium text-ink">
            Address <span class="text-xs font-normal text-ink-subtle">(optional)</span>
        </label>
        <textarea
            id="address"
            name="address"
            rows="3"
            maxlength="1000"
            placeholder="Street address, warehouse dock, city, postal code"
            class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('address') ? 'border-danger' : 'border-line-strong' }}"
        >{{ old('address', $supplier?->address) }}</textarea>
        @error('address')
            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="notes" class="block text-sm font-medium text-ink">
            Sourcing Notes <span class="text-xs font-normal text-ink-subtle">(optional)</span>
        </label>
        <textarea
            id="notes"
            name="notes"
            rows="3"
            maxlength="2000"
            placeholder="Lead times, minimum order quantities, or receiving instructions."
            class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('notes') ? 'border-danger' : 'border-line-strong' }}"
        >{{ old('notes', $supplier?->notes) }}</textarea>
        @error('notes')
            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>
</div>
