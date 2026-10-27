# ILIAS-11-Entwicklung

Nur lokale, isolierte Testdaten verwenden. **Keine Produktionsfreigabe.**
Ausführung aus dem Branch `release_11`; ältere Anleitungen unter `dev/ilias10`
und `dev/upgrade9` gehören zum Branch `release_10`. Den 11er-Code nicht in die
bisherigen 10er-Container kopieren.

## PHP 8.4 als Standard

```powershell
.\dev\ilias11\prepare.ps1
```

Eigenes Compose-Projekt `ilias-h5p-11`, eigene Volumes/Datenbank und nur lokaler
Port http://localhost:8111. Login: `root` / `local-h5p11-admin-only`.
Die bekannten Passwörter sind ausschließlich für diese Testumgebung gedacht.
Die Datenbank veröffentlicht keinen Host-Port.

Die Konfiguration verwendet per Digest festgelegte Images: ILIAS **11.5.0** /
PHP **8.4.27**, MariaDB **10.11.19**. Die Quelle liegt in einem Volume am
übergeordneten RepositoryObject-Slot. Dadurch existiert beim ersten Baseline-
Setup kein leeres `H5P`-Verzeichnis, das ILIAS fälschlich als Plugin erkennen würde.
Windows-Bind-Mounts sind nicht erforderlich.

`prepare.ps1` kopiert eine explizite Auswahl aus dem Arbeitsbaum und baut
Autoloading sowie statische ILIAS-Artefakte. Danach läuft das Plugin-CLI-Update.
Beim ersten Start H5P in Administration > Plugins installieren und aktivieren.
Das ist im ausgeführten Testsatz bereits erfolgt. Nach Quellcodeänderungen oder
Container-Neuerzeugung `prepare.ps1` erneut ausführen. Die Quellcodekopie entfernt
keine inzwischen lokal gelöschten Dateien aus dem Container.

Für die reine automatisierte Erstinstallation im isolierten Testsystem gibt es
alternativ `install.php` (je Aktion ein eigener CLI-Prozess):

```powershell
docker compose -f dev/ilias11/compose.yaml cp dev/ilias11/install.php ilias:/tmp/h5p11-install.php
docker compose -f dev/ilias11/compose.yaml exec -T --user www-data ilias php /tmp/h5p11-install.php install
docker compose -f dev/ilias11/compose.yaml exec -T --user www-data ilias php /tmp/h5p11-install.php activate
```

## Integrationstest

Der gemeinsame Smoke-Test liegt aus historischen Gründen unter `dev/ilias10`;
sein CLI-Bootstrap und die zusätzlichen Assertions unterstützen nun ILIAS 11.

```powershell
docker compose -f dev/ilias11/compose.yaml cp dev/ilias10/smoke.php ilias:/tmp/h5p-smoke.php
docker compose -f dev/ilias11/compose.yaml exec -T --user www-data ilias php /tmp/h5p-smoke.php
```

Unter ILIAS 11 werden **190 Assertions** ausgeführt, einschließlich Klassenladen,
Syntax, Import, XML-Roundtrip, Kopieren und neuer Cron-/InputData-Verträge.
Die Testbibliothek ist eine selbst erzeugte Minimalfixture. Jeder Lauf erzeugt
neue Testobjekte, die für Browserprüfungen bestehen bleiben. Cronjobs werden
erzeugt und ihre Zeitplanlogik geprüft, aber nicht automatisch ausgeführt.

## Separate PHP-8.3-Matrix

```powershell
.\dev\ilias11\test-php83.ps1
```

Verwendet ein separat per Digest festgelegtes ILIAS-11-/PHP-8.3-Image und ein
eigenes Projekt `ilias-h5p-11-php83` auf Port 8113. Das Skript bereitet den Stack
vor, installiert/aktiviert das Plugin und führt denselben Integrationstest aus.
Die temporären `H5P_*`-Umgebungsvariablen werden anschließend zurückgesetzt.
PHP 8.4 und dessen Datenbank/Volumes bleiben dabei unverändert.

## Stoppen ohne Löschen

```sh
docker compose -f dev/ilias11/compose.yaml stop
docker compose -p ilias-h5p-11-php83 -f dev/ilias11/compose.yaml stop
```

Beide Befehle erhalten die Testdaten. Kein `down -v` oder systemweites Prune.
Ergebnisse und bekannte Core-/Image-Warnungen:
[Portierungsbericht](../../docs/ILIAS-11-PORTING-RESULTS.md).

Der separate Upgrade-/Rollback-Test mit dem festgeschriebenen ILIAS-10-Fork ist
unter [dev/upgrade10](../upgrade10/README.md) dokumentiert. Er verwendet eigene
Datenbanken und Volumes und überschreibt diese Neuinstallations-Testumgebung nicht.
