# Fork und Upstream-Pflege

## Ausgangspunkt

- Upstream: https://github.com/srsolutionsag/H5P.git (`upstream`)
- Eigenes Repository: git@github.com:janbrodda/ILIAS-H5P.git (`origin`, öffentlich: https://github.com/janbrodda/ILIAS-H5P)
- Basis: `release_9`, Commit `b0b70ed6c0e7c84b38f6c2b0fe56f7b86b9e9176`, Plugin 6.5.1.
- Die vollständige Git-Historie und sämtliche beim Abruf verfügbaren Tags
  wurden übernommen, ohne Historie umzuschreiben.
- `release_5` bis `release_9` sind lokale, unveränderte Upstream-Branches.
- `release_10` ist der aktive Entwicklungsbranch, zunächst auf derselben Basis.
- `release_11` wird erst von der stabilisierten 10er-Portierung abgezweigt.

Ein Fork ist kein automatisch überschriebenes Mirror-Repository. Eigene
Änderungen gehören nicht auf die historischen Upstream-Branches. Kein
`git push --mirror`, kein Force-Push und keine eigenen Tags unter bereits
existierenden Upstream-Tag-Namen verwenden.

## Upstream aktualisieren

```sh
git fetch upstream --tags
git log --oneline release_9..upstream/release_9
git switch release_9
git merge --ff-only upstream/release_9
git switch release_10
git merge release_9
```

Vorher muss der Arbeitsbaum sauber sein. Konflikte einzeln lösen und danach die
Kompatibilitäts- und Regressionstests erneut ausführen. Andere historische
Branches bei Bedarf ebenfalls ausschließlich per Fast-Forward aktualisieren.
Bestehende Tags niemals mit `--force` ersetzen.

## Veröffentlichung

Nach Review und Commit der eigenen Änderungen werden die Branches explizit
veröffentlicht (ohne Mirror- oder Force-Push):

```sh
git push origin release_5 release_6 release_7 release_8 release_9
git push origin --tags
git push -u origin release_10
```

Den Default-Branch auf GitHub anschließend bewusst auswählen. Der Branchname
`release_10` bedeutet während der Entwicklung keine Produktionsfreigabe.
`origin` ist lokal als Standard-Push-Remote konfiguriert; `upstream` dient dem
Abruf. Die README-Installationsanweisung stammt noch vom Upstream und muss vor
einem Fork-Release um Repository, Branch und den ILIAS-10/11-Pfad ergänzt werden.

## Identität und Datenkompatibilität

- Plugin-Verzeichnisname `H5P`, Plugin-ID `xhfp` und Tabellenpräfix erhalten.
- Bestehende Urheberangaben und GPL-3.0-only-Lizenzierung erhalten.
- Eigene Änderungen und eigene Release-Verantwortung klar kennzeichnen;
  der Upstream-Support/SLA gilt nicht automatisch für diesen Fork.
- Keine Deinstallation als Upgrade-Schritt: Die Deinstallation löscht Dateien
  und Tabellen. Migrationen nur additiv und mit Backup-/Restore-Test entwickeln.
