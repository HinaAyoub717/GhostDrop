@extends('layouts.app')

@section('title', 'GhostDrop — Send a file, let it disappear')

@section('content')
    <section class="hero">
        <span class="eyebrow">Private · Temporary · Self-destructing</span>
        <h1>Send it. Then let it <span class="grad-text">disappear.</span></h1>
        <p class="hero-sub">Upload a file, share a secret link, and decide how many times it can be downloaded — and for how long. When the limit is reached, the file is deleted from the server for good.</p>
    </section>

    <div class="create-grid">
        <section class="card upload-card">
            <form action="{{ route('drops.store') }}" method="POST" enctype="multipart/form-data" id="drop-form">
                @csrf

                <label class="dropzone @error('file') has-error @enderror" id="dropzone" for="file-input">
                    <span class="dropzone-icon">@include('partials.ghost-icon')</span>
                    <span class="dropzone-title" id="dropzone-title">Click to choose a file, or drag &amp; drop it here</span>
                    <span class="dropzone-hint">PDF, images, Office docs, TXT, ZIP, MP3, MP4 · up to 10 MB</span>
                    <span class="file-picked" id="file-picked" hidden></span>
                    <input type="file" name="file" id="file-input" class="file-input">
                </label>
                @error('file')
                    <p class="field-error">{{ $message }}</p>
                @enderror

                <div class="field-row">
                    <div class="field">
                        <label for="max_downloads">Download limit</label>
                        <select name="max_downloads" id="max_downloads">
                            <option value="">Unlimited</option>
                            @foreach ([1, 2, 3, 5, 10] as $limit)
                                <option value="{{ $limit }}" @selected((string) old('max_downloads') === (string) $limit)>
                                    {{ $limit }} {{ \Illuminate\Support\Str::plural('download', $limit) }}
                                </option>
                            @endforeach
                        </select>
                        @error('max_downloads')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="expiry">Link expires</label>
                        <select name="expiry" id="expiry">
                            <option value="never" @selected(old('expiry', 'never') === 'never')>Never</option>
                            <option value="1h" @selected(old('expiry') === '1h')>In 1 hour</option>
                            <option value="24h" @selected(old('expiry') === '24h')>In 24 hours</option>
                            <option value="3d" @selected(old('expiry') === '3d')>In 3 days</option>
                            <option value="7d" @selected(old('expiry') === '7d')>In 7 days</option>
                        </select>
                        @error('expiry')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="field">
                    <label for="password">Password <span class="optional">(optional)</span></label>
                    <div class="password-wrap">
                        <input type="password" name="password" id="password" placeholder="Leave empty for no password" minlength="4" maxlength="64" autocomplete="new-password">
                        <button type="button" class="password-toggle" data-toggle-password="#password">Show</button>
                    </div>
                    @error('password')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    @include('partials.ghost-icon')
                    Create disappearing link
                </button>
            </form>
        </section>

        <aside class="side-col">
            <section class="card steps-card">
                <h2>How it works</h2>
                <ol class="steps">
                    <li class="step">
                        <span class="step-num">1</span>
                        <div>
                            <h3>Upload privately</h3>
                            <p>Your file goes into private server storage — it is never exposed in a public folder.</p>
                        </div>
                    </li>
                    <li class="step">
                        <span class="step-num">2</span>
                        <div>
                            <h3>Share the secret link</h3>
                            <p>Send the link with a download limit, an expiry time and an optional password.</p>
                        </div>
                    </li>
                    <li class="step">
                        <span class="step-num">3</span>
                        <div>
                            <h3>It deletes itself</h3>
                            <p>The moment the last download is used or the timer runs out, the file is wiped from the server.</p>
                        </div>
                    </li>
                </ol>
            </section>

            <section class="card feature-card">
                <h2>Built-in protections</h2>
                <ul class="check-list">
                    <li>Private storage outside the public web folder</li>
                    <li>Random 40-character secret links</li>
                    <li>Passwords hashed with bcrypt — never stored as plain text</li>
                    <li>Atomic download counting — limits can’t be bypassed by parallel clicks</li>
                    <li>Automatic cleanup of expired files</li>
                </ul>
            </section>
        </aside>
    </div>
@endsection
