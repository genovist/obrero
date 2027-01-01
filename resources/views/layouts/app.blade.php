<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Obreros') · Obreros Victorias</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="Obreros: a verified directory of trabahadores in Victorias City, Negros Occidental. Free for workers.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600;700&family=Instrument+Serif&display=swap">
<link rel="stylesheet" href="{{ asset('css/obrero.css') }}?v=7">
</head>
<body>
@php($me = auth()->user())
<header class="top">
  <div class="wrap">
    <a class="brand" href="{{ $me ? route('home') : route('landing') }}">Obrer<span>o</span>s</a>
    <nav class="main" aria-label="Main">
      @if(! $me)
        <a href="{{ route('about') }}" @class(['on' => request()->routeIs('about')])>About</a>
        <a href="{{ route('login') }}">Log in</a>
        <a class="btn primary small" href="{{ route('signup') }}">Register, free</a>
      @elseif($me->isWorker())
        <a href="{{ route('home') }}" @class(['on' => request()->routeIs('home')])>Home</a>
        <a href="{{ route('jobs.index') }}" @class(['on' => request()->routeIs('jobs.*')])>Jobs</a>
        <a href="{{ route('messages.index') }}" @class(['on' => request()->routeIs('messages.*')])>Messages</a>
        <a href="{{ route('profile.edit') }}" @class(['on' => request()->routeIs('profile.*', 'papers.*')])>Me</a>
      @elseif($me->isEmployer())
        <a href="{{ route('home') }}" @class(['on' => request()->routeIs('home')])>Home</a>
        @if($me->isVerified())<a href="{{ route('workers.index') }}" @class(['on' => request()->routeIs('workers.*')])>Find workers</a>@endif
        <a href="{{ route('posts.index') }}" @class(['on' => request()->routeIs('posts.*')])>My jobs</a>
        <a href="{{ route('messages.index') }}" @class(['on' => request()->routeIs('messages.*')])>Messages</a>
        <a href="{{ route('profile.edit') }}" @class(['on' => request()->routeIs('profile.*', 'papers.*')])>Me</a>
      @else
        <a href="{{ route('admin.queue') }}" @class(['on' => request()->routeIs('admin.queue', 'admin.review')])>Verification</a>
        @if($me->staff_role === \App\Models\User::CITY_ADMIN)<a href="{{ route('admin.team.mine') }}" @class(['on' => request()->routeIs('admin.team')])>Staff</a>@endif
        @if($me->staff_role === 'super_admin')<a href="{{ route('admin.cities') }}" @class(['on' => request()->routeIs('admin.cities', 'admin.team')])>Cities</a>@endif
        @unless($me->isLguStaff())
        <a href="{{ route('admin.reports') }}" @class(['on' => request()->routeIs('admin.reports')])>Reports</a>
        <a href="{{ route('admin.accounts') }}" @class(['on' => request()->routeIs('admin.accounts')])>Accounts</a>
        @endunless
        @if($me->staff_role === 'super_admin')<a href="{{ route('admin.log') }}" @class(['on' => request()->routeIs('admin.log')])>ID access log</a>@endif
        <a href="{{ route('password.edit') }}" @class(['on' => request()->routeIs('password.edit')])>Password</a>
      @endif
      @if($me)
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Log out</button></form>
      @endif
    </nav>
  </div>
</header>
<main>
  <div class="wrap @yield('wrap')">
    @if(session('status'))<div class="notice good" role="status">{{ session('status') }}</div>@endif
    @if(session('error'))<div class="notice bad" role="alert">{{ session('error') }}</div>@endif
    @yield('content')
  </div>
</main>
<footer class="bottom">
  <div class="wrap">
    <p><strong>Obreros will never ask a worker for payment.</strong> <span lang="hil">Indi gid magbayad para makakuha sang obra.</span></p>
    <a href="{{ route('about') }}">About and FAQ</a><a href="{{ route('safety') }}">Safety center</a><a href="{{ route('privacy') }}">Privacy notice</a><a href="{{ route('terms') }}">Terms and conditions</a>
    <p class="small">Victorias City, Negros Occidental · In danger now? Call 911 · DOLE hotline 1349</p>
  </div>
</footer>
{{-- Always on screen: what happens outside Obreros is not covered. --}}
<aside class="cover-bar" aria-label="Deals outside Obreros">
  <div class="wrap">
    <p><strong>Transactions outside Obreros are not covered.</strong> <span class="hil" lang="hil">Indi sakop ang transaksyon sa gwa sang Obreros.</span></p>
    <a href="{{ route('terms') }}#outside">Terms and conditions</a>
  </div>
</aside>
<script src="{{ asset('js/obrero.js') }}?v=2" defer></script>
</body>
</html>
