$ErrorActionPreference = 'Stop'
$compose = Join-Path $PSScriptRoot 'compose.yaml'
$root = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
$commit = '3df16ee630f2636cde703fcbe9f770aaadcb3e7c'
$archive = Join-Path $env:LOCALAPPDATA 'Temp/opencode/h5p-release10-upgrade-source.tar'

function Invoke-Compose {
    $ErrorActionPreference = 'Continue'
    & docker compose -f $compose @args
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $args" }
}

Invoke-Compose up -d --wait --wait-timeout 600 mysql10 ilias10
Invoke-Compose exec -T ilias10 test ! -f /upgrade-backup/seed.json
# Only archive the pinned 10er plugin, never the working 11er source or dev files.
& git -C $root archive --format=tar "--output=$archive" $commit classes src vendor templates lang sql plugin.php composer.json composer.lock LuceneObjectDefinition.xml
if ($LASTEXITCODE -ne 0) { throw 'Cannot archive the pinned release_10 commit.' }
Invoke-Compose cp $archive ilias10:/tmp/h5p-release10.tar
$plugin = '/var/www/html/public/Customizing/global/plugins/Services/Repository/RepositoryObject/H5P'
Invoke-Compose exec -T ilias10 mkdir -p $plugin
Invoke-Compose exec -T ilias10 tar -xf /tmp/h5p-release10.tar -C $plugin
Invoke-Compose exec -T ilias10 chown -R www-data:www-data $plugin
Invoke-Compose exec -T ilias10 chown www-data:www-data /upgrade-backup
Invoke-Compose exec -T ilias10 composer --quiet --no-plugins --no-scripts dump-autoload
Invoke-Compose exec -T ilias10 php cli/setup.php build -y
Invoke-Compose exec -T --user www-data ilias10 php cli/setup.php update -y --legacy-plugin H5P
Invoke-Compose cp (Join-Path $PSScriptRoot '../upgrade9/check.php') ilias10:/tmp/check-upgrade.php
foreach ($action in @('install', 'activate', 'seed')) {
    Invoke-Compose exec -T --user www-data ilias10 php /tmp/check-upgrade.php $action
}
Write-Output 'Source prepared on localhost:8120. Complete only the DIV fixture, close the tab, then run snapshot.'
