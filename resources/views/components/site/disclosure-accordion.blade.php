{{--
  Tables that open and close, one per class (Fee Structure, Book List);
  animated by resources/js/site/accordion.js. icon: image path under /public.
  list: ['note' => …, 'columns' => [['slot' => 'c1', 'label' => 'Subject'], …], 'empty_text' => …, 'link_text' => …,
         'items' => [['title' => 'Class 1', 'rows' => [['c1' => 'English', …], …], 'note' => …, 'url' => …]]]
--}}
@props(['icon', 'list'])
@if ($list['note'])<p class="disclosure-note">{{ $list['note'] }}</p>@endif
@foreach ($list['items'] as $item)
  @php
      $id = 'list-'.$loop->iteration;
      $hasLink = $item['url'] && $item['url'] !== '#';
  @endphp
  <details class="disclosure-accordion" data-accordion{{ $loop->first ? ' open' : '' }}>
    <summary><span class="disclosure-icon"><img src="{{ asset($icon) }}" alt="" width="28" height="28" /></span><h3 id="{{ $id }}">{{ $item['title'] }}</h3></summary>
    <div class="disclosure-accordion-panel" data-accordion-panel><div class="disclosure-accordion-body">
      @if ($item['rows'])
        {{-- Scrolls sideways on phones; tabindex lets keyboard users scroll it too. --}}
        <div class="disclosure-table-wrap" role="region" aria-labelledby="{{ $id }}" tabindex="0">
          <table class="disclosure-table">
            <thead><tr><th scope="col">S.No</th>@foreach ($list['columns'] as $column)<th scope="col">{{ $column['label'] }}</th>@endforeach</tr></thead>
            <tbody>
              @foreach ($item['rows'] as $row)
                <tr><td>{{ $loop->iteration }}.</td>@foreach ($list['columns'] as $column)<td>{{ ($row[$column['slot']] ?? '') !== '' ? $row[$column['slot']] : '—' }}</td>@endforeach</tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @elseif (! $hasLink)
        <p class="disclosure-note">{{ $list['empty_text'] }}</p>
      @endif
      @if ($item['note'])<p class="disclosure-note">{{ $item['note'] }}</p>@endif
      @if ($hasLink)<p class="disclosure-note"><x-site.disclosure-value :value="$list['link_text']" :url="$item['url']" /></p>@endif
    </div></div>
  </details>
@endforeach
