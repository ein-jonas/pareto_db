@extends('layout')

@section('title', 'Apps · Datahort')

@section('content')
    <div class="hero">
        <div>
            <p class="eyebrow">Übersicht</p>
            <h1>Deine Apps</h1>
            <p class="lede">Eine App bündelt Collections, Datensätze und Dateien.</p>
        </div>
        <span class="count">{{ $apps->count() }} {{ $apps->count() === 1 ? 'App' : 'Apps' }}</span>
    </div>

    <div class="dashboard-grid">
        <section class="panel">
            <div class="panel-heading">
                <h2>Vorhandene Apps</h2>
            </div>

            @forelse ($apps as $app)
                <a class="list-row" href="{{ route('admin.apps.show', $app) }}">
                    <span>
                        <strong>{{ $app->name }}</strong>
                        <small>{{ $app->slug }}</small>
                    </span>
                    <span class="meta">{{ $app->collections_count }} Collections · {{ $app->files_count }} Dateien</span>
                    <span aria-hidden="true">→</span>
                </a>
            @empty
                <div class="empty-state">
                    <strong>Noch keine App.</strong>
                    <p>Lege rechts deine erste App an und beginne danach mit einer Collection.</p>
                </div>
            @endforelse
        </section>

        <aside class="panel form-panel">
            <div class="panel-heading">
                <h2>Neue App</h2>
            </div>
            <form method="post" action="{{ route('admin.apps.store') }}">
                @csrf
                <label for="app-name">Name</label>
                <input id="app-name" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Meine Notizen">

                <label for="app-slug">Kurzname</label>
                <input id="app-slug" name="slug" value="{{ old('slug') }}" required maxlength="100" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="meine-notizen">
                <small>Nur Kleinbuchstaben, Zahlen und Bindestriche.</small>

                <button class="button button-primary" type="submit">App anlegen</button>
            </form>
        </aside>
    </div>
@endsection
