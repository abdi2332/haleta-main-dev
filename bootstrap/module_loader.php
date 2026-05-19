<?php

$modules = [];

foreach ($modules as $file) {
    if (file_exists($file)) {
        require_once $file;
    }
}