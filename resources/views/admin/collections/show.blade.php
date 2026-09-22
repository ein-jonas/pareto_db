@extends('layout')

@section('title', $collection->slug.' · Datahort')

@section('content')
    <nav class="breadcrumbs" aria-label="Brotkrümelnavigation">
        <a href="{{ route('home') }}">Apps</a><span>/</span>
        <a href="{{ route('admin.apps.show', $app) }}">{{ $app->name }}</a><span>/</span>
        <span>{{ $collection->slug }}</span>
    </nav>

    <div class="hero">
        <div>
            <p class="eyebrow">Collection · {{ $collection->type }}</p>
            <h1>{{ $collection->slug }}</h1>
            <p class="lede">Datensätze in dieser Collection verwalten.</p>
        </div>
        <form method="post" action="{{ route('admin.collections.destroy', [$app, $collection]) }}" onsubmit="return confirm('Collection samt Datensätzen wirklich löschen?')">
            @csrf
            @method('DELETE')
            <button class="button button-danger" type="submit">Collection löschen</button>
        </form>
    </div>

    <div class="dashboard-grid records-layout">
        <section class="panel">
            <div class="panel-heading"><h2>Datensätze</h2><span class="meta">{{ $records->total() }} gesamt</span></div>
            @forelse ($records as $record)
                <details class="record-card">
                    <summary>
                        <span>
                            <strong>{{ $record->slug ?: 'Ohne Kurzname' }}</strong>
                            <small>{{ $record->type }} · {{ $record->visibility->value }}</small>
                        </span>
                        <span class="meta">{{ $record->updated_at->diffForHumans() }}</span>
                    </summary>
                    <form method="post" action="{{ route('admin.records.update', $record) }}" class="record-form">
                        @csrf
                        @method('PATCH')
                        <div class="field-row">
                            <div>
                                <label for="type-{{ $record->id }}">Typ</label>
                                <input id="type-{{ $record->id }}" name="type" value="{{ $record->type }}" required>
                            </div>
                            <div>
                                <label for="slug-{{ $record->id }}">Kurzname</label>
                                <input id="slug-{{ $record->id }}" name="slug" value="{{ $record->slug }}">
                            </div>
                            <div>
                                <label for="visibility-{{ $record->id }}">Sichtbarkeit</label>
                                <select id="visibility-{{ $record->id }}" name="visibility">
                                    @foreach (App\Visibility::cases() as $visibility)
                                        <option value="{{ $visibility->value }}" @selected($record->visibility === $visibility)>{{ $visibility->value }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <label for="attributes-{{ $record->id }}">Attribute</label>
                        <textarea id="attributes-{{ $record->id }}" name="attributes_json" rows="7">{{ json_encode($record->attributes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</textarea>
                        <div class="actions">
                            <button class="button button-primary" type="submit">Speichern</button>
                        </div>
                    </form>
                    <form method="post" action="{{ route('admin.records.destroy', $record) }}" class="delete-record" onsubmit="return confirm('Datensatz wirklich löschen?')">
                        @csrf
                        @method('DELETE')
                        <button class="button button-danger" type="submit">Datensatz löschen</button>
                    </form>
                </details>
            @empty
                <div class="empty-state"><strong>Noch keine Datensätze.</strong><p>Lege rechts den ersten an.</p></div>
            @endforelse

            @if ($records->hasPages())
                <div class="pagination">
                    @if ($records->onFirstPage()) <span>← Zurück</span> @else <a href="{{ $records->previousPageUrl() }}">← Zurück</a> @endif
                    <span>Seite {{ $records->currentPage() }} von {{ $records->lastPage() }}</span>
                    @if ($records->hasMorePages()) <a href="{{ $records->nextPageUrl() }}">Weiter →</a> @else <span>Weiter →</span> @endif
                </div>
            @endif
        </section>

        <aside class="panel form-panel">
            <div class="panel-heading"><h2>Neuer Datensatz</h2></div>
            <form method="post" action="{{ route('admin.records.store', [$app, $collection]) }}">
                @csrf
                <label for="record-type">Typ</label>
                <input id="record-type" name="type" value="{{ old('type', 'item') }}" required maxlength="100" pattern="[a-z0-9]+(?:-[a-z0-9]+)*">

                <label for="record-slug">Kurzname <span>(optional)</span></label>
                <input id="record-slug" name="slug" value="{{ old('slug') }}" maxlength="100" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="mein-eintrag">

                <label for="record-visibility">Sichtbarkeit</label>
                <select id="record-visibility" name="visibility">
                    @foreach (App\Visibility::cases() as $visibility)
                        <option value="{{ $visibility->value }}" @selected(old('visibility', 'private') === $visibility->value)>{{ $visibility->value }}</option>
                    @endforeach
                </select>

                <label for="record-attributes">Attribute <span>(JSON)</span></label>
                <textarea id="record-attributes" name="attributes_json" rows="10" placeholder='{"title":"Erster Eintrag"}'>{{ old('attributes_json', '{}') }}</textarea>

                <button class="button button-primary" type="submit">Datensatz anlegen</button>
            </form>
        </aside>
    </div>
@endsection
