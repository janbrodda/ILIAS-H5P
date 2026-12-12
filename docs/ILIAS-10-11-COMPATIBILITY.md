# ILIAS 10/11: Kompatibilitätsanalyse und Portierungsplan

## Status und Prüfgrenzen

Stand der ursprünglichen Analyse: 27.10.2026, **keine Laufzeitfreigabe**.
Für den inzwischen angelegten Branch `release_11` gilt der separate
[11er-Portierungsbericht](ILIAS-11-PORTING-RESULTS.md). Die folgenden Aussagen
zu Metadaten und offenen 11er-Arbeiten sind der historische Ausgangsstand.
Die ersten Anpassungen und ILIAS-10-Integrationstests sind inzwischen umgesetzt:
siehe [aktueller Portierungsstand](ILIAS-10-PORTING-RESULTS.md).
`plugin.php` ist jetzt für den ILIAS-10-Entwicklungsstand `7.0.0-dev` eingerichtet;
ILIAS 11 ist weiterhin nicht freigegeben. Die folgenden Befunde dokumentieren
den untersuchten Upstream-Ausgangsstand und den ursprünglichen Testplan.
Die folgenden Befunde unterscheiden belegte Anpassungen von offenen Tests.
Eine vollständige Laufzeitbewertung ist erst in installierten ILIAS-Systemen möglich.

Reproduzierbare Quellstände:

| Quelle | Branch | Commit |
| --- | --- | --- |
| srsolutionsag/H5P | release_9 | `b0b70ed6c0e7c84b38f6c2b0fe56f7b86b9e9176` |
| ILIAS-eLearning/ILIAS | release_10 | `58aec208c6b69926989c3633bd8a0ec0d80a2782` |
| ILIAS-eLearning/ILIAS | release_11 | `ba6740f2c568a210680694fe421b3ce229610584` |

Die ILIAS-Commits sind die beim Prüfen abgerufenen Branchstände, keine Aussage
über einen bestimmten stabilen Release-Tag. Für die Testumgebungen konkrete
Release-Tags und Container-Digests festhalten und die Analyse dagegen bestätigen.

## 1. Belegte Anpassungen

### P0: Physisches Datenverzeichnis liegt unter `public/`

`classes/Integration/class.ilH5PContainer.php::getFileStorage()` bildet den
Speicherpfad aus `ILIAS_ABSOLUTE_PATH . '/' . H5P_STORAGE_DIR`.
`H5P_STORAGE_DIR` ist laut `src/IContainer.php` der webrelative Pfad
`ILIAS_WEB_DIR/CLIENT_ID/h5p`.

In beiden geprüften ILIAS-Versionen initialisiert der Core das Web-Dateisystem
hingegen unter `ILIAS_ABSOLUTE_PATH . '/public/' . ILIAS_WEB_DIR . '/' . CLIENT_ID`.
Auch `CLIENT_WEB_DIR` enthält den vollständigen physischen Clientpfad inklusive
`public/`. Der bisherige absolute H5P-Pfad passt deshalb nicht zum Webpfad.

Betroffen sind mindestens die Storage-Erzeugung sowie absolute Pfadbildungen in
`classes/Cron/class.ilH5PDeleteExportsJob.php`. Alle weiteren Dateioperationen,
temporären Dateien und relativen Pfade müssen im Zusammenhang geprüft werden.

**Umsetzung:** Physische Speicherpfade und Browser-URLs trennen; für physische
Clientdaten den Core-Pfad nutzen. Browser-URLs nicht blind mit `public/` versehen.
Bestehende Dateien beim ILIAS-Upgrade erhalten und deren tatsächliche Lage vor
einer Migration prüfen. Kein automatisches Verschieben ohne definierten Upgrade-Test.

### P0: Import-Mapping verwendet veralteten Komponentenschlüssel

`classes/class.ilH5PImporter.php::importXmlRepresentation()` fragt
`getMapping('Services/Container', 'objs', $a_id)` ab und castet direkt zu `int`.
Der Core-Parser beider Zielversionen schreibt die Objektzuordnung dagegen unter
`components/ILIAS/Container`. `ilImportMapping::getMapping()` liefert für einen
fehlenden Schlüssel `null`; daraus macht der vorhandene Cast die Objekt-ID `0`.

