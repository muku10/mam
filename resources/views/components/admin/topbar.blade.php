@php($admin = auth('admin')->user())
<header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
  <button type="button" data-sidebar-toggle class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Toggle navigation" aria-expanded="false">☰</button>
  <p class="hidden text-sm text-slate-500 sm:block">Session ends after {{ config('admin.idle_timeout') }} minutes of inactivity.</p>
  <div class="flex items-center gap-4">
    <div class="text-right leading-tight">
      <p class="text-sm font-medium text-slate-800">{{ $admin?->name }}</p>
      <p class="text-xs capitalize text-slate-500">{{ str_replace('-', ' ', (string) $admin?->primaryRole()) }}</p>
    </div>
    <form method="POST" action="{{ route('admin.logout') }}">
      @csrf
      <x-ui.button variant="secondary" size="sm">Sign out</x-ui.button>
    </form>
  </div>
</header>
