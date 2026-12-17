@props(['en', 'hil' => null])
<span>{{ $en }}</span>@if($hil && $hil !== $en)<span class="hil" lang="hil">{{ $hil }}</span>@endif
