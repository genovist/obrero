{{-- A list of rules, each [bold lead, English, Hiligaynon]. Used on the terms and privacy pages. --}}
<ul class="legal">
  @foreach($items as [$lead, $en, $hil])
    <li><strong>{{ $lead }}</strong> <x-bi :en="$en" :hil="$hil"/></li>
  @endforeach
</ul>
