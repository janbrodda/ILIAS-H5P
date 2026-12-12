# ILIAS-11-Portierung

Stand: 27.10.2026. Branch `release_11`, abgezweigt von `release_10` bei
Commit **`3df16ee6`**. Die 10er-Linie samt historischen Branches und 120
Upstream-Tags wurde vor Beginn nach Codeberg gepusht (das Repository ist inzwischen auf GitHub umgezogen).

Plugin-Metadaten: **8.0.0-dev**, ILIAS **11.0–11.999**, PHP **>=8.3 <8.5**.
Keine Produktionsfreigabe. Der 10er-Stand und seine Testdaten wurden für diese
Portierung nicht überschrieben.

## Quellen für den Vergleich

- Maßgeblich für die Laufzeitprüfung: Code im per Digest festgelegten
  `srsolutions/ilias`-Image mit ILIAS **11.5.0**.
- Ergänzend der vorhandene lokale Checkout `C:\dev\projects\ILIAS`, nachdem
  der Benutzer ihn auf `release_11` umgestellt hat: Commit **`85b3c366fb9`**.
  Dort wurden InputData-, Cron- und JobManager-Verträge verglichen; der Checkout
  wurde nicht verändert oder als Laufzeitumgebung benutzt.
- Die ältere GitHub-Branchanalyse in `ILIAS-10-11-COMPATIBILITY.md` beschreibt
  einen anderen Quellstand und ersetzt nicht die konkreten 11.5-Laufzeittests.

## Notwendige Codeanpassungen gegenüber `release_10`

### Editor-InputData

Die Klasse `ILIAS\UI\Implementation\Component\Input\InputData` ist im geprüften
ILIAS 11 nicht mehr vorhanden. `H5PEditor::withInput()` verwendet jetzt den
öffentlichen Vertrag `ILIAS\UI\Component\Input\InputData`. Der bisherige Import
führte bereits beim Artefakt-Build zu einem fatalen Vererbungs-/Typfehler.

### Neue Cron-API

Alle fünf Jobs sowie deren Factory wurden auf die tatsächliche 11er-API umgestellt:

| ILIAS 10 | ILIAS 11 |
| --- | --- |
| `ilCronJob` | `ILIAS\Cron\CronJob` |
| `ilCronJobResult` | `ILIAS\Cron\Job\JobResult` |
| `ilCronManager` | `ILIAS\Cron\Job\JobManager` |
| `ILIAS\Cron\Schedule\CronJobScheduleType` | `ILIAS\Cron\Job\Schedule\JobScheduleType` |
| `SCHEDULE_TYPE_DAILY` / `SCHEDULE_TYPE_WEEKLY` | `DAILY` / `WEEKLY` |

Der Test-Bootstrap verwendet nun `ILIAS\Cron\CLI\StartUp` statt `ilCronStartUp`.
Es werden keine globalen Klassen-Aliase als Umgehung eingeführt.
`H5PCron` ist weiterhin ein separates Plugin und wurde nicht mitportiert; eine
passende externe CronHook-Anbindung ist gesondert zu prüfen.

### PHP 8.4 und Metadaten

Implizit nullable Parameter im eigenen Plugin-Code sind ausdrücklich nullable
deklariert, etwa `?string` und `?IContentUserData`. Das vermeidet die unter PHP 8.4
nachgestellten Deprecation-Ausgaben in Controllern, UI-Komponenten und Interfaces.
ILIAS-/PHP-Grenzen und Lockfile sind auf die 11er-Linie angepasst. H5P-Core 1.28
und H5P-Editor 1.25 bleiben unverändert; keine neue Datenbankmigration erforderlich.

## Ausgeführte Prüfungen

| Umgebung | Ergebnis |
| --- | --- |
| ILIAS 11.5.0 / PHP **8.4.27** / MariaDB 10.11.19 | **190 Assertions erfolgreich** |
| ILIAS 11.5.0 / PHP **8.3.36** / MariaDB 10.11.19 | Derselbe Integrationstest erfolgreich |

