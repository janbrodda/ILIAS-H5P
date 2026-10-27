# Upgradeprüfung ILIAS 9 → 10

**Nur für isolierte lokale Tests, niemals mit produktiven Daten ausführen.**
Compose-Projekt `ilias-h5p-upgrade9`, eigene Datenbanken und Volumes. Die
bekannten Entwicklungspasswörter gelten nur hier. Keine Datenbank veröffentlicht
einen Host-Port; Webports sind ausschließlich an `127.0.0.1` gebunden.

## Geprüfter Stand

- Quelle: ILIAS 9.24.0 / PHP 8.2.35, unverändertes Upstream-H5P 6.5.1,
  Commit `b0b70ed6c0e7c84b38f6c2b0fe56f7b86b9e9176`.
- Ziel: ILIAS 10.12.0 / PHP 8.3.36, Fork-Entwicklungsstand 7.0.0-dev.
- MariaDB 10.11.19, alle Images in `compose.yaml` per Digest festgelegt.
- Ergebnisbericht: [docs/ILIAS-9-UPGRADE-RESULTS.md](../../docs/ILIAS-9-UPGRADE-RESULTS.md).

Der Testbestand ist synthetisch: eine minimale eigene H5P-Bibliothek, zwei
Inhalte (DIV/Iframe) mit Bilddateien, Unicode-Titel, Nutzereinstellungen,
Ergebnis und gespeicherter Bearbeitungsstand. Er ersetzt keine Prüfung einer
konkreten produktiven Installation mit deren Bibliotheken und weiteren Plugins.

## Ablauf auf einem frischen Testbestand

Vom Repository-Root in PowerShell. Vorher muss der festgehaltene Upstream-Commit
lokal verfügbar und Docker gestartet sein. Die Reihenfolge ist wichtig:

### 1. Quelle mit unverändertem Upstream-Plugin erzeugen

```powershell
.\dev\upgrade9\prepare-source.ps1
```

Das Skript installiert ILIAS 9 ohne H5P und übernimmt danach **ausschließlich**
den festgelegten Upstream-Commit per `git archive`. Es installiert und aktiviert
das Plugin über dessen echte Laufzeit-APIs und erzeugt den Testbestand.
Die Portierungsdateien des aktuellen Arbeitsbaums werden nicht in die Quelle kopiert.

http://localhost:8109 öffnen, Login `root` / `local-upgrade-admin-only`.
Das ausgegebene Repository-Objekt öffnen (im geprüften Lauf `ref_id=85`) und
den DIV-Inhalt mit `Complete upgrade fixture` abschließen. Den Iframe-Inhalt
mit dem vorbereiteten Stand 7 nicht beantworten. Danach den Browser-Tab verlassen,
damit kein Autosave den einzufrierenden Bestand verändert.

```powershell
docker compose -f dev/upgrade9/compose.yaml exec -T --user www-data ilias9 php /tmp/check-upgrade.php snapshot
```

Erzeugt unter `/upgrade-backup`:

- `seed.json`: IDs der Testobjekte/-inhalte.
- `manifest9.json`: SHA256-Prüfsummen der logischen Zeilen sämtlicher
  `rep_robj_xhfp_*`-Tabellen, einschließlich Sequenz-Tabellen, und aller H5P-Dateien.
- Originale ILIAS-9-XML-/H5P-Exporte im privaten Clientverzeichnis.

Die Snapshot-Erstellung setzt außerdem "nur einmal lösen" und verweigert das
Überschreiben eines bereits vorhandenen Manifests.

### 2. Konsistente Sicherung und separate Wiederherstellung

```powershell
.\dev\upgrade9\copy-snapshot.ps1
```

Das Skript stoppt die Quell-Webanwendung, sichert die Datenbank per
`mariadb-dump --single-transaction` und archiviert die **gesamten** Web- und
privaten Datenverzeichnisse. Das ursprüngliche Pluginarchiv bleibt ebenfalls
gesichert. Die Wiederherstellung erfolgt ausschließlich in eine leere Zieldatenbank
und eigene Ziel-Volumes; eine nichtleere Zieldatenbank wird abgelehnt.

