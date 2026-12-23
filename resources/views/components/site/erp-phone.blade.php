{{-- Drawn preview of the parent app's home screen (CSS only, decorative sample content). --}}
@php $apps = ['Attendance' => '▣', 'Homework' => '▧', 'Gallery' => '▦', 'Fees' => '₹', 'Notice' => '♧', 'More' => '•••']; @endphp
<div class="erp-phone-scene" role="img" aria-label="Preview of the school parent app">
  <div class="erp-phone-halo"></div>
  <span class="erp-phone-spark">⌁</span>
  <div class="erp-phone">
    <div class="erp-phone-notch"></div>
    <p class="erp-phone-greeting"><span class="erp-phone-avatar">👧</span><span>Good morning<br />Kavita!</span></p>
    <div class="erp-phone-video">Meaning of activity in English</div>
    <div class="erp-phone-apps">
      @foreach ($apps as $label => $icon)<div class="erp-phone-app"><i>{{ $icon }}</i>{{ $label }}</div>@endforeach
    </div>
  </div>
</div>
