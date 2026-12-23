{{--
  Heading with icon and a numbered table (Mandatory Public Disclosure).
  rows:    [['label' => …, 'value' => …, 'url' => …, 'breakdown' => ['PGT: 40', …]]]
           url turns the details into a link; breakdown adds an indented row per sub-item.
  results: rows are board results instead: year, students, pass, remarks, url.
--}}
@props(['id', 'icon', 'heading', 'rows', 'results' => false])
@php $columns = $results ? ['S.No', 'Year', 'No. of Registered Students', 'Pass Percentage', 'Remarks', 'Links'] : ['S.No', 'Information', 'Details']; @endphp
<section class="disclosure-section" aria-labelledby="{{ $id }}">
  <h3 class="disclosure-heading" id="{{ $id }}"><span class="disclosure-icon" aria-hidden="true">{{ $icon }}</span>{{ $heading }}</h3>
  {{-- Scrolls sideways on phones; tabindex lets keyboard users scroll it too. --}}
  <div class="disclosure-table-wrap" role="region" aria-labelledby="{{ $id }}" tabindex="0">
    <table @class(['disclosure-table', 'result-table' => $results])>
      <thead><tr>@foreach ($columns as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
      <tbody>
        @foreach ($rows as $row)
          @if ($results)
            <tr><td>{{ $loop->iteration }}.</td><td>{{ $row['year'] }}</td><td>{{ $row['students'] }}</td><td>{{ $row['pass'] }}</td><td>{{ $row['remarks'] ?: '—' }}</td><td><x-site.disclosure-value :url="$row['url']" :about="$heading.' '.$row['year']" /></td></tr>
          @else
            @php
                // "PGT: 40" => name and number; the last colon separates them.
                $breakdown = array_map(fn (string $line): array => [trim(\Illuminate\Support\Str::beforeLast($line, ':')), str_contains($line, ':') ? trim(\Illuminate\Support\Str::afterLast($line, ':')) : '—'], $row['breakdown'] ?? []);
            @endphp
            @php $hasValue = $row['value'] || $row['url']; @endphp
            <tr>
              <td @if ($breakdown) rowspan="{{ count($breakdown) + 1 }}" @endif>{{ $loop->iteration }}.</td>
              <td @if ($breakdown && ! $hasValue) colspan="2" @endif>{{ $row['label'] }}</td>
              @if (! $breakdown || $hasValue)<td><x-site.disclosure-value :value="$row['value']" :url="$row['url']" :about="$row['label']" /></td>@endif
            </tr>
            @foreach ($breakdown as [$name, $number])
              <tr class="disclosure-sub"><td>{{ $name }}</td><td>{{ $number }}</td></tr>
            @endforeach
          @endif
        @endforeach
      </tbody>
    </table>
  </div>
</section>
