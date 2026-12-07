<?php
require 'vendor/autoload.php';

Flight::route('/', function () {
    echo 'Hello StudioFlow !';
});

Flight::route('/bonjour/@nom', function ($nom) {
    echo "Bonjour $nom, bienvenue au studio.";
});

Flight::start();