@extends('layouts.app')

@section('title', 'Link created — GhostDrop')

@section('content')
    <section class="page-head">
        <span class="eyebrow eyebrow-success">Drop created</span>
        <h1>Your file is ready to <span class="grad-text">vanish.</span></h1>
        <p>Copy the secret link below and share it. Anyone who has the link can download the file until the limit is reached.</p>
    </section>

    <section class="card link-card">
        <label class="field-label" for="share-url">Secret share link</label>
        <div class="link-box">
            <input type="text" id="share-url" value="{{ $shareUrl }}" readonly spellcheck="false">
            <button class="btn btn-primary" type="button" data-copy="#share-url">Copy link</button>
        </div>

        <div class="chips">
            <span class="chip"><span class="chip-key">File</span> {{ $drop->original_name }} · {{ $drop->humanSize() }}</span>
            <span class="chip">
                <span class="chip-key">Limit</span>
                @if ($drop->max_downloads === null)
                    Unlimited downloads
                @else
                    {{ $drop->max_downloads }} {{ \Illuminate\Support\Str::plural('download', $drop->max_downloads) }}
                @endif
            </span>
            <span class="chip"><span class="chip-key">Expires</span> {{ $drop->expires_at ? $drop->expires_at->format('d M Y, g:i A') : 'Never' }}</span>
            <span class="chip"><span class="chip-key">Password</span> {{ $drop->isPasswordProtected() ? 'Protected' : 'None' }}</span>
        </div>

        <div class="card-actions">
            <a href="{{ route('drops.landing', $drop->token) }}" class="btn btn-ghost" target="_blank" rel="noopener">Open the download page</a>
            <a href="{{ route('drops.mine') }}" class="btn btn-ghost">Go to My drops</a>
        </div>

        <p class="note">You can find this link again under <strong>My drops</strong> in this browser. Deleting the drop removes the file immediately.</p>
    </section>
@endsection