**Umsetzung:** Den Zielversions-Schlüssel verwenden und fehlende/ungültige
Zuordnungen explizit ablehnen, bevor Inhalte importiert werden. Mit echten
ILIAS-9-Exporten und neuen 10er-/11er-Exporten testen. Das ist der ILIAS-XML-
Objekt-/Containerimport, nicht nur der separate `.h5p`-Dateiimport.

### P1: UI-Template-Pfad wurde verschoben

`src/UI/Renderer.php::getIliasTemplate()` lädt
`src/UI/templates/default/Input/tpl.context_form.html`.
In beiden Zielversionen liegt das Template unter
`components/ILIAS/UI/src/templates/default/Input/tpl.context_form.html`.

**Umsetzung:** Template-Auflösung anpassen und im tatsächlichen ILIAS-
TemplateFactory-Kontext testen. Der Renderer übernimmt zudem Core-Formular-Markup
manuell (`wrapInFormContext`); nicht nur den Pfad, sondern Label, Fehleranzeige,
Pflichtfeldanzeige und JavaScript-Bindung prüfen.

### P1: Installations- und Asset-Pfade müssen den neuen Webroot berücksichtigen

Die README empfiehlt Installation unter `Customizing/...` im ILIAS-Root.
`ilComponentRepository::PLUGIN_BASE_PATH` liegt in 10/11 physisch unter
`public/Customizing/global/plugins`. Der logische Slot verwendet weiterhin
`Services/Repository/RepositoryObject`; nicht pauschal alle `Services/`-Strings
durch `components/ILIAS/` ersetzen.

`ilH5PPlugin::PLUGIN_DIR` ist ein Browser-relativer Pfad und wird auch für die
H5P-Vendor-Assets benutzt. Er darf nicht einfach zu einem absoluten Dateipfad
umgebaut werden. Template-Zugriffe und URL-Zugriffe einzeln prüfen.

**Umsetzung:** Installationsanleitung auf den physischen Zielpfad ausrichten;
unter Root-URL und Unterverzeichnis-URL testen. Prüfen, dass Editor, H5P-Core,
Content-Bibliotheken, CSS, Medien und Iframes ohne 404/403 ausgeliefert werden.

## 2. Geprüfte Schnittstellen ohne bisher belegten Signaturbruch

Dies ist kein Ersatz für Klassenlade- und Integrationstests.

| Bereich | Statischer Befund | Verbleibende Prüfung |
| --- | --- | --- |
| Plugin-Konstruktor | `ilPlugin` verwendet weiterhin DB, ComponentRepositoryWrite und ID | Plugin-Erkennung, Setup, Aktivierung, CLI-Bootstrap |
| Renderer-Hook | `exchangeUIRendererAfterInitialization(Container): Closure` vorhanden | Decorator installieren, DI-Offsets und Initialisierungsreihenfolge |
| Renderer | `DecoratedRenderer::manipulateRendering(...): ?string` vorhanden | Synchrones/asynchrones Rendering und JS-Reihenfolge |
| Formularfelder | `Group` und `FormInput` existieren weiterhin | Eigene `H5PEditor`-/`Hidden`-Komponenten vollständig laden und validieren |
| Repository-Objekt | `ilObjectPlugin` und `ilObjectPluginGUI` weiterhin vorhanden | Erstellen, Clone-Hooks, Weiterleitungen, Berechtigungsansicht |
| Upload | Die vom Handler implementierten abstrakten Methoden bestehen weiter | Request-Verarbeitung, temporäre Speicherung und Entfernung |
| XML-Export | Exporter-/Importer-Basisklassen weiterhin vorhanden | Schemaauswahl, Pfade, Containerimport, Mapping und Dateikopien |
| Cron | `CronJobScheduleType` wird bereits im Plugin verwendet | Job-Factory, Logging, manueller Lauf und CLI-Kontext |
| Datenhaltung | Globale `ActiveRecord`-Basisklasse weiterhin vorhanden | Alle Modelle laden, SQL-Updates, CRUD und Datumsfelder |
| HTTP-Pfad | `ilUtil::_getHttpPath()` vorhanden, aber deprecated | CLI-Fallback später auf unterstützte API umstellen |

Die eigenen Controller enthalten ältere Workarounds für Erstellung und asynchrone
Requests. Diese nicht vorsorglich entfernen, sondern zuerst mit 10/11 nachstellen.
ILIAS 11 ergänzt in `ilObjectPluginGUI` die Methode `performNextClass`; ihr bloßes
Vorhandensein beweist weder einen Bruch noch die korrekte Weiterleitung im Plugin.

