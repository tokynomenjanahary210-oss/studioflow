
<?php
require 'vendor/autoload.php';

require_once __DIR__ . '/controllers/CustomerController.php';
require_once __DIR__ . '/controllers/ProductController.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/StudioController.php';
require_once __DIR__ . '/controllers/EquipmentController.php';
require_once __DIR__ . '/controllers/ProfileController.php';
require_once __DIR__ . '/controllers/ReservationController.php';
require_once __DIR__ . '/controllers/RateController.php';
require_once __DIR__ . '/controllers/ServiceController.php';

$customerController = new CustomerController();
$productController = new ProductController();
$authController = new AuthController();
$studioController = new StudioController();
$equipmentController = new EquipmentController();
$profileController = new ProfileController();
$reservationController = new ReservationController();
$rateController = new RateController();
$serviceController = new ServiceController();
AuthController::startSession();

Flight::route('/', function () {
    require __DIR__ . '/views/home.php';
});

Flight::route('/bonjour/@nom', function ($nom) {
    echo "Bonjour $nom, bienvenue au studio.";
});

Flight::route('/clients', [$customerController, 'index']);
Flight::route('GET /produits', [$productController, 'index']);
Flight::route('GET /produits/nouveau', [$productController, 'create']);
Flight::route('POST /produits/nouveau', [$productController, 'create']);
Flight::route('GET /produits/@id/modifier', [$productController, 'edit']);
Flight::route('POST /produits/@id/modifier', [$productController, 'edit']);
Flight::route('GET /produits/@id', [$productController, 'show']);
Flight::route('GET|POST /clients/nouveau', [$customerController, 'create']);
Flight::route('GET|POST /clients/@id/modifier', [$customerController, 'edit']);
Flight::route('POST /clients/@id/supprimer', [$customerController, 'delete']);
Flight::route('/clients/@id', [$customerController, 'show']);
Flight::route('/studios', [$studioController, 'index']);
Flight::route('/studios/@code', [$studioController, 'show']);
Flight::route('GET|POST /admin/equipements', [$equipmentController, 'index']);
Flight::route('POST /admin/equipements/@roomId/@equipmentId/supprimer', [$equipmentController, 'remove']);
Flight::route('GET|POST /mon-compte', [$profileController, 'index']);
Flight::route('GET /reservations', [$reservationController, 'index']);
Flight::route('GET|POST /reservations/nouvelle', [$reservationController, 'createForStaff']);
Flight::route('GET|POST /reservations/nouvelle/@roomId', [$reservationController, 'create']);
Flight::route('POST /reservations/@id/statut', [$reservationController, 'updateStatus']);
Flight::route('POST /reservations/@id/annuler', [$reservationController, 'cancelOwn']);
Flight::route('GET|POST /reservations/indisponibilites', [$reservationController, 'availabilityBlocks']);
Flight::route('POST /reservations/indisponibilites/@id/supprimer', [$reservationController, 'deleteAvailabilityBlock']);
Flight::route('GET|POST /admin/tarifs', [$rateController, 'index']);
Flight::route('POST /admin/tarifs/@scope/@id/supprimer', [$rateController, 'delete']);
Flight::route('GET|POST /admin/prestations', [$serviceController, 'index']);
Flight::route('POST /admin/prestations/@id/statut', [$serviceController, 'toggle']);
Flight::route('GET /reservations/tarif', [$rateController, 'quote']);
Flight::route('GET|POST /inscription', [$authController, 'register']);
Flight::route('GET|POST /connexion', [$authController, 'login']);
Flight::route('GET|POST /connexion/equipe', [$authController, 'staffLogin']);
Flight::route('POST /deconnexion', [$authController, 'logout']);

Flight::start();
