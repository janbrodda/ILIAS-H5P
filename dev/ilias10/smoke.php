<?php

declare(strict_types=1);

// Integration test for the isolated Compose system only. Never run on production.
if (getenv('ILIAS_CLIENT_NAME') !== 'h5pdev' || getenv('ILIAS_DB_NAME') !== 'ilias') {
    throw new RuntimeException('This smoke test requires the isolated h5pdev environment.');
}

chdir('/var/www/html');
ob_start();
require 'vendor/composer/vendor/autoload.php';

$startup = class_exists(\ILIAS\Cron\CLI\StartUp::class)
    ? new \ILIAS\Cron\CLI\StartUp('h5pdev', 'root')
    : new ilCronStartUp('h5pdev', 'root');
$startup->authenticate();

function check(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo "PASS: $label\n";
}

$exit_code = 0;
try {
    global $DIC;
    $plugin = $DIC['component.factory']->getPlugin('xhfp');
    $container = $plugin->getContainer();
    check($plugin->isActive(), 'Plugin active in CLI context');
    check($container->getFileStorage() instanceof H5PDefaultStorage, 'H5P storage constructed');
    check(count($container->getCronJobFactory()->getAll()) === 5, 'All five cron jobs constructed without running them');
    if (class_exists(\ILIAS\Cron\CronJob::class)) {
        foreach ($container->getCronJobFactory()->getAll() as $job) {
            check($job instanceof \ILIAS\Cron\CronJob, 'ILIAS 11 cron base class: ' . $job->getId());
            check($job->getDefaultScheduleType() instanceof \ILIAS\Cron\Job\Schedule\JobScheduleType, 'ILIAS 11 schedule enum: ' . $job->getId());
            check($job->isDue(null, $job->getDefaultScheduleType(), $job->getDefaultScheduleValue()), 'ILIAS 11 scheduling: ' . $job->getId());
        }
        check($container->getCronJobFactory()->getInstance('unknown_h5p_test_job') === null, 'Unknown cron job rejected');
        $method = new ReflectionMethod(\srag\Plugins\H5P\UI\Input\H5PEditor::class, 'withInput');
        check($method->getParameters()[0]->getType()->getName() === \ILIAS\UI\Component\Input\InputData::class, 'ILIAS 11 public InputData contract');
    }
    check(\srag\Plugins\H5P\IContainer::H5P_STORAGE_PATH === '/var/www/html/public/data/h5pdev/h5p', 'Storage path uses public client directory');

    // Load every plugin class to detect inheritance/signature incompatibilities.
    $map = require ilH5PPlugin::PLUGIN_PATH . 'vendor/composer/autoload_classmap.php';
    foreach ($map as $class => $path) {
        if (str_starts_with($class, 'ilH5P') || str_starts_with($class, 'ilObjH5P')) {
            check(class_exists($class) || interface_exists($class) || trait_exists($class), 'Class load: ' . $class);
        }
    }
    foreach (['H5PEditor', 'Hidden'] as $class) {
        check(class_exists('srag\\Plugins\\H5P\\UI\\Input\\' . $class), 'UI class load: ' . $class);
    }
    $parsed = 0;
    foreach (['classes', 'src', 'sql', 'vendor'] as $directory) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ilH5PPlugin::PLUGIN_PATH . $directory));
        foreach ($files as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                token_get_all(file_get_contents($file->getPathname()), TOKEN_PARSE);
                ++$parsed;
                if ($directory === 'src') {
                    $relative = substr($file->getPathname(), strlen(ilH5PPlugin::PLUGIN_PATH . 'src/'), -4);
                    $class = 'srag\\Plugins\\H5P\\' . str_replace('/', '\\', $relative);
                    check(class_exists($class) || interface_exists($class) || trait_exists($class), 'PSR-4 class load: ' . $class);
                }
            }
        }
    }
    check($parsed > 147, 'PHP ' . PHP_VERSION . ' parses plugin and vendor files: ' . $parsed);

    // No network, H5P Hub registration or third-party packages needed.
    $temporary = tempnam(sys_get_temp_dir(), 'h5p-smoke-');
    $package = $temporary . '.h5p';
    rename($temporary, $package);
    $zip = new ZipArchive();
    check($zip->open($package, ZipArchive::CREATE) === true, 'Create local H5P fixture');
    $zip->addFromString('h5p.json', json_encode([
        'title' => 'H5P Fork Smoke – Umlaute äöü',
        'language' => 'en',
        'mainLibrary' => 'H5P.ForkSmokeTest',
        'embedTypes' => ['div', 'iframe'],
        'license' => 'U',
        'preloadedDependencies' => [['machineName' => 'H5P.ForkSmokeTest', 'majorVersion' => 1, 'minorVersion' => 0]],
    ], JSON_THROW_ON_ERROR));
    $zip->addFromString('content/content.json', json_encode(['text' => 'Grüße aus dem ILIAS-Test'], JSON_THROW_ON_ERROR));
    $zip->addFromString('H5P.ForkSmokeTest-1.0/library.json', json_encode([
        'title' => 'Fork Smoke Test', 'machineName' => 'H5P.ForkSmokeTest',
        'majorVersion' => 1, 'minorVersion' => 0, 'patchVersion' => 0,
        'runnable' => 1, 'author' => 'H5P fork test fixture', 'license' => 'MIT',
        'embedTypes' => ['div', 'iframe'],
        'preloadedJs' => [['path' => 'smoke.js']],
    ], JSON_THROW_ON_ERROR));
    $zip->addFromString('H5P.ForkSmokeTest-1.0/semantics.json', json_encode([
        ['name' => 'text', 'type' => 'text', 'label' => 'Text', 'default' => 'Hello ILIAS'],
    ], JSON_THROW_ON_ERROR));
    $zip->addFromString('H5P.ForkSmokeTest-1.0/smoke.js', <<<'JS'
H5P.ForkSmokeTest = (function ($) {
  function Smoke(params, id) {
    H5P.EventDispatcher.call(this);
    this.attach = function (container) {
      container.addClass('h5p-fork-smoke');
      $('<p>').text(params.text).appendTo(container);
      $('<button type="button">').text('Complete smoke test').appendTo(container).on('click', function () {
        var event = this.createXAPIEventTemplate('answered');
        event.setScoredResult(1, 1, this, true, true);
        this.trigger(event);
      }.bind(this));
    };
  }
  Smoke.prototype = Object.create(H5P.EventDispatcher.prototype);
  Smoke.prototype.constructor = Smoke;
  return Smoke;
})(H5P.jQuery);
JS);
    $zip->close();

    $object = new ilObjH5P();
    $object->setTitle('H5P compatibility smoke ' . date('Y-m-d H:i:s'));
    $object->create();
    $object->createReference();
    $object->putInTree(1);
    $object->setPermissions(1);
    $object->setOnline(true);
    $object->update();
    echo 'TEST_OBJECT_REF=' . $object->getRefId() . "\n";

    $importer = new ilH5PContentImporter(
        $container->getFileUploadCommunicator(), $container->getKernelValidator(),
        $container->getKernelStorage(), $container->getKernel(), dirname($package), 'xhfp', false
    );
    $ids = $importer->import('<xhfp_h5p_export title="Smoke" path="' . basename($package) . '"/>', $object->getId());
    check(count($ids) === 1, 'Import local fixture including library: ' . implode('; ', $container->getKernelFramework()->getMessages('error')));
    $content = $container->getRepositoryFactory()->content()->getContent($ids[0]);
    check($content !== null, 'Imported content persisted');
    check($content->getObjId() === $object->getId(), 'Imported content assigned to correct object');
    check($content->getTitle() === 'H5P Fork Smoke – Umlaute äöü', 'Unicode title preserved');

    $loaded = $container->getExportKernel()->loadContent($ids[0]);
    $container->getExportKernel()->filterParameters($loaded);
    $export = \srag\Plugins\H5P\IContainer::H5P_STORAGE_PATH . '/exports/' . $loaded['slug'] . '-' . $loaded['id'] . '.h5p';
    check(is_file($export), 'H5P export created in public client storage');
    echo 'TEST_CONTENT_ID=' . $ids[0] . "\n";
    echo 'TEST_EXPORT=' . $export . "\n";

    $working = ILIAS_DATA_DIR . '/' . CLIENT_ID . '/h5p-smoke-' . $object->getId();
    mkdir($working, 0770, true);
    $exporter = new ilH5PContentExporter(
        $container->getRepositoryFactory()->content(), $DIC->filesystem()->web(),
        $DIC->filesystem()->storage(), new ilXmlWriter(), $container->getExportKernel(), $working, '.'
    );
    $xml = $exporter->exportSingle($content);
    check(str_contains($xml, 'xhfp_h5p_export'), 'ILIAS XML export produced');
    $mapping = new ilImportMapping();
    $mapping->addMapping('components/ILIAS/Container', 'objs', (string) $object->getId(), (string) $object->getId());
    $xml_importer = new ilH5PImporter();
    $xml_importer->setImportDirectory($working);
    $xml_importer->importXmlRepresentation('xhfp', (string) $object->getId(), $xml, $mapping);
    $contents = $container->getRepositoryFactory()->content()->getContentsByObject($object->getId());
    check(count($contents) === 2, 'XML export/import roundtrip with new component mapping');
    foreach ($contents as $copy) {
        check($copy->getObjId() === $object->getId(), 'Roundtrip object assignment');
        check($copy->getTitle() === $content->getTitle(), 'Roundtrip Unicode title');
        if ($copy->getContentId() !== $content->getContentId()) {
            $copy->setEmbedType('iframe');
            $container->getRepositoryFactory()->content()->storeContent($copy);
        }
    }

    $clone = $object->cloneObject(1);
    check($clone instanceof ilObjH5P, 'Repository object cloned');
    $clone->setTitle('H5P clone smoke ' . date('Y-m-d H:i:s'));
    $clone->update();
    $cloned_contents = $container->getRepositoryFactory()->content()->getContentsByObject($clone->getId());
    check(count($cloned_contents) === 2, 'Clone contains both H5P contents');
    foreach ($cloned_contents as $cloned_content) {
        check($cloned_content->getObjId() === $clone->getId(), 'Clone content uses new object ID');
        check(is_dir(\srag\Plugins\H5P\IContainer::H5P_STORAGE_PATH . '/content/' . $cloned_content->getContentId()), 'Clone content files copied');
    }
    echo 'TEST_CLONE_REF=' . $clone->getRefId() . "\n";

    // Missing mapping must stop before the importer attempts file access.
    $mapping = new ilImportMapping();
    try {
        (new ilH5PImporter())->importXmlRepresentation('xhfp', '999999', '', $mapping);
        throw new RuntimeException('Missing mapping was accepted');
    } catch (UnexpectedValueException $e) {
        check(true, 'Missing XML object mapping rejected');
    }
    foreach (['', '0', '-1', 'invalid'] as $invalid) {
        $mapping = new ilImportMapping();
        $mapping->addMapping('components/ILIAS/Container', 'objs', '999999', $invalid);
        try {
            (new ilH5PImporter())->importXmlRepresentation('xhfp', '999999', '', $mapping);
            throw new RuntimeException('Invalid mapping was accepted: ' . $invalid);
        } catch (UnexpectedValueException $e) {
            check(true, 'Invalid XML object mapping rejected: ' . $invalid);
        }
    }
    echo "SMOKE PASSED; test object and fixture library retained for browser tests.\n";
} catch (Throwable $e) {
    fwrite(STDERR, (string) $e . "\n");
    $exit_code = 1;
} finally {
    $startup->logout();
    ob_end_flush();
}
exit($exit_code);
