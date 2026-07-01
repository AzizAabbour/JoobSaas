<?php

/**
 * JobSaaS Routing Definitions
 */

use App\Router;

$router = new Router();

// Guest Routes
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->get('/register', 'AuthController@showRegister');
$router->post('/register', 'AuthController@register');
$router->get('/logout', 'AuthController@logout');

// Dashboard & General
$router->get('/', 'DashboardController@index');
$router->get('/dashboard', 'DashboardController@index');
$router->get('/analytics', 'DashboardController@analytics');

// Profile & CV Routing
$router->get('/profile', 'ProfileController@index');
$router->post('/profile', 'ProfileController@update');
$router->post('/profile/upload-cv', 'ProfileController@uploadCv');
$router->post('/profile/parse-cv', 'ProfileController@parseCv');

// Companies Routing
$router->get('/companies', 'CompanyController@index');
$router->get('/companies/analyze', 'CompanyController@showAnalyze');
$router->post('/companies/analyze', 'CompanyController@analyze');
$router->get('/companies/{id}', 'CompanyController@show');
$router->post('/companies/{id}/delete', 'CompanyController@delete');

// Jobs Routing
$router->get('/jobs', 'JobController@index');
$router->get('/jobs/create', 'JobController@showCreate');
$router->post('/jobs/create', 'JobController@create');
$router->get('/jobs/{id}', 'JobController@show');
$router->post('/jobs/{id}/analyze', 'JobController@analyze');
$router->post('/jobs/{id}/match', 'JobController@match');
$router->post('/jobs/{id}/generate-letter', 'JobController@generateLetter');
$router->post('/jobs/{id}/delete', 'JobController@delete');

// Applications & Queue Routing
$router->get('/applications', 'ApplicationController@index');
$router->get('/applications/{id}', 'ApplicationController@show');
$router->get('/applications/{id}/download-letter', 'ApplicationController@downloadLetter');
$router->post('/applications/{id}/approve', 'ApplicationController@approve');
$router->post('/applications/{id}/send', 'ApplicationController@send');
$router->post('/applications/{id}/status', 'ApplicationController@updateStatus');
$router->post('/applications/send-all', 'ApplicationController@sendAll');


// Settings & Gmail OAuth Routing
$router->get('/settings', 'SettingsController@index');
$router->post('/settings', 'SettingsController@update');
$router->get('/gmail/connect', 'SettingsController@connectGmail');
$router->get('/gmail/callback', 'SettingsController@gmailCallback');

// Return Router
return $router;
