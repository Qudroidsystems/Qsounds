@extends('site.layout', ['title' => ($title ?? 'Dashboard') . ' · Admin'])
@section('content')
<section class="wrap side admin">
    <nav>
        <span class="kicker" style="padding: 0 14px 8px">Admin</span>
        <a href="{{ route('admin.dashboard') }}" @class(['on' => request()->routeIs('admin.dashboard')])>Dashboard</a>
        <a href="{{ route('admin.users.index') }}" @class(['on' => request()->routeIs('admin.users.*')])>Players</a>
        <a href="{{ route('admin.grooves.index') }}" @class(['on' => request()->routeIs('admin.grooves.*')])>Groove library</a>
        <a href="{{ route('admin.separations.index') }}" @class(['on' => request()->routeIs('admin.separations.*')])>Stem separation</a>
        <a href="{{ route('account') }}">My account</a>
    </nav>
    <main>
        @yield('admin')
    </main>
</section>
@endsection
