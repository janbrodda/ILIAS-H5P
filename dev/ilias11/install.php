<?php

declare(strict_types=1);

// Only for the isolated development stack. Installs/activates via ILIAS plugin APIs.
if (getenv('ILIAS_CLIENT_NAME') !== 'h5pdev' || getenv('ILIAS_DB_NAME') !== 'ilias') {
    throw new RuntimeException('Requires the isolated h5pdev environment.');
}
$action = $argv[1] ?? '';
if (!in_array($action, ['install', 'activate'], true)) {
    throw new InvalidArgumentException('Expected install or activate.');
}
chdir('/var/www/html');
ob_start();
require 'vendor/composer/vendor/autoload.php';
$startup = new \ILIAS\Cron\CLI\StartUp('h5pdev', 'root');
$startup->authenticate();
$exit_code = 0;
try {
    global $DIC;
    if (!str_starts_with((new ilSetting())->get('ilias_version'), '11.')) {
        throw new RuntimeException('Expected ILIAS 11.');
    }
    $plugin = $DIC['component.factory']->getPlugin('xhfp');
    if ($action === 'install') {
        $plugin->install();
        if (!$plugin->update()) {
            throw new RuntimeException('Plugin installation failed.');
        }
    } elseif (!$plugin->activate()) {
        throw new RuntimeException('Plugin activation failed.');
    }
    echo "ILIAS11_PLUGIN_OK=$action\n";
} catch (Throwable $e) {
    fwrite(STDERR, (string) $e . "\n");
    $exit_code = 1;
} finally {
    $startup->logout();
    ob_end_flush();
}
exit($exit_code);
