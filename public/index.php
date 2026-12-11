<?php
declare(strict_types=1);

$root = dirname(__DIR__);

require_once $root . '/vendor/autoload.php';

require_once $root . '/controllers/CustomerController.php';
require_once $root . '/controllers/ProductController.php';
require_once $root . '/controllers/AuthController.php';
require_once $root . '/controllers/StudioController.php';
require_once $root . '/controllers/EquipmentController.php';
require_once $root . '/controllers/ProfileController.php';
require_once $root . '/controllers/ReservationController.php';
require_once $root . '/controllers/RateController.php';
require_once $root . '/controllers/ServiceController.php';
require_once $root . '/controllers/DashboardController.php';
require_once $root . '/controllers/AdminController.php';

$customerController = new CustomerController();
$productController = new ProductController();
$authController = new AuthController();
$studioController = new StudioController();
$equipmentController = new EquipmentController();
$profileController = new ProfileController();
$reservationController = new ReservationController();
$rateController = new RateController();
$serviceController = new ServiceController();
$dashboardController = new DashboardController();
$adminController = new AdminController();

AuthController::startSession();

Flight::map('notFound', function () use ($root): void {
    Flight::response()->status(404);
    require $root . '/views/errors/not_found.php';
});

Flight::map('error', function (Throwable $exception) use ($root): void {
    error_log($exception->getMessage());
    Flight::response()->status(500);
    require $root . '/views/errors/internal.php';
});

Flight::route('/', function () use ($root) {
    require $root . '/views/home.php';
});

Flight::route('/clients', [$customerController, 'index']);
<<<<<<< HEAD
Flight::route('GET /clients/supprimes', [$customerController, 'deletedIndex']);
Flight::route('POST /clients/supprimes/@id', [$customerController, 'hardDelete']);
=======
Flight::route('GET /produits', [$productController, 'index']);
Flight::route('GET|POST /produits/nouveau', [$productController, 'create']);
Flight::route('GET|POST /produits/@id/modifier', [$productController, 'edit']);
Flight::route('GET /produits/@id', [$productController, 'show']);
>>>>>>> c9d477ea8fc022f98e5a0a56692e780246c1c6ba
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
Flight::route('GET|POST /reservations/@id/modifier', [$reservationController, 'edit']);
Flight::route('GET /reservations/@id', [$reservationController, 'show']);
Flight::route('POST /reservations/@id/statut', [$reservationController, 'updateStatus']);
Flight::route('POST /reservations/@id/annuler', [$reservationController, 'cancelOwn']);
Flight::route('GET|POST /reservations/indisponibilites', [$reservationController, 'availabilityBlocks']);
Flight::route('POST /reservations/indisponibilites/@id/supprimer', [$reservationController, 'deleteAvailabilityBlock']);
Flight::route('GET|POST /admin/tarifs', [$rateController, 'index']);
Flight::route('POST /admin/tarifs/@scope/@id/supprimer', [$rateController, 'delete']);
Flight::route('GET|POST /admin/prestations', [$serviceController, 'index']);
Flight::route('GET /admin/prestations/@id', [$serviceController, 'show']);
Flight::route('GET|POST /admin/prestations/@id/modifier', [$serviceController, 'edit']);
Flight::route('GET /admin/tableau-de-bord', [$dashboardController, 'index']);
Flight::route('POST /admin/prestations/@id/statut', [$serviceController, 'toggle']);
Flight::route('GET /reservations/tarif', [$rateController, 'quote']);
Flight::route('GET|POST /inscription', [$authController, 'register']);
Flight::route('GET|POST /connexion', [$authController, 'login']);
Flight::route('GET|POST /connexion/equipe', [$authController, 'staffLogin']);
Flight::route('POST /deconnexion', [$authController, 'logout']);
Flight::route('GET|POST /mot-de-passe-oublie', [$authController, 'forgotPassword']);
Flight::route('GET|POST /reinitialiser', [$authController, 'resetPassword']);
Flight::route('GET /verifier-email', [$authController, 'verifyEmail']);
Flight::route('POST /renvoyer-verification', [$authController, 'resendVerification']);
Flight::route('GET|POST /admin/roles', [$adminController, 'roles']);
Flight::route('GET /admin/journal', [$adminController, 'journal']);

Flight::start();
