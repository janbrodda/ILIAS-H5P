# Isolierter Upgrade-/Rollback-Test ILIAS 10 → 11

Nur synthetische lokale Testdaten, **niemals Produktion**. Alle Datenbanken,
Volumes und Container gehören zum eigenen Projekt `ilias-h5p-upgrade10`.
Die bekannten Passwörter gelten nur für diesen Test. Datenbankports bleiben
intern; die Webports sind ausschließlich an `127.0.0.1` gebunden.

## Prüfstände

- Quelle und Rücksicherung: ILIAS **10.12.0**, PHP **8.3.36**, H5P **7.0.0-dev**
  aus Commit `3df16ee630f2636cde703fcbe9f770aaadcb3e7c`.
- Ziel: ILIAS **11.5.0**, PHP **8.4.27**, H5P **8.0.0-dev** aus dem aktuellen
  `release_11`-Arbeitsbaum.
- MariaDB **10.11.19**, alle Images per Digest in `compose.yaml` festgelegt.

Die Quelle übernimmt ausschließlich den festgeschriebenen 10er-Commit per
`git archive`, nicht den aktuellen 11er-Code. Die bestehenden Entwicklungs-
umgebungen auf 8100/8111 sowie die 9→10-Prüfung auf 8110 bleiben unverändert.

## Durchführung auf frischen Test-Volumes

Vom Repository-Root in PowerShell, Docker muss laufen:

```powershell
.\dev\upgrade10\prepare-source.ps1
```

Erzeugt eine neue ILIAS-10-Quelle, installiert/aktiviert den 10er-Fork und legt
zwei Inhalte mit eigener Minimalbibliothek, Bilddateien und Unicode-Titeln an.
Der zweite Inhalt verwendet Iframe-Einbettung und enthält einen gespeicherten
Bearbeitungsstand 7.

http://localhost:8120 öffnen, Login `root` / `local-upgrade11-admin-only`.
Das ausgegebene Objekt öffnen (im geprüften Lauf `ref_id=86`). Nur den ersten
DIV-Inhalt mit `Complete upgrade fixture` beantworten; sein Ergebnis muss 1/1
sein. Den Iframe-Inhalt nicht beantworten. Danach den Browser-Tab verlassen,
damit Autosave den einzufrierenden Zustand nicht verändert.

```powershell
docker compose -f dev/upgrade10/compose.yaml exec -T --user www-data ilias10 php /tmp/check-upgrade.php snapshot
.\dev\upgrade10\copy-snapshot.ps1
.\dev\upgrade10\upgrade.ps1
```

`snapshot` setzt "nur einmal lösen", erzeugt originale 10er-XML-/H5P-Exporte und
schreibt `manifest10.json` ins Backup-Volume. Der gemeinsame Prüfcode liegt unter
`dev/upgrade9/check.php`; `H5P_UPGRADE_SOURCE_MAJOR=10` wählt explizit den 10→11-
Pfad und den geschützten Testclient `h5pupgrade11` aus. Ohne diese Variable bleibt
der ursprüngliche 9→10-Modus erhalten.

`copy-snapshot.ps1` stoppt die Quell-Webanwendung, sichert die komplette
Datenbank per transaktionalem Dump und beide Datenverzeichnisse per Tar. Es
stellt ausschließlich in eine **leere**, separate Zieldatenbank und eigene
Datei-Volumes wieder her. Bestehende Zieldatenbanken werden nicht überschrieben.
Quelle und Ziel verwenden beide bereits `/var/www/html/public/data`.

`upgrade.ps1` kopiert den aktuellen 11er-Fork nur ins Ziel, baut Autoloading und
ILIAS-Artefakte und führt nacheinander aus:

```sh
php cli/setup.php update -y --no-legacy-plugins
php cli/setup.php update -y --legacy-plugin H5P
```

Danach erfolgt die unveränderte Bestandsprüfung gegen das 10er-Manifest. Erst
nach diesem Nachweis dürfen weitere Schreib-/Browsertests im Ziel erfolgen.

## Weiterbearbeitung und Alt-Exporte

Unter http://localhost:8121 dasselbe Objekt öffnen. Der bereits beantwortete
Inhalt ist wegen der erhaltenen Einstellung "nur einmal lösen" gesperrt. Der
zweite Inhalt muss im Iframe sein Bild und `Restored clicks: 7` anzeigen. Nach
Beantwortung müssen Stand 8 und ein zusätzliches Ergebnis 1/1 gespeichert sein.

```powershell
docker compose -f dev/upgrade10/compose.yaml exec -T --user www-data ilias11 php /tmp/check-upgrade.php post
```

Prüft den Reimport der ursprünglichen 10er-XML-/H5P-Exporte und das Kopieren des
migrierten Objekts. Diese absichtlichen Änderungen verändern natürlich danach
die Tabellen-/Dateiprüfsummen. `verify` bezieht sich auf den unveränderten Stand
unmittelbar nach dem Upgrade, nicht auf bereits weiterbearbeitete Testdaten.

## Rücksicherung

```powershell
.\dev\upgrade10\restore-rollback.ps1
```

Stellt dieselbe 10er-Sicherung in nochmals separate leere Volumes/Datenbank
unter ILIAS 10 mit dem ursprünglichen Plugin-Code wieder her. Kein SQL-Downgrade,
kein Zurückspielen in die bereits migrierte 11er-Datenbank. Prüft erneut alle
Tabellen, Dateien, Alt-Exporte, IDs, Einstellungen und Ergebnis-/Zustandszugriffe.
Im Browser unter http://localhost:8122 muss wieder der ursprüngliche Stand 7
mitsamt Bild vorhanden sein.

## Sicherungen und Lebenszyklus

Im separaten Backup-Volume liegen `manifest10.json`, `seed.json`, `ilias10.sql`,
`web10.tar.gz`, `private10.tar.gz` und `release10-plugin.tar`. Keine Dumps werden
im Git-Repository abgelegt. Die Skripte sind absichtlich keine allgemeine
Reset-Automatik und verweigern das Überschreiben eingefrorener Snapshots bzw.
nichtleerer Ziel-/Rollback-Datenbanken.

Nach der Prüfung sind Quelle und Rücksicherung samt ihren Datenbanken gestoppt;
die aktualisierte Kopie ist auf Port 8121 verfügbar. Vollständig stoppen:

```sh
docker compose -f dev/upgrade10/compose.yaml stop
```

Dies erhält alle Sicherungen und Volumes. Kein `down -v` oder systemweites Prune.
Ergebnis: [Upgradebericht](../../docs/ILIAS-10-11-UPGRADE-RESULTS.md).
