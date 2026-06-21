<?php

$auth = new AuthController();

$router->get('/login', [$auth,'login']);
$router->post('/login', [$auth,'login']);

$router->get('/register', [$auth,'register']);
$router->post('/register', [$auth,'register']);

$router->get('/logout', [$auth,'logout']);