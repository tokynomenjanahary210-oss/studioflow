
<?php
require 'vendor/autoload.php';

require_once __DIR__ . '/controllers/CustomerController.php';

$customerController = new CustomerController();

Flight::route('/', function () {
    echo 'Hello StudioFlow !';
});

Flight::route('/bonjour/@nom', function ($nom) {
    echo "Bonjour $nom, bienvenue au studio.";
});

Flight::route('/clients', [$customerController, 'index']);

Flight::start();
