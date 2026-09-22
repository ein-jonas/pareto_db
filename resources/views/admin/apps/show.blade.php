@extends('layout')

@section('title', $app->name.' · Datahort')

@section('content')
    <nav class="breadcrumbs" aria-label="Brotkrümelnavigation">
        <a href="{{ route('home') }}">Apps</a><span>/</span><span>{{ $app->name }}</span>
    </nav>

    <div class="hero">
        <div>
            <p class="eyebrow">App · {{ $app->slug }}</p>
            <h1>{{ $app->name }}</h1>
            <p class="lede">{{ $app->collections->count() }} Collections · {{ $app->files->count() }} zuletzt geladene Dateien</p>
        </div>
        <form method="post" action="{{ route('admin.apps.destroy', $app) }}" onsubmit="return confirm('App samt Collections und Datensätzen wirklich löschen?')">
            @csrf
            @method('DELETE')
            <button class="button button-danger" type="submit">App löschen</button>
        </form>
    </div>

    <div class="dashboard-grid">
        <section class="panel">
            <div class="panel-heading"><h2>Collections</h2></div>
            @forelse ($app->collections as $collection)
                <a class="list-row" href="{{ route('admin.collections.show', [$app, $collection]) }}">
                    <span>
                        <strong>{{ $collection->slug }}</strong>
                        <small>Typ: {{ $collection->type }}</small>
                    </span>
                    <span class="meta">{{ $collection->records_count }} Datensätze</span>
                    <span aria-hidden="true">→</span>
                </a>
            @empty
                <div class="empty-state">
                    <strong>Noch keine Collection.</strong>
                    <p>Collections gruppieren gleichartige Datensätze.</p>
                </div>
            @endforelse
        </section>

        <aside class="panel form-panel">
            <div class="panel-heading"><h2>Neue Collection</h2></div>
            <form method="post" action="{{ route('admin.collections.store', $app) }}">
                @csrf
                <label for="collection-slug">Kurzname</label>
                <input id="collection-slug" name="slug" value="{{ old('slug') }}" required maxlength="100" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="articles">

                <label for="collection-type">Typ</label>
                <input id="collection-type" name="type" value="{{ old('type', 'default') }}" required maxlength="100" pattern="[a-z0-9]+(?:-[a-z0-9]+)*">

                <label for="collection-attributes">Attribute <span>(JSON, optional)</span></label>
                <textarea id="collection-attributes" name="attributes_json" rows="5" placeholder='{"description":"Artikel"}'>{{ old('attributes_json') }}</textarea>

                <button class="button button-primary" type="submit">Collection anlegen</button>
            </form>
        </aside>
    </div>

    <section class="panel section-gap">
        <div class="panel-heading"><h2>Dateien</h2><span class="meta">max. {{ Number::fileSize(config('datahort.max_upload_bytes')) }}</span></div>
        <form class="upload-form" method="post" action="{{ route('admin.files.store', $app) }}" enctype="multipart/form-data">
            @csrf
            <div>
                <label for="file-upload">Datei</label>
                <input id="file-upload" type="file" name="upload" required>
            </div>
            <div>
                <label for="logical-path">Logischer Pfad <span>(optional)</span></label>
                <input id="logical-path" name="logical_path" placeholder="bilder/logo.png">
            </div>
            <button class="button button-primary" type="submit">Hochladen</button>
        </form>
        @forelse ($app->files as $file)
            <div class="list-row file-row">
                <a href="{{ route('api.v1.files.content', $file) }}">
                    <strong>{{ $file->original_name }}</strong><small>{{ $file->logical_path }}</small>
                </a>
                <span class="meta">{{ Number::fileSize($file->size_bytes) }}</span>
                <form method="post" action="{{ route('admin.files.destroy', $file) }}" onsubmit="return confirm('Datei wirklich löschen?')">
                    @csrf
                    @method('DELETE')
                    <button class="icon-button" type="submit" aria-label="{{ $file->original_name }} löschen">×</button>
                </form>
            </div>
        @empty
            <div class="empty-state"><p>Noch keine Dateien gespeichert.</p></div>
        @endforelse
    </section>
@endsection
