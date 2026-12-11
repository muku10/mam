{{--
  Decorative parent-app illustration (phone + floating cards), drawn with CSS
  only. Screen readers get the label; the sample numbers inside are hidden.
--}}
@props(['label' => 'Illustration of the SchoolDeeds parent app', 'school' => 'M.A.M. School'])
<figure {{ $attributes->merge(['class' => 'app-preview']) }} role="img" aria-label="{{ $label }}">
  <div class="app-phone" aria-hidden="true">
    <div class="app-screen">
      <div class="app-status"><span>9:13</span><span>● ● ●</span></div>
      <div class="app-school">≡ &nbsp; School Management<br />&nbsp;&nbsp;&nbsp;&nbsp;{{ $school }}</div>
      <div class="app-welcome"><small>Welcome to your parent app</small><strong>Good Morning!</strong></div>
      <div class="app-card">
        <span class="app-card-label">Today's learning</span>
        <div class="app-lesson"><small>ENGLISH · CLASS 5</small><strong>Meaning of activity</strong></div>
      </div>
      <div class="app-card">
        <span class="app-card-label">Today's Updates</span>
        <div class="app-stats">
          <span><strong>430</strong>Attendance</span><span><strong>602</strong>Homework</span><span><strong>175</strong>Notices</span>
          <span><strong>1656</strong>Activities</span><span><strong>25</strong>Events</span><span><strong>05</strong>Updates</span>
        </div>
      </div>
    </div>
  </div>
  <div class="app-pie-card" aria-hidden="true"><span>Monthly Statistics</span><div class="app-pie"></div></div>
  <div class="app-overlay-card" aria-hidden="true">
    <strong>Overview</strong>
    <div class="app-overlay-grid"><span><b>430</b>Attendance</span><span><b>602</b>Homework</span><span><b>175</b>Notices</span><span><b>1656</b>Activities</span><span><b>25</b>Events</span><span><b>05</b>Updates</span></div>
  </div>
</figure>
