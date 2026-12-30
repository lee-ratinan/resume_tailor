<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->get('register', 'Auth::register');
$routes->post('register', 'Auth::create');
$routes->post('logout', 'Auth::logout');

$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Dashboard::index');

    $routes->get('profile', 'Profile::index');
    $routes->post('profile', 'Profile::update');
    $routes->post('profile/password', 'Profile::password');
    $routes->get('profile/picture', 'Profile::picture');
    $routes->post('profile/picture', 'Profile::savePicture');
    $routes->post('profile/picture/delete', 'Profile::deletePicture');

    // Mode 1: master data
    $routes->get('master', 'Master::index');
    $routes->get('master/personal', 'Master::personal');
    $routes->post('master/personal', 'Master::savePersonal');
    $routes->get('master/(:segment)/new', 'Master::form/$1');
    $routes->post('master/(:segment)/new', 'Master::save/$1');
    $routes->get('master/(:segment)/(:num)', 'Master::form/$1/$2');
    $routes->post('master/(:segment)/(:num)', 'Master::save/$1/$2');
    $routes->post('master/(:segment)/(:num)/delete', 'Master::delete/$1/$2');

    // Mode 2: tailoring
    $routes->get('jobs', 'Jobs::index');
    $routes->get('jobs/new', 'Jobs::form');
    $routes->post('jobs/new', 'Jobs::save');
    $routes->get('jobs/(:num)', 'Jobs::show/$1');
    $routes->get('jobs/(:num)/edit', 'Jobs::form/$1');
    $routes->post('jobs/(:num)/edit', 'Jobs::save/$1');
    $routes->post('jobs/(:num)/delete', 'Jobs::delete/$1');
    $routes->get('jobs/(:num)/prompt', 'Jobs::prompt/$1');
    $routes->post('jobs/(:num)/tailor', 'Jobs::tailor/$1');
    $routes->get('resumes/(:num)', 'Resumes::show/$1');
    $routes->post('resumes/(:num)/delete', 'Resumes::delete/$1');
});
