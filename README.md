# MG10 – Klassenunterlagen

PHP-App für die Klasse MG10 (Mediengestalter Bild und Ton, 1. Ausbildungsjahr): Lernfelder mit Arbeitsblättern
(je Blatt eine leere Fassung und höchstens eine Lösung), Stundenplan (Blockplan EMT 2026/27, Block A) und Upload mit
Dublettenprüfung und Freigabe durch den Admin. Klassenarbeiten gehören nicht hinein.

## Aufbau
- **Konten**: Registrierung nur mit Einladungscode. Das erste Konto nutzt den Start-Code (Secret `EINLADUNGSCODE`) und wird Admin. Danach erstellt der Admin unter Admin > Einladungen einmalige Codes.
- **Lernfelder**: Startseite mit allen Fächern und Suche. Je Blatt die Knöpfe „Leer“ und „Lösung“; fehlt etwas, führt der Knopf direkt zum Upload.
- **Stundenplan**: aktuelle bzw. nächste Schulwoche, Wochenplan (Untis), alle Blockwochen.
- **Upload**: PDF, JPG oder PNG bis 6 MB. Gleiche Dateien (SHA-256) werden sofort abgewiesen. Lösungen nur, wenn das Blatt noch keine hat, und nur mit Bestätigung „gut lesbar“.
- **Admin**: Eingang mit Ansehen, Freigeben (als neues Blatt, leere Fassung oder Lösung), Ablehnen und ZIP-Download; optionaler KI-Vorschlag (OpenAI, Secret `OPENAI_API_KEY`, Modell gpt-5-mini); Einladungen; Konten; Fächer (Namen und Zuordnung der Lernfelder änderbar); Grundbestand einspielen.

## Technik
PHP 8.1+ mit pdo_sqlite, fileinfo, curl (für die KI), zip (für den ZIP-Download). Kein Framework, kein Build.
Daten in `api/data/` (SQLite, freigegebene Blätter, Eingang), per `.htaccess` gesperrt. Dateien laufen nur über `datei.php` mit Login.

```
index.php        Seiten und Aktionen          lib/app.php      Datenbank, Anmeldung, Hilfen
datei.php        Dateien ausliefern           lib/admin.php    Admin-Aktionen
views/           HTML der Seiten              lib/upload.php   Upload prüfen
assets/          CSS, JS, Icons               lib/ki.php       KI-Vorschlag (OpenAI)
bestand/         Grundbestand (24 Blätter)    lib/bestand.php  Liste des Grundbestands
```

## Deploy
Push auf `main` → `.github/workflows/deploy.yml` erzeugt `config.php` aus den Secrets und lädt per SFTP nach
`/public/mg10` (https://stonebreaker-photography.com/mg10). `api/data/` wird nie überschrieben.

Secrets: `SFTP_HOST`, `SFTP_USER`, `SFTP_PASSWORD`, `EINLADUNGSCODE`, optional `OPENAI_API_KEY`.

Nach dem ersten Deploy prüfen, dass `https://stonebreaker-photography.com/mg10/api/data/mg10.sqlite` „403 Forbidden“ zeigt.

## Lokal
```
cp config.sample.php config.php
php -S localhost:8000
```
