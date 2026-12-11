{{--
  Flash-message toasts (top-right). Reads the session flash keys
  status|success (green), error (red), warning (amber), info (blue), plus a
  generic error toast when the form has validation errors.
  Behaviour (auto-dismiss, pause on hover, close) lives in resources/js/admin/app.js;
  without JS the toasts simply stay visible.
--}}
@php
    $toasts = [];
    foreach (['success' => 'success', 'status' => 'success', 'error' => 'error', 'warning' => 'warning', 'info' => 'info'] as $key => $variant) {
        if (is_string(session($key)) && session($key) !== '') {
            $toasts[] = ['variant' => $variant, 'message' => session($key)];
        }
    }
    if ($errors->any()) {
        $count = $errors->count();
        $toasts[] = ['variant' => 'error', 'message' => $count === 1 ? $errors->first() : 'Please correct the '.$count.' highlighted fields.'];
    }
    $styles = [
        'success' => ['title' => 'Success', 'icon' => 'bg-emerald-100 text-emerald-600', 'bar' => 'bg-emerald-500', 'path' => 'M5 13l4 4L19 7'],
        'error' => ['title' => 'Something went wrong', 'icon' => 'bg-red-100 text-red-600', 'bar' => 'bg-red-500', 'path' => 'M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z'],
        'warning' => ['title' => 'Attention', 'icon' => 'bg-amber-100 text-amber-600', 'bar' => 'bg-amber-500', 'path' => 'M12 9v4m0 4h.01M12 3a9 9 0 110 18 9 9 0 010-18z'],
        'info' => ['title' => 'Notice', 'icon' => 'bg-sky-100 text-sky-600', 'bar' => 'bg-sky-500', 'path' => 'M13 16h-1v-4h-1m1-4h.01M12 3a9 9 0 110 18 9 9 0 010-18z'],
    ];
@endphp
<div class="pointer-events-none fixed inset-x-0 top-0 z-[60] flex flex-col items-center gap-3 px-4 pt-4 sm:inset-x-auto sm:right-0 sm:items-end sm:px-6 sm:pt-6" data-toast-region>
  @foreach ($toasts as $toast)
    @php $style = $styles[$toast['variant']]; @endphp
    <div
      class="toast pointer-events-auto relative w-full max-w-sm overflow-hidden rounded-xl bg-white shadow-xl ring-1 ring-slate-900/10"
      role="{{ $toast['variant'] === 'error' ? 'alert' : 'status' }}"
      aria-live="{{ $toast['variant'] === 'error' ? 'assertive' : 'polite' }}"
      data-toast
      data-toast-duration="{{ $toast['variant'] === 'error' ? 8000 : 5000 }}"
    >
      <div class="flex items-start gap-3 p-4 pr-10">
        <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $style['icon'] }}" aria-hidden="true">
          <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $style['path'] }}" /></svg>
        </span>
        <div class="min-w-0 pt-0.5">
          <p class="text-sm font-semibold text-slate-900">{{ $style['title'] }}</p>
          <p class="mt-0.5 text-sm leading-snug text-slate-600">{{ $toast['message'] }}</p>
        </div>
      </div>
      <button type="button" class="absolute right-2.5 top-2.5 rounded-md p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Dismiss notification" data-toast-close>
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
      </button>
      <span class="toast-progress absolute bottom-0 left-0 h-1 w-full origin-left {{ $style['bar'] }}" aria-hidden="true" data-toast-progress></span>
    </div>
  @endforeach
</div>
