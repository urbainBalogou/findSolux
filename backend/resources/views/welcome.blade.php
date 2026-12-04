@use('App\Support\Price')

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Consultez les adhésions et les packs de services et d’équipe disponibles pour votre garage sur MecaDispo.">
    <title>Offres pour les garages | MecaDispo</title>
    <style>
        :root {
            color-scheme: light;
            --brand: #1565c0;
            --ink: #182536;
            --muted: #4b5b6f;
            --line: #d9e2ee;
            --surface: #fff;
            --background: #f6f7fb;
            font-family: system-ui, sans-serif;
            color: var(--ink);
            background: var(--background);
        }
        * { box-sizing: border-box; }
        body { margin: 0; line-height: 1.5; }
        .container { width: min(100% - 2rem, 66rem); margin-inline: auto; }
        .header { background: var(--surface); border-bottom: 1px solid var(--line); }
        .header .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .75rem 1.5rem;
            padding-block: 1rem;
        }
        .brand { color: var(--brand); font-size: 1.25rem; font-weight: 750; }
        .app-link { color: var(--brand); font-weight: 650; text-underline-offset: .2em; }
        main { padding-block: clamp(2rem, 6vw, 4rem); }
        h1, h2, h3, p { margin: 0; }
        h1 { font-size: clamp(1.85rem, 6vw, 3.25rem); line-height: 1.1; }
        h2 { font-size: 1.35rem; }
        .intro, .description { color: var(--muted); margin-top: .5rem; }
        .offer-group { margin-top: 2.5rem; }
        .offers {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 17rem), 1fr));
            gap: 1rem;
            list-style: none;
            padding: 0;
            margin: 1rem 0 0;
        }
        .offer, .empty {
            padding: 1.25rem;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: .9rem;
        }
        .offer h3 { font-size: 1.05rem; overflow-wrap: anywhere; }
        .price { margin-top: .4rem; font-size: 1.4rem; font-weight: 750; color: var(--brand); }
        dl { display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; margin: 1rem 0 0; }
        dt { color: var(--muted); font-size: .85rem; }
        dd { margin: 0; font-weight: 550; }
        .empty { margin-top: 2rem; color: var(--muted); }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <span class="brand">MecaDispo</span>
            @if ($downloadUrl)
                <a class="app-link" href="{{ $downloadUrl }}">Télécharger l’application</a>
            @endif
        </div>
    </header>

    <main class="container">
        <h1>Offres pour les garages</h1>
        <p class="intro">Les offres s’achètent depuis votre portefeuille dans l’application MecaDispo.</p>

        @forelse ($offerGroups as $offers)
            @php($type = $offers->first()->type)
            <section class="offer-group" aria-labelledby="offers-{{ $type->value }}">
                <h2 id="offers-{{ $type->value }}">{{ $type->label() }}</h2>
                <p class="description">{{ $type->description() }}</p>
                <ul class="offers" role="list">
                    @foreach ($offers as $offer)
                        <li class="offer">
                            <h3>{{ $offer->name }}</h3>
                            <p class="price">{{ Price::format($offer->price_xof) }}</p>
                            <dl>
                                <div>
                                    <dt>Durée</dt>
                                    <dd>{{ $offer->durationLabel() }}</dd>
                                </div>
                                @if ($type->requiresQuantity())
                                    <div>
                                        <dt>Quantité</dt>
                                        <dd>{{ $offer->quantity }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="empty">Aucune offre disponible pour le moment.</p>
        @endforelse
    </main>
</body>
</html>
