<?php

declare(strict_types=1);

// Shared harness for the isolated 9->10 and 10->11 stacks, never production.
$source_major = (int) (getenv('H5P_UPGRADE_SOURCE_MAJOR') ?: 9);
if (!in_array($source_major, [9, 10], true)) {
    throw new RuntimeException('Unsupported upgrade source.');
}
$target_major = $source_major + 1;
$client = $source_major === 9 ? 'h5pupgrade' : 'h5pupgrade11';
$source_host = 'mysql' . $source_major;
$target_host = 'mysql' . $target_major;
$source_plugin = $source_major === 9 ? '6.5.1' : '7.0.0';
$manifest_path = '/upgrade-backup/manifest' . $source_major . '.json';
$export_directory = 'upgrade' . $source_major . '-export';
if (getenv('ILIAS_CLIENT_NAME') !== $client || !in_array(getenv('ILIAS_DB_HOST'), [$source_host, $target_host, 'mysqlrollback'], true)) {
    throw new RuntimeException('Requires the isolated upgrade stack.');
}
$action = $argv[1] ?? '';
if (!in_array($action, ['install', 'activate', 'seed', 'snapshot', 'verify', 'post'], true)) {
    throw new InvalidArgumentException('Expected install, activate, seed, snapshot, verify or post.');
}
chdir('/var/www/html');
ob_start();
require is_file('vendor/composer/vendor/autoload.php') ? 'vendor/composer/vendor/autoload.php' : 'libs/composer/vendor/autoload.php';
$startup = class_exists(\ILIAS\Cron\CLI\StartUp::class)
    ? new \ILIAS\Cron\CLI\StartUp($client, 'root')
    : new ilCronStartUp($client, 'root');
$startup->authenticate();
$exit_code = 0;

function check(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo "PASS: $label\n";
}

function fixture(string $path, int $source_major): void
{
    $zip = new ZipArchive();
    check($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 'Create upgrade fixture');
    $zip->addFromString('h5p.json', json_encode([
        'title' => 'ILIAS ' . $source_major . ' Altinhalt – äöü', 'language' => 'en', 'mainLibrary' => 'H5P.UpgradeFixture',
        'embedTypes' => ['div', 'iframe'], 'license' => 'U',
        'preloadedDependencies' => [['machineName' => 'H5P.UpgradeFixture', 'majorVersion' => 1, 'minorVersion' => 0]],
    ], JSON_THROW_ON_ERROR));
    $zip->addFromString('content/content.json', json_encode([
        'text' => 'Altbestand aus ILIAS ' . $source_major,
        'image' => ['path' => 'images/pixel.png', 'mime' => 'image/png', 'width' => 1, 'height' => 1],
    ], JSON_THROW_ON_ERROR));
    $zip->addFromString('content/images/pixel.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    $zip->addFromString('H5P.UpgradeFixture-1.0/library.json', json_encode([
        'title' => 'Upgrade Fixture', 'machineName' => 'H5P.UpgradeFixture',
        'majorVersion' => 1, 'minorVersion' => 0, 'patchVersion' => 0,
        'runnable' => 1, 'author' => 'H5P fork test fixture', 'license' => 'MIT',
        'embedTypes' => ['div', 'iframe'], 'preloadedJs' => [['path' => 'upgrade.js']],
    ], JSON_THROW_ON_ERROR));
    $zip->addFromString('H5P.UpgradeFixture-1.0/semantics.json', json_encode([
        ['name' => 'text', 'type' => 'text', 'label' => 'Text'],
        ['name' => 'image', 'type' => 'image', 'label' => 'Image', 'optional' => true],
    ], JSON_THROW_ON_ERROR));
    $zip->addFromString('H5P.UpgradeFixture-1.0/upgrade.js', <<<'JS'
H5P.UpgradeFixture = (function ($) {
  function Fixture(params, id, extras) {
    H5P.EventDispatcher.call(this);
    var clicks = extras && extras.previousState && typeof extras.previousState.clicks === 'number' ? extras.previousState.clicks : 0;
    this.getCurrentState = function () { return {clicks: clicks, marker: 'Altzustand äöü'}; };
    this.attach = function (container) {
      container.addClass('h5p-upgrade-fixture');
      $('<p>').text(params.text).appendTo(container);
      $('<span class="upgrade-state">').text('Restored clicks: ' + clicks).appendTo(container);
      if (params.image) $('<img alt="Upgrade media">').attr('src', H5P.getPath(params.image.path, id)).appendTo(container);
      $('<button type="button">').text('Complete upgrade fixture').appendTo(container).on('click', function () {
        clicks++;
        var event = this.createXAPIEventTemplate('answered');
        event.setScoredResult(1, 1, this, true, true);
        this.trigger(event);
      }.bind(this));
    };
  }
  Fixture.prototype = Object.create(H5P.EventDispatcher.prototype);
  Fixture.prototype.constructor = Fixture;
  return Fixture;
})(H5P.jQuery);
JS);
    $zip->close();
}

