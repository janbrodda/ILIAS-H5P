# ILIAS-10-Portierung: Entwicklungsstand

Stand: 27.10.2026, Branch `release_10`, Plugin-Metadaten `7.0.0-dev`.
**Keine Produktionsfreigabe.** Dieser Bericht beschreibt ausschließlich die
10er-Linie. Die inzwischen auf `release_11` umgesetzten Anpassungen stehen im
[separaten 11er-Bericht](ILIAS-11-PORTING-RESULTS.md).

## Implementiert

- Physische H5P-Pfade verwenden `CLIENT_WEB_DIR/h5p`, Browser-URLs behalten den
  webrelativen Datenpfad. Betrifft Storage, Content-Export, XML-Export,
  Deinstallation und Bereinigungsjobs. Keine Dateien automatisch verschoben.
- Sprachdateien werden über den physischen Pluginpfad geprüft, nicht über eine
  Browser-URL. Bibliotheks-Datei-URLs berücksichtigen `ILIAS_HTTP_PATH`.
- Core-Formulartemplates werden mit dem von ILIAS 10 erwarteten relativen
  `components/ILIAS/UI/...`-Pfad geladen. Ein absoluter Core-Templatepfad
  funktioniert beim ILIAS-TemplateWrapper nicht; dies wurde im Browser nachgestellt.
  Plugin-Templates verwenden einen getrennten physischen Pluginpfad.
- XML-Import verwendet `components/ILIAS/Container`. Fehlende, leere,
  nichtnumerische und nichtpositive Ziel-IDs werden vor Dateioperationen abgelehnt.
- Der Plugin-Container wird erst bei Bedarf initialisiert. Ein aktives Plugin
  konnte zuvor beim CLI-Setup vor Definition der Clientkonstanten scheitern.
- ILIAS-10-Entwicklungsmetadaten und passende PHP-Composer-Anforderung;
  Lockfile konsistent aktualisiert, H5P-Core/-Editor nicht aktualisiert.
- Composer-Testnamespace auf das tatsächlich vorhandene `test/` ausgerichtet.

## Tatsächlich geprüft

Umgebung: ILIAS **10.12.0**, PHP **8.3.36**, MariaDB **10.11.19**;
die Images sind in `dev/ilias10/compose.yaml` per Digest festgelegt.

### Automatisiert: `dev/ilias10/smoke.php`

Letzter Lauf erfolgreich mit **173 Assertions**, einschließlich der folgenden
Klassenlade-, Syntax- und Funktionsprüfungen (keine 173 unabhängigen Testfälle).

- Authentifizierter CLI-Bootstrap mit aktivem Plugin.
- Syntaxprüfung von **168 Plugin-/Vendor-PHP-Dateien** unter PHP 8.3.
- Laden der klassischen Plugin-Klassen und aller PSR-4-Klassen/Interfaces/Traits
  unter `src/`, einschließlich der eigenen UI-Felder.
- Alle fünf Cronjob-Instanzen erzeugt, ohne externe Hub-Aufrufe oder Bereinigung.
- Minimales lokales `.h5p`-Paket inklusive eigener Bibliothek erzeugt/importiert.
- Repository-Objekt und Online-Einstellung angelegt; Inhalt mit korrekter
  Objekt-ID und Unicode-Titel persistiert.
- `.h5p`-Export im richtigen physischen Clientpfad erzeugt.
- XML-Export über das ILIAS-Web-/Storage-Dateisystem und Reimport über den
  Plugin-XML-Importer mit dem neuen Mapping-Schlüssel.
- Repository-Objekt kopiert, neue Content-/Objekt-IDs und kopierte Dateien geprüft.
- Fehlende und ungültige XML-Mappings abgewiesen.

Die Testbibliothek `H5P.ForkSmokeTest` ist eine selbst erzeugte Minimalfixture,
**keine reale H5P-Quiz-/Medienbibliothek**. Ein grüner Test ersetzt keine Prüfung
gängiger Inhaltstypen. Jeder Lauf legt neue Testobjekte und Inhalte an und lässt
sie zur Browserprüfung bestehen; keine automatische globale Bereinigung.

### Über die echte Weboberfläche

