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