function tableSnapshot(ilDBInterface $db): array
{
    $tables = $db->fetchAll($db->query("SHOW TABLES LIKE 'rep_robj_xhfp_%'"));
    $snapshot = [];
    foreach ($tables as $table) {
        $name = (string) array_values($table)[0];
        if (!preg_match('/^rep_robj_xhfp_[a-z_]+$/', $name)) {
            throw new RuntimeException('Unexpected table name');
        }
        $rows = $db->fetchAll($db->query('SELECT * FROM ' . $name));
        $encoded = [];
        foreach ($rows as $row) {
            ksort($row);
            $encoded[] = json_encode($row, JSON_THROW_ON_ERROR);
        }
        sort($encoded, SORT_STRING);
        $snapshot[$name] = ['rows' => count($rows), 'sha256' => hash('sha256', json_encode($encoded, JSON_THROW_ON_ERROR))];
    }
    ksort($snapshot);
    return $snapshot;
}

function fileSnapshot(string $root): array
{
    $snapshot = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if ($file->isFile()) {
            $snapshot[substr($file->getPathname(), strlen($root) + 1)] = hash_file('sha256', $file->getPathname());
        }
    }
    ksort($snapshot);
    return $snapshot;
}

try {
    global $DIC;
    $plugin = $DIC['component.factory']->getPlugin('xhfp');
    if ($action === 'install') {
        check(getenv('ILIAS_DB_HOST') === $source_host, 'Install only in source');
        $plugin->install();
        check($plugin->update(), 'Pinned source plugin installed with database updates');
    } elseif ($action === 'activate') {
        check($plugin->activate(), 'Activate plugin');
    } else {
        check($plugin->isActive(), 'Existing plugin active');
        $container = $plugin->getContainer();
        $repositories = $container->getRepositoryFactory();
        $storage = CLIENT_WEB_DIR . '/h5p';
        if ($action === 'seed') {
            check(getenv('ILIAS_DB_HOST') === $source_host, 'Seed only in source');
            check(str_starts_with((new ilSetting())->get('ilias_version'), $source_major . '.'), 'Expected source ILIAS version');
            check(!is_file('/upgrade-backup/seed.json'), 'Do not overwrite an existing seed');
            check($plugin->getVersion() === $source_plugin, 'Pinned source plugin ' . $source_plugin);
            $object = new ilObjH5P();
            $object->setTitle('ILIAS ' . $source_major . ' Upgrade – Altbestand äöü');
            $object->create();
            $object->createReference();
            $object->putInTree(1);
            $object->setPermissions(1);
            $object->setOnline(true);
            $object->update();
            $importer = new ilH5PContentImporter(
                $container->getFileUploadCommunicator(), $container->getKernelValidator(),
                $container->getKernelStorage(), $container->getKernel(), '/tmp', 'xhfp', false
            );
            $ids = [];
            foreach (['div', 'iframe'] as $embed) {
                fixture('/tmp/upgrade-fixture.h5p', $source_major);
                $imported = $importer->import('<xhfp_h5p_export title="Altbestand" path="upgrade-fixture.h5p"/>', $object->getId());
                check(count($imported) === 1, 'Source import: ' . $embed . ' ' . implode('; ', $container->getKernelFramework()->getMessages('error')));
                $ids[] = $imported[0];
                $content = $repositories->content()->getContent($imported[0]);
                $content->setEmbedType($embed);
                $repositories->content()->storeContent($content);
            }
            $state = new ilH5PContentUserData();
            $state->setContentId($ids[1]);
            $state->setUserId($DIC->user()->getId());
            $state->setDataId('state');
            $state->setSubContentId(0);
            $state->setPreload(true);
            $state->setInvalidate(false);
            $state->setData(json_encode(['clicks' => 7, 'marker' => 'Altzustand äöü'], JSON_THROW_ON_ERROR));
            $repositories->content()->storeUserData($state);
            $repositories->settings()->storeGeneralSetting('send_usage_statistics', false);
            $repositories->settings()->storeGeneralSetting('allow_h5p_imports', true);
            $seed = ['obj_id' => $object->getId(), 'ref_id' => $object->getRefId(), 'content_ids' => $ids, 'user_id' => $DIC->user()->getId()];
            file_put_contents('/upgrade-backup/seed.json', json_encode($seed, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
            echo json_encode($seed, JSON_THROW_ON_ERROR) . "\n";
        } elseif ($action === 'snapshot') {
            check(getenv('ILIAS_DB_HOST') === $source_host, 'Snapshot only from source');
            check(!is_file($manifest_path), 'Do not overwrite the frozen baseline');
            $seed = json_decode(file_get_contents('/upgrade-backup/seed.json'), true, 512, JSON_THROW_ON_ERROR);
            check(count($repositories->result()->getResultsByObject($seed['obj_id'])) > 0, 'Source contains scored results');
            $object = ilObjectFactory::getInstanceByRefId($seed['ref_id']);
            $object->setSolveOnlyOnce(true);
            $object->update();
            // Produce export artifacts with the pinned source plugin.
            $working = ILIAS_DATA_DIR . '/' . CLIENT_ID . '/' . $export_directory;
            mkdir($working, 0770, true);
            $exporter = new ilH5PContentExporter(
                $repositories->content(), $DIC->filesystem()->web(), $DIC->filesystem()->storage(),
                new ilXmlWriter(), $container->getExportKernel(), $working, '.'
            );
            file_put_contents($working . '/contents.xml', $exporter->exportAll($seed['obj_id']));
            $manifest = [
                'ilias' => (new ilSetting())->get('ilias_version'), 'php' => PHP_VERSION,
                'plugin' => $plugin->getVersion(), 'seed' => $seed,
                'tables' => tableSnapshot($DIC->database()), 'files' => fileSnapshot($storage),
                'export_files' => fileSnapshot($working),
            ];
            file_put_contents($manifest_path, json_encode($manifest, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
            echo 'SOURCE_VERSION=' . $manifest['ilias'] . "\n";
            echo 'SNAPSHOT_TABLES=' . count($manifest['tables']) . " FILES=" . count($manifest['files']) . "\n";
        } elseif ($action === 'verify') {
            $expected_major = getenv('ILIAS_DB_HOST') === $target_host ? $target_major : $source_major;
            check(str_starts_with((new ilSetting())->get('ilias_version'), $expected_major . '.'), 'Expected verified ILIAS version');
            $manifest = json_decode(file_get_contents($manifest_path), true, 512, JSON_THROW_ON_ERROR);
            $actual = tableSnapshot($DIC->database());
            foreach ($manifest['tables'] as $name => $expected) {
                check(isset($actual[$name]) && $actual[$name] === $expected, 'All rows unchanged: ' . $name);
            }
            check(count($actual) === count($manifest['tables']), 'Plugin table count unchanged');
            $files = fileSnapshot($storage);
            foreach ($manifest['files'] as $path => $sha256) {
                check(($files[$path] ?? null) === $sha256, 'File SHA256 unchanged: ' . $path);
            }
            check(count($files) === count($manifest['files']), 'H5P file count unchanged');
            check(fileSnapshot(ILIAS_DATA_DIR . '/' . CLIENT_ID . '/' . $export_directory) === $manifest['export_files'], 'Old XML and H5P exports preserved');
            $seed = $manifest['seed'];
            $object = ilObjectFactory::getInstanceByRefId($seed['ref_id']);
            check($object->getId() === $seed['obj_id'] && $object->isOnline() && $object->isSolveOnlyOnce(), 'Object IDs, online and solve-once settings preserved');
            check($object->getTitle() === 'ILIAS ' . $source_major . ' Upgrade – Altbestand äöü', 'Repository Unicode title preserved');
            $state = $repositories->content()->getContentStateOfUser($seed['content_ids'][1], $seed['user_id']);
            check($state !== null && json_decode($state->getData(), true)['clicks'] === 7, 'Saved state preserved');
            check(count($repositories->result()->getResultsByObject($seed['obj_id'])) > 0, 'Old results still readable');
            echo 'VERIFIED_VERSION=' . (new ilSetting())->get('ilias_version') . ' PLUGIN=' . $plugin->getVersion() . "\n";
        } else {
            check(getenv('ILIAS_DB_HOST') === $target_host, 'Post-upgrade tests only on target copy');
            $manifest = json_decode(file_get_contents($manifest_path), true, 512, JSON_THROW_ON_ERROR);
            $seed = $manifest['seed'];
            $working = ILIAS_DATA_DIR . '/' . CLIENT_ID . '/' . $export_directory;
            $new = new ilObjH5P();
            $new->setTitle('Reimport of ILIAS ' . $source_major . ' export');
            $new->create();
            $new->createReference();
            $new->putInTree(1);
            $new->setPermissions(1);
            $mapping = new ilImportMapping();
            $mapping->addMapping('components/ILIAS/Container', 'objs', (string) $seed['obj_id'], (string) $new->getId());
            $importer = new ilH5PImporter();
            $importer->setImportDirectory($working);
            $importer->importXmlRepresentation('xhfp', (string) $seed['obj_id'], file_get_contents($working . '/contents.xml'), $mapping);
            check(count($repositories->content()->getContentsByObject($new->getId())) === 2, 'Reimport of original source XML/H5P exports');
            $source = ilObjectFactory::getInstanceByRefId($seed['ref_id']);
            $clone = $source->cloneObject(1);
            check($clone instanceof ilObjH5P, 'Clone upgraded repository object');
            check(count($repositories->content()->getContentsByObject($clone->getId())) === 2, 'Clone retains both old contents');
            echo 'REIMPORT_REF=' . $new->getRefId() . ' CLONE_REF=' . $clone->getRefId() . "\n";
        }
    }
    echo 'UPGRADE_CHECK_OK=' . $action . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, (string) $e . "\n");
    $exit_code = 1;
} finally {
    $startup->logout();
    ob_end_flush();
}
exit($exit_code);
