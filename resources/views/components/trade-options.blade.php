{{-- <option>s for a kind-of-work select, grouped by category. $soon lists what's coming, not selectable. $any adds "All of this category" (filters only). --}}
@props(['groups', 'selected' => null, 'any' => false, 'supply' => null, 'soon' => false])
@foreach($groups as $key => $trades)
  @php([$en, $hil] = \App\Models\Trade::CATEGORIES[$key])
  <optgroup label="{{ $en }} · {{ $hil }}">
    @if($any)<option value="{{ $key }}" @selected($selected === $key)>All: {{ $en }}</option>@endif
    @foreach($trades as $t)<option value="{{ $t->id }}" @selected($selected == $t->id)>{{ $t->label() }}@if($supply !== null) ({{ $supply[$t->id] ?? 0 }} verified)@endif</option>@endforeach
  </optgroup>
@endforeach
@if($soon)
  <optgroup label="{{ implode(' · ', \App\Models\Trade::COMING_SOON) }}">
    @foreach(\App\Models\Trade::comingSoon() as [$en, $hil])<option disabled>{{ $en }} · {{ $hil }}</option>@endforeach
  </optgroup>
@endif
