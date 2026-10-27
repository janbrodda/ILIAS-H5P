# Upgradeprüfung ILIAS 10 → 11

**Am 27.10.2026 erfolgreich geprüft:** ILIAS **10.12.0** mit H5P **7.0.0-dev**
→ ILIAS **11.5.0** mit H5P **8.0.0-dev**, einschließlich Weiterbearbeitung und
separater Rücksicherung nach ILIAS 10.

Der Test verwendet synthetische Daten und eine eigene minimale H5P-Bibliothek,
keinen produktiven Kundendatenbestand. Die bereits bestehenden Testumgebungen
und der lokale ILIAS-Checkout wurden nicht verändert.

## Verwendete Quelle

Der veröffentlichte ILIAS-10-Commit
`3df16ee630f2636cde703fcbe9f770aaadcb3e7c` wurde unverändert per `git archive`
in eine eigene, frisch installierte 10er-Quelle übernommen. PHP **8.3.36** in der
Quelle/Rücksicherung, PHP **8.4.27** im 11er-Ziel, MariaDB **10.11.19**.
Alle Images sind in `dev/upgrade10/compose.yaml` per Digest festgelegt.

Der Ausgangsbestand enthält:

- Ein online geschaltetes Repository-Objekt mit Unicode-Titel und zwei Inhalten
  (DIV und Iframe), beide mit PNG-Bilddateien und derselben lokalen Testbibliothek.
- Ein tatsächlich im Browser übermitteltes Ergebnis **1/1** für den DIV-Inhalt.
- Einen gespeicherten Bearbeitungsstand **7** für den Iframe-Inhalt.
- Erhaltene globale Einstellungen und die aktivierte Einstellung "nur einmal lösen".
- Mit dem ursprünglichen 10er-Plugin erzeugte XML-/H5P-Exporte.

## Ablauf

1. Quellbestand eingefroren, Prüfsummenmanifest geschrieben und Quell-Webserver
   gestoppt. Vollständigen transaktionalen Datenbankdump und beide Dateiarchive
   erzeugt; ursprünglichen Plugin-Code ebenfalls gesichert.
2. In eine leere separate 11er-Zieldatenbank und eigene Volumes wiederhergestellt.
   Nicht die bisherige Entwicklungsdatenbank überschrieben.
3. 11er-Fork bereitgestellt, Autoloading und statische Artefakte neu aufgebaut.
4. Core per `php cli/setup.php update -y --no-legacy-plugins`, danach H5P per
   `php cli/setup.php update -y --legacy-plugin H5P` erfolgreich aktualisiert.
5. Vor jeglicher Weiterbearbeitung den vollständigen H5P-Bestand gegen das
   Ursprungsmanifest geprüft.
6. Danach echte Browser-Weiterbearbeitung und Reimport-/Kopiertests durchgeführt.
7. Dieselbe Sicherung unabhängig in ein frisches ILIAS-10-Rollback-System mit
   ursprünglichem Plugin-Code zurückgesichert und erneut verifiziert.

## Ergebnisse

| Prüfung | Ergebnis |
| --- | --- |
| Core- und Plugin-Upgrade | Beide CLI-Läufe erfolgreich; Plugin weiterhin aktiv |
| Alle 28 `rep_robj_xhfp_*`-Tabellen einschließlich Sequenzen | Vollständige logische Zeilen und Zeilenanzahl per SHA256 unverändert |
| Alle 7 H5P-Dateien | Relative Pfade, Dateianzahl und SHA256 unverändert |
| Originale XML-/H5P-Exporte | Dateien erhalten; Reimport unter ILIAS 11 erfolgreich |
| Objekt-/Content-IDs, Titel, Einstellungen, Bibliothek | Erhalten und über Plugin-APIs lesbar |
| Altes Ergebnis | Score 1/1 weiterhin vorhanden |
| "Nur einmal lösen" | Im Browser weiterhin wirksam: beantworteter Inhalt bleibt gesperrt |
| Gespeicherter Iframe-Inhalt | Bild lädt und Stand **7** wird angezeigt |
| Weiterbearbeitung unter ILIAS 11 | Stand **8**, neues Ergebnis **1/1**, beide AJAX-Endpunkte HTTP 200 |
| Reimport der 10er-Exporte | Zwei Inhalte mit neuen korrekten Objektzuordnungen |
| Kopieren des migrierten Objekts | Beide alten Inhalte im neuen Objekt vorhanden |
| Separate Rücksicherung nach ILIAS 10 | Dieselben 28 Tabellen und 7 Dateien stimmen mit dem Originalmanifest überein |
| Browser nach Rücksicherung | Bild und ursprünglicher Bearbeitungsstand **7** wieder vorhanden |

Die Prüfsummen gelten für die eingefrorenen Zeitpunkte vor Mutationstests.
Die anschließende Weiterbearbeitung/Kopie/Reimport ändert den Testbestand
erwartungsgemäß. Die konsistenten Original-Sicherungen bleiben separat erhalten.

Keine zusätzlichen Änderungen am Plugin-Produktcode waren für diesen Upgrade-
Test notwendig. Der Prüfcode wurde zur Wiederverwendung für 9→10 und 10→11
parametrisiert und bleibt auf die expliziten isolierten Testclients beschränkt.

## Grenzen und Betriebshinweise

- Kein pauschaler Nachweis für sämtliche produktiven Bibliotheken, andere
  ILIAS-Patchstände, Fremdplugins oder große Medienbestände. Das Testbild ist
  eine kleine lokale PNG-Fixture.
- Der Alt-Export-Test prüft Plugin-XML und `.h5p`, keinen vollständigen
  Kurs-ZIP-Import mit anderen Objekttypen.
- Die bereits dokumentierten Core-/Image-Befunde (Setup-Deprecations und fehlende
  `moment-with-locales.min.js`) treten auch hier auf; die geprüften H5P-Abläufe
  funktionieren trotzdem. Keine Core-Dateien still gepatcht.
- **Nicht deinstallieren.** Für das Upgrade vorhandene Daten/Dateien erhalten und
  Plugin aktualisieren. Keine eigene H5P-SQL-Datenmigration erforderlich.
- Rückkehr nach ILIAS 10 nur mit zusammengehörigem 10er-DB-/Datei-/Codesatz,
  nicht durch ein SQL-Downgrade der migrierten Datenbank.

Reproduzierbare Durchführung: [dev/upgrade10](../dev/upgrade10/README.md).
Allgemeiner Stand der 11er-Portierung: [Portierungsbericht](ILIAS-11-PORTING-RESULTS.md).
