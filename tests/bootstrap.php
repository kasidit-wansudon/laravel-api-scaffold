<?php

// A file and not ":memory:", because RaceTest starts other processes that need the same database.
array_map(unlink(...), glob(__DIR__.'/../database/testing.sqlite*'));
touch(__DIR__.'/../database/testing.sqlite');

require __DIR__.'/../vendor/autoload.php';
