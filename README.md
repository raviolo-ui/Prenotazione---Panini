# Prenotazione Panini · Don Bosco San Donà

Web app per prenotare i panini del bar della scuola e ritirarli alla ricreazione.
Laravel 12, Tailwind CSS v4, Alpine.js. Funziona da computer e da telefono, e si può installare sul telefono come app (PWA).

## Cosa fa

**Studenti** (account Google `@donboscosandona.it`)
- Accesso solo con l'account della scuola: un Gmail personale porta alla schermata "Account non della scuola".
- Listino con filtri per categoria, offerta del giorno (menù con scelta della bibita), carrello e nota per il bar.
- Conto alla rovescia fino alla chiusura delle prenotazioni (10:00 di default).
- "I miei ordini": numero d'ordine da dire al banco, stato (da ritirare / consegnato), annullamento entro l'orario di chiusura.

**Bar** (email elencate in `PANINI_BAR_EMAILS`)
- Ordini di oggi: numeri della giornata, lista "Da scaldare" per quantità (Fatto → Pronti), freddi e bibite, prenotazioni con ricerca e consegna (con Annulla).
- Si aggiorna da solo ogni 15 secondi. Su telefono ha due schede in basso: Da scaldare e Prenotazioni.
- Stampa del riepilogo.
- Listino: prezzi, foto, etichette, disponibilità, offerta del giorno.
- Storico delle ultime settimane.

## Requisiti

PHP 8.2+ con le estensioni `pdo_sqlite`, `mbstring`, `xml`, `curl`, `zip`, `fileinfo`, `gd`; Composer; Node.js 20+.

Su Ubuntu (WSL):

```bash
sudo apt update
sudo apt install -y php-cli php-sqlite3 php-mbstring php-xml php-curl php-zip php-gd unzip composer
# Node.js LTS
curl -fsSL https://deb.nodesource.com/setup_24.x | sudo -E bash -
sudo apt install -y nodejs
```

## Avvio in locale

```bash
composer install
composer run setup        # crea .env, chiave, database SQLite con dati di prova, link alle foto
npm install
```

Poi, in due terminali:

```bash
php artisan serve         # http://localhost:8000
npm run dev               # Vite con ricarica automatica
```

In locale la pagina di accesso mostra **Modalità sviluppo** con i pulsanti "Come studente" e "Come bar", per provare l'app senza configurare Google. Il database di prova contiene il listino del design, circa 34 ordini di oggi e due settimane di storico.

Per provarla dal telefono sulla stessa rete: `php artisan serve --host=0.0.0.0` e apri l'indirizzo IP del PC. Da WSL può servire inoltrare la porta da Windows.

## Provarla dal telefono con GitHub Codespaces

Su GitHub: **Code → Codespaces → Create codespace** (sul branch giusto). La prima volta ci mette qualche minuto: installa tutto, crea il database di prova e avvia il sito.

Poi nella scheda **Porte** la porta `8000` (Panini) ha un indirizzo tipo `https://<nome>-8000.app.github.dev`: deve essere **Pubblica** (lo script prova a impostarlo da solo; altrimenti clic destro → Visibilità porta → Pubblica). Apri quell'indirizzo dal telefono e aggiungilo alla schermata Home.

Il Codespace si spegne dopo circa 30 minuti senza attività: riaprilo da GitHub e il sito riparte da solo. Con la porta pubblica chiunque abbia l'indirizzo può entrare con i pulsanti di prova, anche come bar: non condividerlo.

## Accesso con Google

1. Google Cloud Console → API e servizi → Credenziali → **Crea ID client OAuth** (applicazione web).
2. URI di reindirizzamento autorizzato: `http://localhost:8000/auth/google/callback` (in produzione l'indirizzo vero).
3. Copia ID e segreto nel file `.env`:

```dotenv
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
```

Il dominio ammesso è `PANINI_DOMAIN` (controllato sull'email restituita da Google). Le email del personale del bar vanno in `PANINI_BAR_EMAILS`, separate da virgola.

## Impostazioni (`.env`)

| Variabile | Default | Significato |
|---|---|---|
| `PANINI_CUTOFF` | `10:00` | Ora di chiusura delle prenotazioni |
| `PANINI_PICKUP` | `11` | Ricreazione del ritiro |
| `PANINI_DOMAIN` | `donboscosandona.it` | Dominio Google ammesso |
| `PANINI_BAR_EMAILS` | `bar@donboscosandona.it` | Account del bar |
| `PANINI_DEV_LOGIN` | `true` in `.env.example` | Pulsanti di accesso di prova (solo con `APP_ENV=local`) |
| `PANINI_IGNORE_CUTOFF` | `true` in `.env.example` | Permette di ordinare a qualsiasi ora e nel weekend: **mettere `false` in produzione** |

## Test

```bash
composer test
```

## Produzione

```bash
APP_ENV=production APP_DEBUG=false PANINI_DEV_LOGIN=false PANINI_IGNORE_CUTOFF=false
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --class=ProductSeeder --force   # solo la prima volta
php artisan storage:link
php artisan optimize
```

Il service worker della PWA si attiva solo in HTTPS.

## Struttura

- `app/Support/Service.php`: orari (giorno di servizio, chiusura, ritiro)
- `app/Support/KitchenSummary.php`: riepilogo per il bar (da scaldare, freddi, numeri)
- `app/Http/Controllers`: accesso, listino, ordini, pannello bar
- `resources/views`: pagine Blade (`menu`, `orders`, `auth`, `bar`)
- `resources/js/app.js`: componenti Alpine (carrello, conto alla rovescia, pannello bar, notifiche, cambio tema)
- `resources/css/app.css`: tema Tailwind (colori chiaro/scuro, font, animazioni)
