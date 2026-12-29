@extends('layouts.app')
@section('title', 'Accounts')
@section('content')
<h1>Find an account</h1>
<form method="get" action="{{ route('admin.accounts') }}" class="row" style="margin-bottom:16px">
  <label for="q" style="margin:0">Username or mobile number</label>
  <input id="q" type="text" name="q" value="{{ request('q') }}" required style="max-width:240px" autocapitalize="none">
  <button class="btn" type="submit">Find</button>
</form>

@if(session('temporary_password'))
  <div class="notice good" role="status">Temporary password: <strong style="font-size:1.3em;letter-spacing:.05em">{{ session('temporary_password') }}</strong><br>
    Tell it to the person in person or by phone. It is shown only once. They must pick a new password when they log in, and they get a new recovery code.</div>
@endif
@error('checked')<div class="notice bad">{{ $message }}</div>@enderror

@if($account)
  @php $profile = $account->profile(); @endphp
  <div class="card">
    <div class="row spread">
      <div><h2 style="margin:0">{{ $profile ? $profile->fullName() : 'No profile yet' }}</h2>
        <p class="muted">{{ $account->username ? '@'.$account->username : 'no username' }} · {{ $account->prettyPhone() }} · {{ ucfirst($account->role) }}@if($account->staff_role) ({{ $account->staff_role }})@endif · joined {{ $account->created_at->format('j M Y') }} · {{ $account->status }}</p>
        @if($account->contact_phone)<p class="small">Relative or contact: {{ $account->contact_name }} · {{ $account->prettyPhone($account->contact_phone) }}</p>@endif</div>
      @if($profile)<span class="badge">{{ $profile->status }}</span>@endif
    </div>
    @include('admin._reach', ['subject' => $account])
    @if($profile && !$account->isStaff())<p><a class="btn small" href="{{ route('admin.review', $account) }}">Open review</a></p>@endif

    @if($account->isStaff())
      <p class="small muted">Staff passwords are changed on the server only.</p>
    @elseif($canReset)
      <h3>Forgot password and lost the recovery code</h3>
      <p class="small">Only reset after you have seen the person's valid ID (in person or on a video call) and the name matches the profile. Never reset because of a text or chat message alone.</p>
      <form method="post" action="{{ route('admin.accounts.password', $account) }}" class="stack">
        @csrf
        <label class="check"><input type="checkbox" name="checked" value="1" required> <span>I checked their ID and the name matches.</span></label>
        <button class="btn danger small" type="submit">Give a temporary password</button>
      </form>
    @endif
  </div>
@elseif($searched)
  <p class="muted">No account matches that.</p>
@endif
@endsection