## 3. PHP, H5P und Testinfrastruktur

| Ziel | PHP laut geprüftem Core-Composer-Manifest |
| --- | --- |
| ILIAS 10 | `>=8.2 <8.4` (8.2 und 8.3) |
| ILIAS 11 | `>=8.3 <8.5` (8.3 und 8.4) |

- Das Plugin deklariert noch `php >=7.2`; diese Angabe ersetzt keine Zielmatrix.
- H5P-Core ist auf `1.28`, H5P-Editor auf `1.25` festgelegt; `vendor/` ist mit
  eingecheckt. Zunächst diese Basis prüfen. Ein H5P-Update getrennt behandeln,
  einschließlich Interface-Änderungen und Library-/Content-Migrationen.
- Vorhandene Tests liegen in `test/`, während der Composer-Testnamespace auf
  `tests/` zeigt. Es gibt keine eingerichtete lokale PHPUnit-Testkonfiguration
  und keine PHPUnit-Dev-Abhängigkeit im Plugin-Manifest. Einen passenden
  ILIAS-Bootstrap und eine reproduzierbare Testausführung einrichten.
- `test/H5PKernelFrameworkTest.php` enthält eine alte H5PCore-Initialisierung mit
  leeren Strings. Vor einer Übernahme als Regressionstest mit dem tatsächlichen
  H5P-Konstruktor abgleichen.
- `.gitlab-ci.yml` verwendet noch ein ILIAS-7/PHP-7.4-Review-Image und eine externe
  sr.solutions-Vorlage. Das ist keine für diesen Fork nutzbare 10/11-Testpipeline.
  Eine zur GitHub-Umgebung passende CI (z. B. GitHub Actions) erst nach Klärung verfügbarer Runner
  einrichten; keine funktionierende GitLab-Infrastruktur voraussetzen.

Lokal ausgeführte Basisprüfungen:

- Syntaxprüfung von 147 PHP-Dateien unter `classes/`, `src/`, `sql/`, `test/`:
  erfolgreich mit PHP **8.5.11**. Das prüft keine ILIAS-Vererbung und ist kein
  Test unter den unterstützten PHP-Versionen; `vendor/` ist nicht enthalten.
- `composer --no-plugins --no-scripts validate --no-check-publish`: erfolgreich,
  mit Hinweisen zu den beiden exakten H5P-Versionsbindungen.
- Die lokale Docker-Engine war zunächst nicht erreichbar und wurde anschließend
  vom Benutzer gestartet (Server 29.9.2). Eine isolierte Baseline-Konfiguration
  liegt unter `dev/ilias10/compose.yaml`; `docker compose config --quiet` ist
  erfolgreich. Die Baseline wurde anschließend erfolgreich installiert:
  ILIAS 10.12.0 (DB-Einstellung), PHP 8.3.36, MariaDB 10.11.19. Beide Images
  sind per Digest festgelegt. HTTP 200 mit Loginformular und beide Container-
  Healthchecks bestätigt. Noch kein manueller Login oder Plugin-Integrationstest
  durchgeführt. Der erste Versuch mit `utf8mb4` scheiterte; die erfolgreiche
  Installation verwendet neue Volumes und `utf8`, siehe `dev/ilias10/README.md`.

## 4. Geplante Umsetzung in getrennten Schritten

1. **Basis (erledigt):** Upstream-Historie, Tags, historische Branches und
   Entwicklungsbranch `release_10`; Fork-Status und diese Analyse dokumentiert.
2. **ILIAS-10-Testsystem (Baseline erledigt):** ILIAS 10.12.0 mit PHP 8.3
   (gemeinsame Zielversion) und isolierter Datenbank/Volumes eingerichtet. Keine
   produktive DB angebunden. Baseline-Setup erfolgreich; Plugin-Bootstrap und
   Klassenladen bleiben Teil der folgenden Portierung.
3. **10er-Portierung:** Storage/Webroot, Import-Mapping und Templates korrigieren;
   dazu gezielte Regressionstests. Danach UI, Requests, Dateioperationen und
   alle übrigen offenen Schnittstellen anhand realer Fehler abarbeiten.
4. **Upgrade:** Mit anonymisiertem ILIAS-9-Datenbestand und Dateibaum eine
   Wiederherstellung und ein Upgrade testen. Neue SQL-Schritte nur bei belegtem
   Bedarf; Tabellen und Plugin-ID nicht umbenennen.
