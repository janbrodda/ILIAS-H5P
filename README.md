# H5P ILIAS Plugin

> **Fork status:** This repository preserves the history of
> [srsolutionsag/H5P](https://github.com/srsolutionsag/H5P).
> `release_10` is a development branch based on upstream `release_9`, not an
> ILIAS 10 release. Initial integration tests pass on ILIAS 10.12 / PHP 8.3;
> production readiness and ILIAS 11 support have **not** been established yet.
> See [compatibility analysis](docs/ILIAS-10-11-COMPATIBILITY.md) and
> [porting results](docs/ILIAS-10-PORTING-RESULTS.md).
> The [ILIAS 9 → 10 upgrade and rollback test](docs/ILIAS-9-UPGRADE-RESULTS.md)
> also passes with synthetic data.
> Upstream updates are described in [fork maintenance](docs/FORK-MAINTENANCE.md).

Add H5P contents in repository objects

This is an OpenSource project by sr solutions ag, CH-Burgdorf (https://sr.solutions)

This project is licensed under the GPL-3.0-only license

## Requirements

* Development target: ILIAS 10.0 - 10.999, PHP >=8.2 and <8.4
* Tested so far: ILIAS 10.12.0 / PHP 8.3.36; PHP 8.2 testing is still pending
* ILIAS 9 users should stay on `release_9`; ILIAS 11 is not enabled on this branch

## Installation

For the local test environment see [dev/ilias10](dev/ilias10/README.md).
Do not use this development branch in production yet.

For an ILIAS 10 installation, the plugin must be placed in the following
directory relative to the ILIAS root (note the `public/` prefix):

```bash
public/Customizing/global/plugins/Services/Repository/RepositoryObject/H5P
```

Use the fork's `release_10` checkout, not upstream `release_9`. Rebuild ILIAS'
Composer autoload map and static artifacts (`php cli/setup.php build -y`), then
install, activate and configure the plugin in Administration > Plugins.
For upgrades, keep the existing database and files; do **not** uninstall first.
Keep the browser URL relative to the webroot: do not add `public/` to asset URLs.

The upstream author and support information below is preserved for attribution.
The upstream SLA does not cover this fork's modifications.

## Description

For general info to H5P, please see the official website https://h5p.org

### Config

You can manage H5P packages/libraries:

- Refresh H5P package list from official HUB
- View details of H5P packages from official HUB
- Install new H5P packages from official HUB
- Update new H5P packages from official HUB
- Remove installed H5P packages
- Upload and install H5P packages manually from .h5p files
- Config general H5P options

### Repository object

#### As administrator

##### Contents

You can manage H5P contents:

- Add H5P contents from installed H5P packages
- Edit H5P contents
- Remove H5P contents
- Order H5P contents
- Import H5P contents from .h5p files
- Export H5P contents to .h5p files

##### Results

You can manage H5P content results:

- View result points of users which has solved H5P contents
- Delete results

##### Settings

###### Solve contents only once

With this mode you prevent users can solve H5P contents multiple

But may you need to be sure to disable retry options in H5P contents, to make this function working

#### As user

You can view H5P contents and solve H5P contents

### Page component editor

You can add H5P contents in the page component editor with the [H5PPageComponent](https://github.com/srsolutionsag/H5PPageComponent) plugin

### Cron jobs

Look at the [H5PCron](https://github.com/srsolutionsag/H5PCron) plugin

## Adjustment suggestions

You can report bugs or suggestions at [support.sr.solutions](https://support.sr.solutions/)

# ILIAS Plugin SLA
We love and live the philosophy of Open Source Software! Most of our developments, which we develop on behalf of customers or in our own work, we make publicly available to all interested parties free of charge at https://github.com/srsolutionsag.

Do you use one of our plugins professionally? Secure the timely availability of this plugin also for future ILIAS versions by signing an SLA. Find out more about this at https://sr.solutions/plugins.

Please note that we only guarantee support and release maintenance for institutions that sign an SLA.
