@php
    $admin = auth('admin')->user();
    $canMessages = (bool) $admin?->can('viewAny', \App\Models\ContactMessage::class);
    $unreadMessages = $canMessages ? \App\Models\ContactMessage::query()->whereNull('read_at')->count() : 0;
    $canResumes = (bool) $admin?->can('viewAny', \App\Models\Resume::class);
    $newResumes = $canResumes ? \App\Models\Resume::query()->whereNull('read_at')->count() : 0;
    $canRegistrations = (bool) $admin?->can('viewAny', \App\Models\Registration::class);
    $newRegistrations = $canRegistrations ? \App\Models\Registration::query()->whereNull('read_at')->count() : 0;
    $items = array_filter([
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => '◧', 'show' => true],
        ['label' => 'Site content', 'route' => 'admin.content.index', 'active' => 'admin.content.*', 'icon' => '✎', 'show' => $admin?->can('viewAny', \App\Models\SiteSection::class), 'children' => 'content'],
        ['label' => 'Media', 'route' => 'admin.media.index', 'active' => 'admin.media.*', 'icon' => '▣', 'show' => $admin?->can('viewAny', \App\Models\SiteSection::class)],
        ['label' => 'Gallery', 'route' => 'admin.gallery.index', 'active' => 'admin.gallery.*', 'icon' => '❏', 'show' => $admin?->can('viewAny', \App\Models\GalleryCategory::class)],
        ['label' => 'Messages', 'route' => 'admin.messages.index', 'active' => 'admin.messages.*', 'icon' => '✆', 'show' => $canMessages, 'badge' => $unreadMessages],
        ['label' => 'Registrations', 'route' => 'admin.registrations.index', 'active' => 'admin.registrations.*', 'icon' => '✚', 'show' => $canRegistrations, 'badge' => $newRegistrations],
        ['label' => 'Resumes', 'route' => 'admin.resumes.index', 'active' => 'admin.resumes.*', 'icon' => '▤', 'show' => $canResumes, 'badge' => $newResumes],
        ['label' => 'Subscribers', 'route' => 'admin.subscribers.index', 'active' => 'admin.subscribers.*', 'icon' => '✉', 'show' => $admin?->can('viewAny', \App\Models\NewsletterSubscriber::class)],
        ['label' => 'Admin users', 'route' => 'admin.admins.index', 'active' => 'admin.admins.*', 'icon' => '◎', 'show' => $admin?->can('viewAny', \App\Models\Admin::class)],
        ['label' => 'Audit log', 'route' => 'admin.audit-log.index', 'active' => 'admin.audit-log.*', 'icon' => '☰', 'show' => $admin?->can('viewAny', \Spatie\Activitylog\Models\Activity::class)],
    ], fn (array $item): bool => (bool) $item['show']);
    // "Site content" sub-menu: one entry per public page + site-wide.
    $cms = app(\App\Services\Cms\SiteContent::class);
    $contentGroups = $cms->groups();
    $currentGroup = match (true) {
        request()->routeIs('admin.content.page') => (string) request()->route('page'),
        request()->routeIs('admin.content.edit') => $cms->groupOf((string) request()->route('section')),
        default => null,
    };
    $account = [
        ['label' => 'Profile', 'route' => 'admin.profile.edit', 'active' => 'admin.profile.*', 'icon' => '☺'],
        ['label' => 'Security', 'route' => 'admin.security.index', 'active' => 'admin.security.*', 'icon' => '⚿'],
    ];
@endphp
<aside data-admin-sidebar class="admin-sidebar fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-navy text-white transition-transform lg:translate-x-0" aria-label="Admin navigation">
  <div class="flex h-16 items-center gap-3 border-b border-white/10 px-5">
    <img src="{{ asset('images/site/crest.png') }}" alt="" class="h-9 w-auto" />
    <div class="leading-tight">
      <p class="text-sm font-semibold">M.A.M. School</p>
      <p class="text-xs text-gold-light">Admin panel</p>
    </div>
  </div>
  <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5 text-sm">
    <div class="space-y-1">
      @foreach ($items as $item)
        @if (($item['children'] ?? null) === 'content')
          @php $isOpen = request()->routeIs($item['active']); @endphp
          <details class="admin-subnav"{{ $isOpen ? ' open' : '' }}>
            <summary @class([
                'flex items-center gap-3 rounded-lg px-3 py-2 transition',
                'bg-white/10 text-white' => $isOpen,
                'text-white/70 hover:bg-white/5 hover:text-white' => ! $isOpen,
            ])>
              <span aria-hidden="true" class="w-4 text-center">{{ $item['icon'] }}</span>
              <span class="flex-1">{{ $item['label'] }}</span>
              <span aria-hidden="true" class="admin-subnav-chevron text-xs text-white/50">›</span>
            </summary>
            <div class="mt-1 ml-5 space-y-0.5 border-l border-white/10 pl-3">
              <a href="{{ route('admin.content.index') }}" @class([
                  'block rounded-md px-3 py-1.5 transition',
                  'bg-white/10 text-white' => request()->routeIs('admin.content.index'),
                  'text-white/60 hover:bg-white/5 hover:text-white' => ! request()->routeIs('admin.content.index'),
              ])@if (request()->routeIs('admin.content.index')) aria-current="page"@endif>All pages</a>
              @foreach ($contentGroups as $groupKey => $group)
                <a href="{{ route('admin.content.page', $groupKey) }}" @class([
                    'block rounded-md px-3 py-1.5 transition',
                    'bg-white/10 text-white' => $currentGroup === $groupKey,
                    'text-white/60 hover:bg-white/5 hover:text-white' => $currentGroup !== $groupKey,
                ])@if ($currentGroup === $groupKey) aria-current="page"@endif>{{ $group['menu'] }}</a>
              @endforeach
            </div>
          </details>
          @continue
        @endif
        <a href="{{ route($item['route']) }}" @class([
            'flex items-center gap-3 rounded-lg px-3 py-2 transition',
            'bg-white/10 text-white' => request()->routeIs($item['active']),
            'text-white/70 hover:bg-white/5 hover:text-white' => ! request()->routeIs($item['active']),
        ]) @if (request()->routeIs($item['active'])) aria-current="page" @endif>
          <span aria-hidden="true" class="w-4 text-center">{{ $item['icon'] }}</span><span class="flex-1">{{ $item['label'] }}</span>
          @if (! empty($item['badge']))<span class="rounded-full bg-gold px-2 py-0.5 text-xs font-semibold text-navy">{{ $item['badge'] }}<span class="sr-only"> unread</span></span>@endif
        </a>
      @endforeach
    </div>
    <div>
      <p class="px-3 pb-2 text-xs font-medium uppercase tracking-wider text-white/40">Account</p>
      <div class="space-y-1">
        @foreach ($account as $item)
          <a href="{{ route($item['route']) }}" @class([
              'flex items-center gap-3 rounded-lg px-3 py-2 transition',
              'bg-white/10 text-white' => request()->routeIs($item['active']),
              'text-white/70 hover:bg-white/5 hover:text-white' => ! request()->routeIs($item['active']),
          ])>
            <span aria-hidden="true" class="w-4 text-center">{{ $item['icon'] }}</span>{{ $item['label'] }}
          </a>
        @endforeach
      </div>
    </div>
  </nav>
</aside>
