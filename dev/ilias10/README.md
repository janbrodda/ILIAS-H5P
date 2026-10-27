# Isolierte ILIAS-10-Testumgebung

Nur für lokale Entwicklung, **nicht für Produktion**. Die bekannten Passwörter
in `compose.yaml` gelten ausschließlich für diese wegwerfbare Umgebung.
Der Web-Port ist nur an `127.0.0.1:8100` gebunden. Die Datenbank veröffentlicht
keinen Host-Port. Eigene Compose-Projektkennung, Netzwerk und benannte Volumes
vermeiden Eingriffe in andere lokale Stacks.

Vom Repository-Root:

```powershell
.\dev\ilias10\prepare.ps1
```

Das Skript startet den Stack, kopiert eine explizite Quellcode-Auswahl in den
Container und baut Autoloading sowie ILIAS-Artefakte. Danach aktualisiert es das
Plugin per CLI. Beim ersten Aufbau H5P zusätzlich in Administration > Plugins
installieren und aktivieren. Bei späteren Quellcodeänderungen oder einem neu
erzeugten Container `prepare.ps1` erneut ausführen. Für reine Quellcodekopien
ohne Setup steht `sync-plugin.ps1` bereit. Dabei werden auch entfernte Dateien
nicht automatisch aus dem Container gelöscht.

Das Setup ist erst nach der Meldung `ILIAS installed successfully!` abgeschlossen;
ein laufender Container allein genügt nicht. Danach http://localhost:8100 öffnen.
Benutzer: `root`, initiales Passwort: `local-h5p-admin-only`.
ILIAS kann beim ersten Login eine Passwortänderung verlangen.

## Baseline und Plugin

Das Repository wird **nicht** als Windows-Bind-Mount eingebunden. Die explizit
kopierten Plugin-Dateien liegen im benannten Volume `plugin-source`. Eine
Windows-Dateifreigabe in Docker Desktop ist deshalb nicht erforderlich.
Der Branch enthält nun die ILIAS-10-Entwicklungsmetadaten, aber keine
Produktionsfreigabe. Die ursprüngliche Baseline wurde ohne Plugin installiert.

Für die spätere Portierung per `docker compose cp` nur `classes`, `src`, `vendor`, `templates`, `lang`,
`sql` und die notwendigen Root-Dateien in den Pluginpfad im Container kopieren;
kein `.git` und keine Entwicklungsdateien in den Webroot kopieren.
Pluginpfad: `/var/www/html/public/Customizing/global/plugins/Services/Repository/RepositoryObject/H5P`.
Anschließend Autoloading, Plugin-Setup und Aktivierung gezielt testen.
Eine Containerkopie ist nach Quellcodeänderungen erneut zu aktualisieren.
Autoload-/Setup-Artefakte außerhalb dieses Volumes gehören zum Container und
werden bei Neuerzeugung durch `prepare.ps1` wieder aufgebaut.

## Integrationstest

Nur im hier beschriebenen isolierten Stack und nach Plugin-Aktivierung:

```powershell
docker compose -f dev/ilias10/compose.yaml cp dev/ilias10/smoke.php ilias:/tmp/h5p-smoke.php
docker compose -f dev/ilias10/compose.yaml exec -T --user www-data ilias php /tmp/h5p-smoke.php
```

Der Test erzeugt seine eigene minimale H5P-Bibliothek ohne externe Downloads.
Er prüft Klassenladen, Import, Export, XML-Roundtrip und Kopieren. Er legt bei
jedem Lauf neue Testobjekte an und lässt sie für Browserprüfungen bestehen.
Keinesfalls in einer produktiven ILIAS-Installation ausführen.
Ergebnisse und offene Tests: `docs/ILIAS-10-PORTING-RESULTS.md`.

## Reproduzierbarkeit und Grenzen

Der ausgewählte Image-Tag ist `srsolutions/ilias:10-php8.3-apache`.
Das tatsächlich geladene Image enthält **ILIAS 10.12.0**, bestätigt durch
`settings.ilias_version` in der installierten Datenbank, und **PHP 8.3.36**.
Die Datenbank meldet **MariaDB 10.11.19**. Das beim Aufbau abgerufene
Hersteller-Dockerfile nannte noch 10.11; maßgeblich ist hier das per Digest
festgelegte, tatsächlich geprüfte Image.
Das ILIAS-Image ist auf den heruntergeladenen Digest
`sha256:7614967f38970db4bc3fb89847b924c2b12951199c584c821e0000e2c171bf96`
festgelegt.
MariaDB 10.11 ist bereits auf den heruntergeladenen Digest
`sha256:d769e37960821dfdcf096954f6e7ac89f747e116c1bba98e48edd265dfc7deae`
festgelegt.
Die statische Analyse in `docs/ILIAS-10-11-COMPATIBILITY.md` bezieht sich auf
Branch-Commits und muss gegen diesen konkreten Release-Stand bestätigt werden.

```sh
docker compose -f dev/ilias10/compose.yaml exec ilias php --version
docker compose -f dev/ilias10/compose.yaml stop
```

`stop` erhält die Testdaten. Kein `down -v`, keine Volume-Löschung und kein
systemweites Docker-Prune ohne bewusste Entscheidung zum Verwerfen der Daten.
Eine erfolgreiche Baseline-Installation ist noch kein H5P-Kompatibilitätstest.

Verifiziert am 27.10.2026: Setup-Meldung `ILIAS installed successfully!`, beide
Container gesund, `http://localhost:8100/login.php` liefert HTTP 200 mit
Loginformular. Der Healthcheck prüft den HTTP-Endpunkt, nicht nur den Prozess.
Login und erste H5P-Integrationstests sind inzwischen erfolgreich, siehe Ergebnisbericht.

## Erstaufbau: Datenbankzeichensatz

Der erste Installationsversuch mit MariaDB-Default `utf8mb4` scheiterte beim
ILIAS-Dumpimport mit `Row size too large`. Die Konfiguration verwendet deshalb
`utf8`/`utf8_general_ci`, entsprechend dem Beispiel des Image-Herstellers.
Der erneute Aufbau verwendet die Volumes mit Suffix `-utf8`. Die drei älteren
Volumes `ilias-h5p-10_database`, `ilias-h5p-10_webdata` und
`ilias-h5p-10_iliasdata` des fehlgeschlagenen Versuchs wurden nicht gelöscht.
