<?php

use CodeIgniter\Router\RouteCollection;

$routes->get('/', 'Forecast::index');
$routes->get('import', 'Forecast::import');
$routes->post('import/upload', 'Forecast::upload');
$routes->post('import/save', 'Forecast::save');
$routes->get('import/cancel', 'Forecast::cancel');
$routes->post('import/reset', 'Forecast::reset');
$routes->get('customer', 'Forecast::customer');
$routes->get('combine', 'Forecast::combine');
$routes->get('part', 'Forecast::part');
$routes->get('download/(:segment)', 'Forecast::download/$1');
