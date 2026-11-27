<?php
declare(strict_types=1);

use Magento\Framework\Code\Generator\Io;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\TestFramework\Unit\Autoloader\ExtensionAttributesGenerator;
use Magento\Framework\TestFramework\Unit\Autoloader\ExtensionAttributesInterfaceGenerator;
use Magento\Framework\TestFramework\Unit\Autoloader\FactoryGenerator;
use Magento\Framework\TestFramework\Unit\Autoloader\GeneratedClassesAutoloader;

// Standalone checkout (CI) or installed under app/code/Mirjana/BackInStock in a Magento project.
$autoloadFound = false;
foreach ([__DIR__ . '/../vendor/autoload.php', __DIR__ . '/../../../../../vendor/autoload.php'] as $autoload) {
    if (is_file($autoload)) {
        require $autoload;
        $autoloadFound = true;
        break;
    }
}
if (!$autoloadFound) {
    throw new RuntimeException('Composer autoloader not found. Run composer install first.');
}

// Factories and extension attributes are generated classes; build them on the fly like Magento's unit bootstrap.
$generatedCodeAutoloader = new GeneratedClassesAutoloader(
    [new ExtensionAttributesGenerator(), new ExtensionAttributesInterfaceGenerator(), new FactoryGenerator()],
    new Io(new File(), sys_get_temp_dir() . '/mirjana-back-in-stock-generated')
);
spl_autoload_register([$generatedCodeAutoloader, 'load']);

// Same as app/functions.php in a Magento install.
if (!function_exists('__')) {
    function __(...$args): \Magento\Framework\Phrase
    {
        $text = array_shift($args);
        if (!empty($args) && is_array($args[0])) {
            $args = $args[0];
        }
        return new \Magento\Framework\Phrase((string)$text, $args);
    }
}
