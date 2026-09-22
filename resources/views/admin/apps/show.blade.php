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
            <p class="lede">{{ $app->collections->count() }} Collections · {{ $app->grants->whereNull('revoked_at')->count() ? 'verbunden' : 'nicht verbunden' }}</p>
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

        <aside class="panel connection-panel">
            <div class="panel-heading"><h2>Verbindung</h2></div>
            @forelse ($app->grants as $grant)
                <div class="connection-summary">
                    <span class="status-pill {{ $grant->revoked_at ? 'status-revoked' : '' }}">
                        {{ $grant->revoked_at ? 'Widerrufen' : 'Aktiv' }}
                    </span>
                    <small>{{ match ($grant->access_mode->value) {
                        'app_token' => 'App-Token',
                        'api_key' => 'API-Key',
                        'public' => 'Öffentlich',
                    } }}</small>
                </div>

                <div class="storage-usage">
                    <div class="storage-usage-heading">
                        <strong>Speicherverbrauch</strong>
                        <span>
                            {{ Number::fileSize($storageUsedBytes) }}
                            @if ($grant->max_storage_bytes)
                                von {{ Number::fileSize($grant->max_storage_bytes) }}
                            @else
                                · kein Limit
                            @endif
                        </span>
                    </div>
                    @if ($grant->max_storage_bytes)
                        <progress value="{{ $storageUsedBytes }}" max="{{ $grant->max_storage_bytes }}">
                            {{ min(100, round($storageUsedBytes / $grant->max_storage_bytes * 100)) }} %
                        </progress>
                    @endif
                </div>

                @if ($grant->revoked_at)
                    <div class="empty-state">
                        <p>Diese Verbindung ist nicht mehr gültig. Öffne den Verbindungsdialog erneut, um einen neuen Zugang einzurichten.</p>
                    </div>
                @else
                    <form method="post" action="{{ route('admin.grants.update', [$app, $grant]) }}">
                        @csrf
                        @method('PATCH')
                        <label for="origin-{{ $grant->id }}">Erlaubte Origin</label>
                        <input id="origin-{{ $grant->id }}" name="origin" value="{{ old('origin', $grant->origins->first()?->origin) }}" required>
                        <small>Nur Anfragen dieser Website werden akzeptiert.</small>

                        <fieldset class="scope-list">
                            <legend>Rechte</legend>
                            @foreach ([
                                'db:read' => 'Daten lesen',
                                'db:write' => 'Daten schreiben',
                                'files:read' => 'Dateien lesen',
                                'files:write' => 'Dateien schreiben',
                            ] as $scope => $label)
                                <label class="scope-option">
                                    <input type="checkbox" name="scopes[]" value="{{ $scope }}" @checked(in_array($scope, old('scopes', $grant->scopes), true))>
                                    <span><strong>{{ $label }}</strong><small>{{ $scope }}</small></span>
                                </label>
                            @endforeach
                        </fieldset>

                        <label for="storage-{{ $grant->id }}">Speicherlimit <span>(MB, optional)</span></label>
                        <input id="storage-{{ $grant->id }}" name="max_storage_mb" type="number" min="0.1" max="1000000" step="0.1" value="{{ old('max_storage_mb', $grant->max_storage_bytes ? round($grant->max_storage_bytes / 1024 / 1024, 1) : '') }}" placeholder="unbegrenzt">

                        <button class="button button-primary" type="submit">Einstellungen speichern</button>
                    </form>
                    <form class="revoke-form" method="post" action="{{ route('admin.grants.destroy', [$app, $grant]) }}" onsubmit="return confirm('Verbindung wirklich widerrufen? Der aktuelle Zugang funktioniert danach sofort nicht mehr.')">
                        @csrf
                        @method('DELETE')
                        <button class="button button-danger" type="submit">Verbindung widerrufen</button>
                    </form>
                @endif
            @empty
                <div class="empty-state">
                    <strong>Noch keine Verbindung.</strong>
                    <p>Die Einstellungen erscheinen hier, sobald sich eine Anwendung über Datahort Connect verbunden hat.</p>
                </div>
            @endforelse
        </aside>
    </div>
@endsection
