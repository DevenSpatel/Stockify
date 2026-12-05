<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Overview') — {{ config('app.name', 'Stockify') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas text-ink antialiased">
        <div class="min-h-screen lg:flex">
            {{-- Mobile drawer backdrop --}}
            <div
                id="stockify-sidebar-backdrop"
                class="fixed inset-0 z-30 hidden bg-ink/40 lg:hidden"
                aria-hidden="true"
            ></div>

            {{-- Sidebar Navigation --}}
            <aside
                id="stockify-sidebar"
                aria-label="Primary navigation"
                class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-sidebar-border bg-sidebar text-sidebar-ink transition-transform duration-150 ease-out lg:static lg:translate-x-0 lg:shrink-0"
            >
                <div class="flex h-14 items-center justify-between border-b border-sidebar-border px-4">
                    <a href="{{ route('dashboard') }}" class="focus:outline-none">
                        <x-brand-mark variant="light" subtitle="Inventory Control" />
                    </a>
                    <button
                        type="button"
                        data-sidebar-close
                        class="rounded-md p-1.5 text-sidebar-muted hover:bg-sidebar-hover hover:text-sidebar-ink lg:hidden"
                        aria-label="Close navigation menu"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>

                <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
                    <div>
                        <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-sidebar-muted">Workspace</p>
                        <div class="space-y-1">
                            <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <rect width="7" height="9" x="3" y="3" rx="1" />
                                        <rect width="7" height="5" x="14" y="3" rx="1" />
                                        <rect width="7" height="9" x="14" y="12" rx="1" />
                                        <rect width="7" height="5" x="3" y="16" rx="1" />
                                    </svg>
                                </x-slot:icon>
                                Overview
                            </x-nav-link>
                        </div>
                    </div>

                    <div>
                        <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-sidebar-muted">Catalog</p>
                        <div class="space-y-1">
                            <x-nav-link :href="route('products.index')" :active="request()->routeIs('products.*')">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m7.5 4.27 9 5.15" />
                                        <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                                        <path d="m3.3 7 8.7 5 8.7-5" />
                                        <path d="M12 22V12" />
                                    </svg>
                                </x-slot:icon>
                                Products
                            </x-nav-link>

                            <x-nav-link :href="route('categories.index')" :active="request()->routeIs('categories.*')">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z" />
                                    </svg>
                                </x-slot:icon>
                                Categories
                            </x-nav-link>

                            <x-nav-link :href="route('suppliers.index')" :active="request()->routeIs('suppliers.*')">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2" />
                                        <path d="M15 18H9" />
                                        <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14" />
                                        <circle cx="17" cy="18" r="2" />
                                        <circle cx="7" cy="18" r="2" />
                                    </svg>
                                </x-slot:icon>
                                Suppliers
                            </x-nav-link>
                        </div>
                    </div>

                    <div>
                        <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-sidebar-muted">Movements</p>
                        <div class="space-y-1">
                            <x-nav-link :href="route('stock-in.index')" :active="request()->routeIs('stock-in.*')">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 3v12" />
                                        <path d="m8 11 4 4 4-4" />
                                        <path d="M8 5H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-4" />
                                    </svg>
                                </x-slot:icon>
                                Stock In
                            </x-nav-link>

                            <x-nav-link :href="route('stock-out.index')" :active="request()->routeIs('stock-out.*')">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 15V3" />
                                        <path d="m8 7 4-4 4 4" />
                                        <path d="M8 5H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-4" />
                                    </svg>
                                </x-slot:icon>
                                Stock Out
                            </x-nav-link>

                            <x-nav-link :href="route('stock-transactions.index')" :active="request()->routeIs('stock-transactions.*')">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                                        <path d="M3 3v5h5" />
                                        <path d="M12 7v5l4 2" />
                                    </svg>
                                </x-slot:icon>
                                Transaction History
                            </x-nav-link>
                        </div>
                    </div>

                    <div>
                        <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-sidebar-muted">Administration</p>
                        <div class="space-y-1">
                            <x-nav-link :href="route('reports.index')" :active="request()->routeIs('reports.*')">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 3v18h18" />
                                        <path d="M18 17V9" />
                                        <path d="M13 17V5" />
                                        <path d="M8 17v-3" />
                                    </svg>
                                </x-slot:icon>
                                Reports
                            </x-nav-link>

                            <x-nav-link :href="route('settings.index')" :active="request()->routeIs('settings.*')">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </x-slot:icon>
                                Settings
                            </x-nav-link>
                        </div>
                    </div>
                </nav>

                <div class="border-t border-sidebar-border px-4 py-3">
                    <p class="text-xs font-medium text-sidebar-ink truncate">{{ auth()->user()?->name }}</p>
                    <p class="text-[11px] text-sidebar-muted truncate">{{ auth()->user()?->email }}</p>
                </div>
            </aside>

            {{-- Workspace Column --}}
            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-20 flex h-14 items-center justify-between border-b border-line bg-surface px-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            data-sidebar-open
                            aria-expanded="false"
                            aria-controls="stockify-sidebar"
                            aria-label="Open navigation menu"
                            class="rounded-md border border-line bg-surface p-1.5 text-ink-muted hover:bg-surface-subtle hover:text-ink lg:hidden"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="4" x2="20" y1="6" y2="6" />
                                <line x1="4" x2="20" y1="12" y2="12" />
                                <line x1="4" x2="20" y1="18" y2="18" />
                            </svg>
                        </button>

                        <div class="flex items-center gap-2 text-sm">
                            <span class="font-medium text-ink-muted">Stockify</span>
                            <span class="text-line-strong" aria-hidden="true">/</span>
                            <span class="font-medium text-ink">@yield('breadcrumb', 'Overview')</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <span class="hidden text-xs text-ink-muted sm:inline">
                            {{ auth()->user()?->email }}
                        </span>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex items-center gap-1.5 rounded-md border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-1"
                            >
                                <svg class="h-3.5 w-3.5 text-ink-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                    <polyline points="16 17 21 12 16 7" />
                                    <line x1="21" x2="9" y1="12" y2="12" />
                                </svg>
                                <span>Sign out</span>
                            </button>
                        </form>
                    </div>
                </header>

                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-6xl space-y-6">
                        <x-flash-messages />
                        @yield('content')
                    </div>
                </main>
            </div>
        </div>

        <dialog
            id="stockify-confirm-dialog"
            aria-labelledby="stockify-confirm-title"
            class="m-auto w-full max-w-md rounded-lg border border-line bg-surface p-0 text-ink shadow-md backdrop:bg-ink/40"
        >
            <div class="border-b border-line px-5 py-4">
                <h2 id="stockify-confirm-title" class="text-sm font-semibold text-ink">Confirm Deletion</h2>
            </div>
            <div class="px-5 py-4">
                <p id="stockify-confirm-message" class="text-sm leading-relaxed text-ink-muted"></p>
            </div>
            <div class="flex items-center justify-end gap-2.5 border-t border-line bg-surface-subtle px-5 py-3">
                <button
                    type="button"
                    data-confirm-cancel
                    class="rounded-md border border-line bg-surface px-3.5 py-1.5 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-subtle"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    data-confirm-accept
                    class="rounded-md bg-danger px-3.5 py-1.5 text-sm font-medium text-white transition-colors duration-150 hover:opacity-90"
                >
                    Delete
                </button>
            </div>
        </dialog>
    </body>
</html>
