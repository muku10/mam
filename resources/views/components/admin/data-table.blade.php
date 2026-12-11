{{--
  Table shell. columns: list of header labels. Rows go in the default slot
  as <tr> elements. Pass a paginator via :paginator for links, and an
  "empty" slot / message for no rows.
--}}
@props(['columns' => [], 'paginator' => null, 'empty' => 'Nothing to show yet.'])
<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm']) }}>
  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
      <thead class="bg-slate-50">
        <tr>
          @foreach ($columns as $column)
            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $column }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        @if (trim((string) $slot) === '')
          <tr><td colspan="{{ max(count($columns), 1) }}" class="px-4 py-10 text-center text-slate-500">{{ $empty }}</td></tr>
        @else
          {{ $slot }}
        @endif
      </tbody>
    </table>
  </div>
  @if ($paginator && $paginator->hasPages())
    <div class="border-t border-slate-100 px-4 py-3">{{ $paginator->links() }}</div>
  @endif
</div>
