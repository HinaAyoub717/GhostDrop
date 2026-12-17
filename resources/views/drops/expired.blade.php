@extends('layouts.app')

@section('title', $state === 'expired' ? 'Link expired — GhostDrop' : ($state === 'exhausted' ? 'Link burned out — GhostDrop' : 'Link not found — GhostDrop'))

@section('content')
    <div class="state-shell">
        <section class="card state-card">
            <div class="state-icon">@include('partials.ghost-icon')</div>

            @if ($state === 'expired')
                <span class="eyebrow eyebrow-danger">410 · Gone</span>
                <h1>This link has expired</h1>
                <p>The time limit for this drop ran out, so the file was <strong>permanently deleted</strong> from the server. Nothing is left to recover.</p>
            @elseif ($state === 'exhausted')
                <span class="eyebrow eyebrow-danger">410 · Gone</span>
                <h1>This link has burned out</h1>
                <p>The download limit was reached, so the file was <strong>permanently deleted</strong> from the server. Nothing is left to recover.</p>
            @else
                <span class="eyebrow">404 · Not found</span>
                <h1>Link not found</h1>
                <p>This link doesn’t exist. Check that you copied the complete address from the sender.</p>
            @endif

            <a href="{{ route('home') }}" class="btn btn-primary">Send your own disappearing file</a>
        </section>
    </div>
@endsection