5. **10er-Freigabe:** Matrix 8.2/8.3 vollständig prüfen, Versionsmetadaten,
   Verantwortlichkeit, Installationsanleitung und Changelog aktualisieren.
6. **11er-Portierung:** `release_11` von der getesteten 10er-Basis abzweigen,
   dort die Matrix 8.3/8.4 und dieselben Upgrade-/Regressionstests durchführen.

## 5. Verbindliche Abnahmecheckliste pro Zielversion

- [ ] Neuinstallation per Setup/CLI, Aktivieren und Konfiguration ohne PHP-Fatal.
- [ ] Bestehende Installation aktualisieren, ohne Deinstallation und Datenverlust.
- [ ] Bibliothek aus Hub sowie manuell installieren, aktualisieren und entfernen.
- [ ] Mindestens ein Quiz und ein medienhaltiger Inhalt: erstellen, bearbeiten,
      abspielen, antworten, erneut öffnen; Iframe- und DIV-Einbettung testen.
- [ ] Titel/JSON mit Umlauten und Sonderzeichen speichern und unverändert lesen.
- [ ] Upload/Entfernung temporärer Dateien, Fehlerfälle und Upload-Limits testen.
- [ ] Teilnehmerstatus, Zwischenstand, Ergebnisse und "nur einmal lösen" testen.
- [ ] Ergebnisse als Administrator ansehen, exportieren und löschen.
- [ ] Offline-Objekte, Rollen und unerlaubte direkte AJAX-/Upload-Zugriffe testen.
- [ ] `.h5p`-Import/-Export sowie ILIAS-XML-Objekt-/Containerimport und Kopieren
      einschließlich korrekter neuer Objekt-IDs und Dateizuordnung testen.
- [ ] 9er-Altinhalte/-Bibliotheken/-Ergebnisse nach Upgrade unverändert nutzbar.
- [ ] Root-/Unterverzeichnis-URL, CSS/JS/Medien, Browserkonsole und CSP prüfen.
- [ ] Cronjobs im CLI-Kontext, Cache-Neuaufbau und Dateibereinigung testen.
- [ ] PHP-Fehlerprotokolle auf Fatals, Warnungen und Deprecations prüfen.
- [ ] Backup/Restore und Rollback über zusammengehörigen DB-/Datei-Snapshot testen.

`H5PPageComponent` und `H5PCron` sind separate Repositories. Bei Nutzung eigene
Kompatibilitätsprüfungen vorsehen; ihre Freigabe ist nicht Teil dieser Analyse.

## Quellen im ILIAS-Core

Alle Pfade beziehen sich auf die oben festgehaltenen Commits im Repository
https://github.com/ILIAS-eLearning/ILIAS (per `/blob/<commit>/<pfad>` aufrufbar):

- `composer.json`
- `components/ILIAS/Init/classes/class.ilInitialisation.php`
- `components/ILIAS/Component/classes/class.ilComponentRepository.php`
- `components/ILIAS/Component/classes/class.ilPluginInfo.php`
- `components/ILIAS/Component/classes/class.ilPlugin.php`
- `components/ILIAS/Repository/PluginSlot/class.ilObjectPlugin.php`
- `components/ILIAS/Repository/PluginSlot/class.ilObjectPluginGUI.php`
- `components/ILIAS/Container/Export/class.ilContainerXmlParser.php`
- `components/ILIAS/Export/classes/class.ilImportMapping.php`
- `components/ILIAS/Export/classes/class.ilXmlExporter.php`
- `components/ILIAS/Export/classes/class.ilXmlImporter.php`
- `components/ILIAS/UI/src/templates/default/Input/tpl.context_form.html`
- `components/ILIAS/UI/src/Implementation/Render/DecoratedRenderer.php`
- `components/ILIAS/UI/src/Implementation/Component/Input/Field/Group.php`
- `components/ILIAS/UI/src/Implementation/Component/Input/Field/FormInput.php`
- `components/ILIAS/FileUpload/src/Handler/AbstractCtrlAwareUploadHandler.php`
- `components/ILIAS/Cron/classes/class.ilCronJob.php`
- `components/ILIAS/ActiveRecord/class.ActiveRecord.php`
- `components/ILIAS/Utilities/classes/class.ilUtil.php`