Die normale ILIAS-10-Webroot-Umstellung wird dabei berücksichtigt:

- ILIAS 9: `/var/www/html/data`
- ILIAS 10: `/var/www/html/public/data`

Nicht nur das `h5p`-Verzeichnis kopieren: Clientkonfiguration, weitere Clientdaten,
private Dateien und die zugehörige Datenbank müssen zusammenpassen.

### 3. Core- und Plugin-Upgrade, unveränderten Bestand nachweisen

```powershell
.\dev\upgrade9\upgrade.ps1
```

Das Skript kopiert die Fork-Quellen nur ins Ziel, baut Autoloading und statische
ILIAS-Artefakte und führt nacheinander aus:

```sh
php cli/setup.php update -y --no-legacy-plugins
php cli/setup.php update -y --legacy-plugin H5P
```

Anschließend prüft `check.php verify` sämtliche erfassten Plugin-Tabellen,
Dateien, Alt-Exporte, IDs, Einstellungen, Bearbeitungsstand und Ergebniszugriff.
Diese Integritätsprüfung muss **vor** weiteren Browser-/Mutationstests erfolgen.
Eine Markierungsdatei schützt vor versehentlicher Wiederholung des Upgradeskripts.

### 4. Wiederaufnahme und Alt-Export prüfen

http://localhost:8110 öffnen. Der bereits gelöste Inhalt ist wegen der erhaltenen
"nur einmal lösen"-Einstellung gesperrt. Der zweite Inhalt lädt im Iframe sein
Bild und zeigt `Restored clicks: 7`. Nach Abschluss muss ein weiteres Ergebnis
und Bearbeitungsstand 8 in der Zieldatenbank stehen.

```powershell
docker compose -f dev/upgrade9/compose.yaml exec -T --user www-data ilias10 php /tmp/check-upgrade.php post
```

Prüft den Reimport der vom ursprünglichen 9er-Plugin erzeugten XML-/H5P-Exporte
und das Kopieren des aktualisierten Repository-Objekts. Die Originalinhalte werden
nicht gelöscht. Danach ändern sich erwartungsgemäß Tabellen-/Dateiprüfsummen;
`verify` ist kein unveränderlicher Nachtest eines inzwischen bearbeiteten Systems.

### 5. Rücksicherung separat prüfen

```powershell
.\dev\upgrade9\restore-rollback.ps1
```

Stellt denselben gesicherten 9er-Datenbankdump und beide Dateiarchive in nochmals
**separaten** leeren Volumes mit dem ursprünglichen ILIAS-9-Image und Plugin wieder
her. Baut die 9er-Artefakte und prüft gegen dasselbe Manifest. Keine SQL-
Downgrades und keine Wiederverwendung der bereits nach ILIAS 10 migrierten Datenbank.
Browserprüfung optional unter http://localhost:8108; dort muss wieder Stand 7
mit ursprünglichem Ergebnisbestand vorhanden sein.

## Zustand nach dem ausgeführten Test

- Die aktualisierte Kopie läuft unter http://localhost:8110.
- Die 9er-Quelle und die verifizierte 9er-Rücksicherung samt ihren Datenbanken
  sind gestoppt. Sämtliche Volumes und Sicherungen bleiben erhalten.
- Die bisherige Entwicklungsumgebung auf Port 8100 wurde nicht geändert.
- Ein erster fehlgeschlagener 9er-Basisaufbau mit leerem Plugin-Mount hinterließ
  die älteren Volumes `database9`, `web9`, `private9`, `plugin9` (jeweils mit dem
  Compose-Projektpräfix). Für den erfolgreichen Aufbau werden die `*-baseline`-
  Volumes verwendet. Es wurde nichts gelöscht.

```sh
docker compose -f dev/upgrade9/compose.yaml stop
```

Stoppt auch die Zielkopie, ohne Daten zu entfernen. Keine Volumes mit `down -v`
und keine systemweiten Docker-Ressourcen per Prune löschen. Die Skripte sind
absichtlich keine beliebig wiederholbare Zurücksetzautomatik.
