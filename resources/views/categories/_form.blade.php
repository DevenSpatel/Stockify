@props([
    'category' => null,
])

<div class="space-y-5">
    <div>
        <label for="name" class="block text-sm font-medium text-ink">
            Category Name <span class="text-danger" aria-hidden="true">*</span>
        </label>
        <input
            id="name"
            name="name"
            type="text"
            value="{{ old('name', $category?->name) }}"
            required
            maxlength="120"
            autofocus
            placeholder="e.g. Hardware & Fasteners"
            class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('name') ? 'border-danger' : 'border-line-strong' }}"
        >
        @error('name')
            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description" class="block text-sm font-medium text-ink">
            Description <span class="text-xs font-normal text-ink-subtle">(optional)</span>
        </label>
        <textarea
            id="description"
            name="description"
            rows="4"
            maxlength="2000"
            placeholder="Brief operational notes describing what items belong in this category."
            class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 {{ $errors->has('description') ? 'border-danger' : 'border-line-strong' }}"
        >{{ old('description', $category?->description) }}</textarea>
        @error('description')
            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>

    @if ($category)
        <div class="rounded-md border border-line bg-surface-subtle px-3.5 py-2.5 text-xs text-ink-muted">
            Current URL slug: <span class="font-mono text-ink">{{ $category->slug }}</span>. Updating the category name will refresh its slug automatically.
        </div>
    @endif
</div>
