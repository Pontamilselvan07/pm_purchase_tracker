<?php

// =========================================================
// Routes — URI → Controller@method with middleware
// =========================================================

// ---------- Auth ----------
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->get('/logout', 'AuthController@logout', ['AuthMiddleware']);

// ---------- Dashboard ----------
$router->get('/', 'DashboardController@root');
$router->get('/dashboard', 'DashboardController@index', ['AuthMiddleware']);
$router->get('/admin/dashboard', 'DashboardController@index', ['AdminMiddleware']);
$router->get('/manager/dashboard', 'DashboardController@managerIndex', ['StaffMiddleware']);
$router->get('/customer/dashboard', 'DashboardController@customerIndex', ['CustomerMiddleware']);

// ---------- Users (Admin only) ----------
$router->get('/users', 'UserController@index', ['AdminMiddleware']);
$router->get('/users/create', 'UserController@create', ['AdminMiddleware']);
$router->post('/users/store', 'UserController@store', ['AdminMiddleware']);
$router->get('/users/{id}', 'UserController@show', ['AdminMiddleware']);
$router->get('/users/{id}/edit', 'UserController@edit', ['AdminMiddleware']);
$router->post('/users/{id}/update', 'UserController@update', ['AdminMiddleware']);
$router->post('/users/{id}/delete', 'UserController@destroy', ['AdminMiddleware']);

// ---------- Products (Admin/Manager) ----------
$router->get('/products', 'ProductController@index', ['StaffMiddleware']);
$router->get('/products/create', 'ProductController@create', ['StaffMiddleware']);
$router->post('/products/store', 'ProductController@store', ['StaffMiddleware']);
$router->get('/products/{id}', 'ProductController@show', ['StaffMiddleware']);
$router->get('/products/{id}/edit', 'ProductController@edit', ['StaffMiddleware']);
$router->post('/products/{id}/update', 'ProductController@update', ['StaffMiddleware']);
$router->post('/products/{id}/delete', 'ProductController@destroy', ['StaffMiddleware']);

// ---------- Purchases ----------
// Admin/Manager: any customer. Customer: self only.
$router->get('/purchases', 'PurchaseController@index', ['AuthMiddleware']);
$router->get('/purchases/create', 'PurchaseController@create', ['AuthMiddleware']);
$router->post('/purchases/store', 'PurchaseController@store', ['AuthMiddleware']);
$router->get('/purchases/{id}', 'PurchaseController@show', ['AuthMiddleware']);
// Edit: staff only (admin/manager). Delete: admin only, unsettled only
$router->get('/purchases/{id}/edit', 'PurchaseController@edit', ['StaffMiddleware']);
$router->post('/purchases/{id}/update', 'PurchaseController@update', ['StaffMiddleware']);
$router->post('/purchases/{id}/delete', 'PurchaseController@destroy', ['AdminMiddleware']);

// ---------- Settlements / Invoices ----------
$router->get('/settlements', 'SettlementController@history', ['AuthMiddleware']);
$router->get('/settlements/estimate', 'SettlementController@estimate', ['AuthMiddleware']);
$router->get('/settlements/create', 'SettlementController@create', ['StaffMiddleware']);
$router->post('/settlements/preview', 'SettlementController@preview', ['StaffMiddleware']);
$router->post('/settlements/confirm', 'SettlementController@confirm', ['StaffMiddleware']);
$router->get('/settlements/{id}/view', 'SettlementController@show', ['AuthMiddleware']);
$router->get('/settlements/{id}/download', 'SettlementController@download', ['AuthMiddleware']);

// ---------- Payments (Admin/Manager) ----------
$router->get('/payments/create', 'PaymentController@create', ['StaffMiddleware']);
$router->post('/payments/store', 'PaymentController@store', ['StaffMiddleware']);
$router->get('/payments/{invoice_no}/history', 'PaymentController@history', ['AuthMiddleware']);
