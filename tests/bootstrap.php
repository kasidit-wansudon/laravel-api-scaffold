<?php

// A file and not ":memory:", because RaceTest starts other processes that need the same database.
touch(__DIR__.'/../database/testing.sqlite');

require __DIR__.'/../vendor/autoload.php';