Die Assertions sind Klassenlade-, Syntax- und Funktionsprüfungen, nicht 190
unabhängige Testfälle. Reproduzierbar über [dev/ilias11](../dev/ilias11/README.md).

- Neuinstallation, Aktivierung, CLI-Bootstrap und Artefakt-Build.
- Syntax von 168 Plugin-/Vendor-PHP-Dateien sowie Laden der klassischen und
  aller PSR-4-Plugin-Klassen/Interfaces/Traits.
- Alle fünf Cronjobs mit neuen Basisklassen, Enum-Werten und Zeitplanlogik;
  unbekannte Job-ID wird abgelehnt. Keine automatische Job-Ausführung.
- Reflection-Prüfung des neuen öffentlichen Editor-InputData-Vertrags.
- Import einer lokalen H5P-Minimalfixture, Unicode-Titel und korrekte Objekt-ID.
- H5P-Export, XML-Export/-Reimport mit Mapping, Kopieren samt Content-Dateien.
- Fehlende bzw. ungültige Import-Zielzuordnungen werden abgelehnt.

Zusätzlich im Browser auf PHP 8.4 geprüft:

- Login, Plugin-Installation und Aktivierung über Administration > Plugins.
- Repository-Objekt über die tatsächliche Oberfläche angelegt und nach dem
  Speichern korrekt zu den Objekteinstellungen weitergeleitet.
- Inhalt im H5P-Editor erstellt, mit Unicode-Titel gespeichert, erneut geöffnet
  und bearbeitet. Damit wird der `withInput()`-Vertrag auch praktisch durchlaufen.
- DIV- und Iframe-Inhalt abgespielt und beantwortet: jeweils HTTP-Ergebnisfluss
  und persistierter Score **1/1** in der Datenbank bestätigt.
- Authentifizierter H5P-Download: HTTP 200, `application/zip`, Attachment und
  ZIP-Signatur geprüft.

## Bekannte Core-/Image-Befunde

Die verbleibenden beobachteten Warnungen stammen nicht aus dem Plugin-Code:

- Artefakt-Build unter PHP 8.4: implizit nullable Parameter in
  `components/ILIAS/Mail/tests/ilMailTemplatePlaceholderToEmptyResolverTest.php`.
- Plugin-Sprach-Setup auch unter PHP 8.3: dynamische Property im Core unter
  `components/ILIAS/Language/classes/Setup/class.ilPluginLanguageUpdatedObjective.php`.
- Browser: Core-Button-Renderer fordert `assets/js/moment-with-locales.min.js`
  an, die Datei fehlt im Image (HTTP 404). Die Registrierung ist direkt in
  `components/ILIAS/UI/src/Implementation/Component/Button/Renderer.php` vorhanden.
  Die geprüften H5P-Workflows funktionieren trotzdem. Keine stillen Änderungen
  an Core-/Image-Dateien als Workaround vorgenommen.

## Upgrade und verbleibende Prüfgrenzen

Das Upgrade **ILIAS 10.12 → 11.5** wurde inzwischen mit konsistentem DB-/Datei-
Snapshot, Weiterbearbeitung und separater Rücksicherung erfolgreich geprüft:
[Upgrade-Ergebnisbericht](ILIAS-10-11-UPGRADE-RESULTS.md).

Weiterhin offen:

- Reale umfangreiche Quiz-/Medienbibliotheken und Library-Upgrades/Hub.
- Vollständige Teilnehmer-/Berechtigungs- und Negativtestmatrix, Cron-Ausführung,
  große Uploads, Skins, Unterverzeichnis-URLs und CSP.
- Externe Plugins `H5PCron` und `H5PPageComponent` sowie die alte PHPUnit-Suite.

Die 11er-Änderungen werden separat auf `release_11` versioniert; der
veröffentlichte ILIAS-10-Commit bleibt davon unverändert. Maßgeblich für den
Veröffentlichungsstand ist die Git-Historie.
Die PHP-8.4-Testumgebung läuft auf Port 8111; die zusätzliche PHP-8.3-Matrix wurde
nach den Tests gestoppt, ihre Daten/Volumes bleiben erhalten.
