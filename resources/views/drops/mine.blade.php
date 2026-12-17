@extends('layouts.app')

@section('title', 'My drops — GhostDrop')

@section('content')
    <section class="page-head">
        <h1>My drops</h1>
        <p>Files uploaded from this browser. Each drop shows its live status; deleting one wipes the file from the server immediately.</p>
    </section>

    @if ($drops->isEmpty())
        <section class="card empty-card">
            <div class="state-icon">@include('partials.ghost-icon')</div>
            <h2>No drops yet</h2>
            <p>Upload your first file and it will show up here.</p>
            <a href="{{ route('home') }}" class="btn btn-primary">Create a drop</a>
        </section>
    @else
        <div class="drop-list">
            @foreach ($drops as $drop)
                @php($status = $drop->status())
                <article class="card drop-card">
                    <div class="drop-main">
                        <div class="file-avatar small">{{ $drop->extensionLabel() }}</div>
                        <div class="drop-info">
                            <h2 class="drop-name">{{ $drop->original_name }}</h2>
                            <p class="drop-meta">
                                {{ $drop->humanSize() }} · uploaded {{ $drop->created_at->format('d M Y, g:i A') }}
                                @if ($drop->max_downloads !== null)
                                    · {{ $drop->download_count }} / {{ $drop->max_downloads }} downloaded
                                @else
                                    · {{ $drop->download_count }} {{ \Illuminate\Support\Str::plural('download', $drop->download_count) }}
                                @endif
                                @if ($drop->expires_at)
                                    · expires {{ $drop->expires_at->format('d M Y, g:i A') }}
                                @else
                                    · never expires
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="drop-side">
                        <span class="badge badge-{{ $status }}">
                            {{ $status === 'active' ? 'Active' : ($status === 'expired' ? 'Expired' : 'Burned out') }}
                        </span>
                        <div class="drop-actions">
                            @if ($status === 'active')
                                <a class="btn btn-small btn-ghost" href="{{ route('drops.landing', $drop->token) }}" target="_blank" rel="noopener">Open</a>
                                <button type="button" class="btn btn-small btn-ghost" data-copy-value="{{ url('/d/'.$drop->token) }}">Copy link</button>
                            @endif
                            <form action="{{ route('drops.destroy', $drop->token) }}" method="POST" data-confirm="Delete this drop permanently? The file will be removed from the server.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-small btn-danger">Delete</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
