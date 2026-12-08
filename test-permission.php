<?php

$path = __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap' . DIRECTORY_SEPARATOR . 'cache';

echo "Path: " . $path . PHP_EOL;
echo "Directory: ";
var_dump(is_dir($path));

clearstatcache(true, $path);

echo "Writable: ";
var_dump(is_writable($path));

echo "Write test: ";
$file = $path . DIRECTORY_SEPARATOR . 'probe.txt';
var_dump(file_put_contents($file, 'test'));

if (file_exists($file)) {
    unlink($file);
}
