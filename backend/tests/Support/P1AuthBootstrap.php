<?php

namespace Tests\Support;

use RuntimeException;

// Check opt-in before loading Composer or resolving a connection.
if (getenv('P1_AUTH_HARNESS') !== '1') {
    throw new RuntimeException('P1 auth harness opt-in required.');
}

$target = getenv('P1_FIXTURE_SQLITE');
$root = getenv('P1_AUTH_SCRATCH_ROOT');
$allowedRoot = $root !== false && $root !== '' ? realpath($root) : false;
$parent = $target !== false && $target !== '' ? realpath(dirname($target)) : false;
$parentRoot = $parent !== false ? realpath(dirname($parent)) : false;
if ($allowedRoot === false || ! is_dir($allowedRoot) || $parent === false || $parentRoot !== $allowedRoot
    || ! str_starts_with(basename($parent), 'cu-p1-') || basename($target) !== 'worker.sqlite') {
    throw new RuntimeException('P1 auth harness requires the assigned fresh worker target.');
}

require __DIR__.'/P1FixtureBootstrap.php';
