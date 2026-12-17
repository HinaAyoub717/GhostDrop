@extends('layouts.app')

@section('title', $drop->original_name.' — GhostDrop')

@section('content')
    <div class="download-shell">
        <section class="card download-card">
            <div class="file-avatar">{{ $drop->extensionLabel() }}</div>
            <h1 class="file-name">{{ $drop->original_name }}</h1>
            <p class="file-meta">{{ $drop->humanSize() }} · uploaded {{ $drop->created_at->diffForHumans() }}</p>

            <div class="stat-row">
                <div class="stat">
                    <span class="stat-value">
                        @if ($drop->max_downloads === null)
                            &infin;
                        @else
                            {{ $drop->downloadsLeft() }}
                        @endif
                    </span>
                    <span class="stat-label">{{ $drop->max_downloads === null ? 'Unlimited downloads' : 'Downloads left' }}</span>
                </div>
                <div class="stat">
                    <span class="stat-value" @if ($drop->expires_at) data-countdown="{{ $drop->expires_at->toIso8601String() }}" @endif>
                        {{ $drop->remainingTimeLabel() }}
                    </span>
                    <span class="stat-label">{{ $drop->expires_at ? 'Time remaining' : 'No expiry' }}</span>
                </div>
            </div>

            <form action="{{ route('drops.download', $drop->token) }}" method="POST" class="download-form">
                @csrf

                @if ($drop->isPasswordProtected())
                    <div class="field">
                        <label for="password">This file is password protected</label>
                        <div class="password-wrap">
                            <input type="password" name="password" id="password" placeholder="Enter the password" required autofocus autocomplete="off">
                            <button type="button" class="password-toggle" data-toggle-password="#password">Show</button>
                        </div>
                        @error('password')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <button type="submit" class="btn btn-primary btn-block btn-lg">Download file</button>
            </form>

            <p class="note">
                @if ($drop->max_downloads !== null)
                    This link stops working after {{ $drop->max_downloads }} {{ \Illuminate\Support\Str::plural('download', $drop->max_downloads) }}. Every download is counted, so save the file somewhere safe.
                @else
                    This link works until it expires or someone deletes it.
                @endif
            </p>
        </section>
    </div>
@endsection
