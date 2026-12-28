@extends('layouts.app')
@section('title', 'Accounts')
@section('content')
<h1>Find an account</h1>
<form method="get" action="{{ route('admin.accounts') }}" class="row" style="margin-bottom:16px">
  <label for="phone" style="margin:0">Mobile number</label>
  <input id="phone" type="tel" name="phone" inputmode="tel" value="{{ request('phone') }}" required style="max-width:240px">
  <button class="btn" type="submit">Find</button>
</form>

@if(session('temporary_pin'))
  <div class="notice good" role="status">Temporary PIN: <strong style="font-size:1.4em;letter-spacing:.15em">{{ session('temporary_pin') }}</strong><br>
    Tell it to the person by phone or in person. It is shown only once. They must pick a new PIN when they log in.</div>
@endif
@error('checked')<div class="notice bad">{{ $message }}</div>@enderror

@if($account)
  @php $profile = $account->profile(); @endphp
  <div class="card">
    <div class="row spread">
      <div><h2 style="margin:0">{{ $profile ? $profile->fullName() : 'No profile yet' }}</h2>
        <p class="muted">{{ $account->prettyPhone() }} · {{ ucfirst($account->role) }}@if($account->staff_role) ({{ $account->staff_role }})@endif · joined {{ $account->created_at->format('j M Y') }} · {{ $account->status }}</p></div>
      @if($profile)<span class="badge">{{ $profile->status }}</span>@endif
    </div>
    @unless($account->phoneConfirmed())
      <p class="small"><span class="badge warn">Number not confirmed by SMS</span> Call or text this number before you approve the account.</p>
    @endunless
    @if($profile && !$account->isStaff())<p><a class="btn small" href="{{ route('admin.review', $account) }}">Open review</a></p>@endif

    @if($account->isStaff())
      <p class="small muted">Staff PINs are changed on the server only.</p>
    @elseif($canReset)
      <h3>Forgot PIN</h3>
      <p class="small">Only reset after you have seen the person's valid ID (in person or on a video call) and the name matches the profile. Never reset because of a text message alone.</p>
      <form method="post" action="{{ route('admin.accounts.pin', $account) }}" class="stack">
        @csrf
        <label class="check"><input type="checkbox" name="checked" value="1" required> <span>I checked their ID and the name matches.</span></label>
        <button class="btn danger small" type="submit">Give a temporary PIN</button>
      </form>
    @endif
  </div>
@elseif($searched)
  <p class="muted">No account uses that number.</p>
@endif
@endsection
