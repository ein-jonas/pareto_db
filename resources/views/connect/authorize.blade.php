@extends('layout')

@section('title', $connectRequest->app_name.' verbinden · Datahort')

@section('content')
    <div class="connect-shell">
        <section class="panel connect-card">
            <div class="connect-intro">
                <p class="eyebrow">Neue Verbindung</p>
                <h1>{{ $connectRequest->app_name }} verbinden?</h1>
                <p class="lede">
                    Die Anwendung möchte einen eigenen, widerrufbaren Datenbereich in Datahort einrichten.
                    Dein Passwort wird nicht weitergegeben.
                </p>
            </div>

            <dl class="connection-facts">
                <div><dt>Anwendung</dt><dd>{{ $connectRequest->app_name }}</dd></div>
                <div><dt>Adresse</dt><dd>{{ $connectRequest->app_url }}</dd></div>
            </dl>

            <form method="post" action="{{ route('connect.approve', $connectRequest) }}" class="connect-form">
                @csrf

                <fieldset>
                    <legend>Freigegebene Rechte</legend>
                    @foreach ($connectRequest->requested_scopes as $scope)
                        <label class="scope-option">
                            <input type="checkbox" name="scopes[]" value="{{ $scope }}" checked>
                            <span>
                                <strong>{{ match ($scope) {
                                    'db:read' => 'Daten lesen',
                                    'db:write' => 'Daten schreiben',
                                    'files:read' => 'Dateien lesen',
                                    'files:write' => 'Dateien schreiben',
                                    default => $scope,
                                } }}</strong>
                                <small>{{ $scope }}</small>
                            </span>
                        </label>
                    @endforeach
                </fieldset>

                <label for="access-mode">Zugangsart</label>
                <select id="access-mode" name="access_mode">
                    <option value="app_token">App-Token (empfohlen)</option>
                    <option value="api_key">API-Key</option>
                    <option value="public">Öffentlich, nur ohne Geheimnis</option>
                </select>

                <label for="max-storage">Speicherlimit in MB <span>(optional)</span></label>
                <input id="max-storage" type="number" min="0.1" step="0.1" name="max_storage_mb" placeholder="z. B. 100">

                <div class="connect-actions">
                    <button class="button button-quiet" type="submit" name="decision" value="deny">Ablehnen</button>
                    <button class="button button-primary" type="submit" name="decision" value="approve">Freigeben und verbinden</button>
                </div>
            </form>
        </section>
    </div>
@endsection
