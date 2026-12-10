<?php

declare(strict_types=1);

/**
 * Compiles assets/scss/style.scss → public/css/style.css
 */
require dirname(__DIR__) . '/vendor/autoload.php';

use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\OutputStyle;

$root = dirname(__DIR__);
$inputFile = $root . '/assets/scss/style.scss';
$outputDir = $root . '/public/css';
$outputFile = $outputDir . '/style.css';

if (!is_readable($inputFile)) {
    fwrite(STDERR, "Missing source file: {$inputFile}\n");
    exit(1);
}

if (!is_dir($outputDir) && !mkdir($outputDir, 0755, true) && !is_dir($outputDir)) {
    fwrite(STDERR, "Cannot create directory: {$outputDir}\n");
    exit(1);
}

$compiler = new Compiler();
$compiler->setOutputStyle(OutputStyle::COMPRESSED);

$source = file_get_contents($inputFile);
$css = $compiler->compileString($source, $inputFile)->getCss();

if (file_put_contents($outputFile, $css) === false) {
    fwrite(STDERR, "Failed to write {$outputFile}\n");
    exit(1);
}

echo "Compiled {$outputFile} (" . strlen($css) . " bytes)\n";