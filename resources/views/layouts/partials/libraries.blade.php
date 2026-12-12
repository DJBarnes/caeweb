{{-- Libraries shared by every page. Served from this site, not from CDNs. --}}
<meta name="csrf-token" content="{{ csrf_token() }}" />
@if ($jqueryUi ?? false)
  <link rel="stylesheet" href="{{ asset('vendor/jquery-ui/jquery-ui.min.css') }}" />
@endif
<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
@if ($jqueryUi ?? false)
  <script src="{{ asset('vendor/jquery-ui/jquery-ui.min.js') }}"></script>
@endif
@if ($marionette ?? true)
  <script src="{{ asset('vendor/underscore/underscore.min.js') }}"></script>
  <script src="{{ asset('vendor/backbone/backbone.min.js') }}"></script>
  <script src="{{ asset('vendor/backbone.radio/backbone.radio.min.js') }}"></script>
  <script src="{{ asset('vendor/marionette/backbone.marionette.min.js') }}"></script>
  <script src="{{ asset('vendor/marionette.approuter/marionette.approuter.min.js') }}"></script>
  <script src="{{ asset('vendor/handlebars/handlebars.min.js') }}"></script>
  <script src="{{ asset('js/caeweb.js') }}"></script>
@endif
@if ($scheduler ?? false)
  {{-- FullCalendar, in place of the Kendo UI Scheduler. The scheduler (premium) part is used under
       the AGPLv3, which is why CAEWeb is AGPLv3 licensed. --}}
  <link rel="stylesheet" href="{{ asset('vendor/fullcalendar/skeleton.css') }}" />
  <link rel="stylesheet" href="{{ asset('vendor/fullcalendar/theme-classic.css') }}" />
  <link rel="stylesheet" href="{{ asset('vendor/fullcalendar/palette-classic.css') }}" />
  <link rel="stylesheet" href="{{ asset('css/scheduler.css') }}" />
  <script src="{{ asset('vendor/fullcalendar/fullcalendar.js') }}"></script>
  <script src="{{ asset('vendor/fullcalendar/fullcalendar-scheduler.js') }}"></script>
  <script src="{{ asset('vendor/fullcalendar/theme-classic.js') }}"></script>
  <script src="{{ asset('js/scheduler.js') }}"></script>
@endif