- Login als lokaler Testadministrator.
- H5P erkannt, installiert und aktiviert; Bibliotheksverwaltung geöffnet.
- Fixture-Inhalt als DIV abgespielt und abgeschlossen. AJAX-Antwort HTTP 200;
  Ergebnis mit Score 1 von 1 in `rep_robj_xhfp_res` bestätigt.
- Fixture-Inhalt als Iframe abgespielt und abgeschlossen; ebenfalls Score 1/1
  persistiert. Dabei keine Fehler in der Browserkonsole beobachtet.
- Neuen Inhalt mit dem eingebetteten H5P-Editor erstellt, Unicode-Titel und
  Text mit Sonderzeichen gespeichert, erneut geöffnet und bearbeitet.
- Download über den authentifizierten Export-Endpunkt: HTTP 200,
  `application/zip`, Attachment-Dateiname und gültige ZIP-Signatur bestätigt.
- Wiederholtes CLI-Setup nach Aktivierung erfolgreich:
  `php cli/setup.php update -y --legacy-plugin H5P`.
- Container neu erzeugt, Plugin-Quellen erneut vorbereitet und vorhandene
  Testdaten weiterverwendet. Quellen liegen nun in einem eigenen Docker-Volume.

### Upgrade von ILIAS 9 (inzwischen erfolgreich geprüft)

Ein separater Test mit ILIAS 9.24 / Upstream-H5P 6.5.1 ist erfolgreich nach
ILIAS 10.12 migriert worden. Alle 28 Plugin-Tabellen und 7 H5P-Dateien blieben
zunächst per Prüfsumme identisch; Alt-Ergebnis, Einstellungen und gespeicherter
Stand waren weiterhin nutzbar. Weiterbearbeitung, alte Exporte und eine separate
Rücksicherung nach ILIAS 9 wurden ebenfalls geprüft.
Details und Grenzen: [Upgrade-Ergebnisbericht](ILIAS-9-UPGRADE-RESULTS.md).

Beispiele aus dieser Testsitzung: Objekt-Referenz 89 enthält den im Browser
erstellten Inhalt, Referenzen 93/94 die abschließenden Import-/Kopiertests.
Frühe fehlgeschlagene Fixture-Versuche haben leere Testobjekte hinterlassen;
es wurde nichts aus fremden oder produktiven Datenbeständen entfernt.

## Noch offen vor einer Freigabe

- PHP 8.2 und Prüfung eines weiteren unterstützten ILIAS-10-Patchstands.
- Über den erfolgreichen synthetischen 9er-Upgrade-/Restore-Test hinaus:
  Stichprobe mit dem konkreten anonymisierten produktiven DB-/Dateibestand und
  dessen realen Bibliotheken/Exportpaketen.
- Reale Quiz-/Medienbibliotheken, Library-Upgrades, Hub und Upload-UI inklusive
  Dateilimits und Fehlerfällen. Die Minimalfixture enthält keine Medien.
- Rollen-/Berechtigungs- und Negativtests für Teilnehmer, direkte Requests,
  Offline-Objekte, Statusspeicherung und "nur einmal lösen".
- Vollständiger ILIAS-Container-ZIP-Import/-Export über die Oberfläche; der
  automatisierte Test prüft die Plugin-XML-Schnittstelle, nicht den ganzen ZIP-Workflow.
- Cronjobs tatsächlich ausführen, Lösch-/Bereinigungsverhalten und Fehlerpfade
  mit isolierten Testdaten prüfen.
- Skins, Unterverzeichnis-URL, CSP, Sprachen und längerfristige Logprüfung.
- CI-Anbindung und Überarbeitung/Ausführung der alten PHPUnit-Tests.
- Eigene Release-Verantwortlichkeit/Supportkontakt festlegen.
- Die nachfolgende `release_11`-Portierung und PHP-8.3-/8.4-Testmatrix werden
  inzwischen im separaten 11er-Bericht dokumentiert.

Dieser Bericht dokumentiert die Tests vor der ersten Veröffentlichung des Forks.
Für den aktuellen Veröffentlichungsstand ist die Git-Historie maßgeblich;
der Entwicklungsstand ist kein als produktionsreif markiertes Release.
