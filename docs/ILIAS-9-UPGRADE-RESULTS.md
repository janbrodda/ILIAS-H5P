# Ergebnis der Upgradeprüfung ILIAS 9 → 10

**Am 27.10.2026 erfolgreich geprüft:** ILIAS **9.24.0** mit unverändertem
Upstream-H5P **6.5.1** → ILIAS **10.12.0** mit Fork-Entwicklungsstand **7.0.0-dev**.
Die Prüfung erfolgte mit eigens angelegten synthetischen Daten, nicht mit einem
produktiven Kundensystem. Keine zusätzlichen Produktcodeänderungen waren dafür nötig.

## Vorgehen

1. Eigene ILIAS-9-/PHP-8.2-Installation aufgesetzt; Upstream-Commit
   `b0b70ed6c0e7c84b38f6c2b0fe56f7b86b9e9176` unverändert installiert/aktiviert.
2. Eine lokale Testbibliothek mit DIV- und Iframe-Inhalt, PNG-Dateien und
   Unicode-Titeln importiert. Bearbeitungsstand 7 für den zweiten Inhalt angelegt.
3. Den ersten Inhalt im Browser beantwortet: Score **1/1** tatsächlich gespeichert.
4. "Nur einmal lösen" aktiviert, originale 9er-XML-/H5P-Exporte erzeugt und
   Prüfsummenmanifest erfasst. Browser geschlossen und Quell-Webanwendung gestoppt.
5. Vollständigen Datenbankdump und Archive beider Datenverzeichnisse erstellt;
   in separate leere Ziel-Volumes/-Datenbank wiederhergestellt.
6. Webdaten entsprechend dem ILIAS-10-Webroot unter `public/data` bereitgestellt,
   Fork-Code installiert, Autoloading/Artefakte neu aufgebaut und beide Upgrades
   per ILIAS-CLI erfolgreich durchgeführt.
7. Vor weiteren Schreibzugriffen den Altbestand gegen das Manifest geprüft.
8. Danach echte Browser-Weiterbearbeitung und Reimport-/Kopiertests durchgeführt.
9. Dieselbe Sicherung zusätzlich in ein frisches, separates ILIAS-9-System mit
   ursprünglichem Plugin zurückgesichert und erneut gegen das Manifest geprüft.

Alle verwendeten Images sind in `dev/upgrade9/compose.yaml` per Digest festgelegt.
Quelle und Rücksicherung: PHP **8.2.35**, Ziel: PHP **8.3.36**;
Datenbanken: MariaDB **10.11.19**.

## Bestätigte Ergebnisse

| Prüfung | Ergebnis |
| --- | --- |
| Core-Upgrade 9.24 → 10.12 und Plugin-Update | Beide CLI-Läufe erfolgreich |
| Alle 28 `rep_robj_xhfp_*`-Tabellen inkl. Sequenzen | Zeilenanzahl und SHA256 der vollständigen logischen Zeilen unverändert |
| Alle 7 Dateien im H5P-Bestand | Relative Pfade, Dateianzahl und SHA256 unverändert |
| Originale XML-/H5P-Exporte von ILIAS 9 | Dateien/Prüfsummen erhalten, Reimport in ILIAS 10 erfolgreich |
| Repository- und Content-IDs, Bibliothek, Einstellungen | Erhalten und über die Plugin-APIs lesbar |
| Vorhandenes Ergebnis | Score 1/1 weiterhin vorhanden |
| "Nur einmal lösen" | Im Browser weiterhin wirksam: bereits gelöster Inhalt gesperrt |
| Wiederaufnahme des Iframe-Inhalts | Bild lädt; gespeicherter Stand **7** angezeigt |
| Weiterbearbeitung unter ILIAS 10 | Stand **8** und zusätzliches Ergebnis **1/1** gespeichert |
| Browserkonsole beim Weiterbearbeiten | Keine Fehler beobachtet |
| Reimport alter XML-/H5P-Dateien | Zwei Inhalte dem neuen Objekt zugeordnet |
| Kopieren des aktualisierten Repository-Objekts | Beide alten Inhalte im neuen Objekt vorhanden |
| Rücksicherung nach ILIAS 9 | Alle 28 Tabellen und 7 Dateien stimmen wieder mit dem Ursprungsmanifest überein |
| Browser nach Rücksicherung | Originales Iframe-Bild und ursprünglicher Stand **7** wieder vorhanden |

Die Prüfsummen beziehen sich auf den Zeitpunkt unmittelbar nach dem Upgrade bzw.
der Rücksicherung. Nach der absichtlichen Weiterbearbeitung/Reimport/Kopie sind
Änderungen an Ergebnissen, Zuständen, Sequenzen und Dateibestand selbstverständlich
erwartet. Der unveränderte Sicherungssatz liegt im separaten Backup-Volume.

Der Bildbestand besteht aus kleinen selbst erzeugten Testbildern; keine Aussage
über große Videos oder konkrete externe H5P-Bibliotheken. Die Alt-Export-Prüfung
betrifft die Plugin-XML-Schnittstelle und `.h5p`-Dateien, nicht einen vollständigen
ILIAS-Kurs-ZIP-Import mit weiteren Objekttypen.

## Konsequenz für die Installation

Ein Plugin-Neuinstallieren oder eigene SQL-Datenmigration ist für den geprüften
Fall nicht erforderlich. **Nicht deinstallieren:** Die Deinstallation würde
Plugin-Daten und Dateien löschen. Das vorhandene Plugin wird ersetzt/aktualisiert;
Plugin-ID `xhfp`, Datenbank und Clientdateien bleiben erhalten.

Der Wechsel des ILIAS-Webroots und die zugehörige Bereitstellung der Dateien
bleiben Teil des regulären ILIAS-Core-Upgrades. Der Fork verschiebt keine
Altdateien automatisch. Eine Rückkehr nach ILIAS 9 erfolgt durch Wiederherstellung
eines zusammengehörigen 9er-DB-/Datei-/Codesatzes, nicht durch SQL-Downgrade.

Die angeforderte Upgradeprüfung ist damit abgeschlossen. Weitere Freigabegrenzen
aus dem [Portierungsbericht](ILIAS-10-PORTING-RESULTS.md), insbesondere PHP 8.2
**für das neue Plugin**, produktive Bibliotheken und ILIAS 11, bleiben unverändert.

Durchführung und reproduzierbare Skripte: [dev/upgrade9](../dev/upgrade9/README.md).
Die bestehenden Entwicklungsdaten auf Port 8100 blieben unverändert. Dieser
Bericht entstand vor dem ersten Commit und Push des Fork-Entwicklungsstands.
