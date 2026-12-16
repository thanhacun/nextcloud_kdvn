<?php

declare(strict_types=1);

return [
	'routes' => [
		['name' => 'page#box', 'url' => '/b/{slug}', 'verb' => 'GET', 'requirements' => ['slug' => '[a-z0-9-]+']],
		['name' => 'reader#index', 'url' => '/read', 'verb' => 'GET'],
		['name' => 'reader#opinions', 'url' => '/b/{slug}/opinions', 'verb' => 'GET', 'requirements' => ['slug' => '[a-z0-9-]+']],
		['name' => 'reader#items', 'url' => '/api/b/{slug}/items', 'verb' => 'GET', 'requirements' => ['slug' => '[a-z0-9-]+']],
		['name' => 'reader#export', 'url' => '/api/b/{slug}/export', 'verb' => 'GET', 'requirements' => ['slug' => '[a-z0-9-]+']],
		['name' => 'reader#update', 'url' => '/api/items/{id}', 'verb' => 'POST', 'requirements' => ['id' => '\\d+']],
		['name' => 'api#submit', 'url' => '/api/b/{slug}/submit', 'verb' => 'POST', 'requirements' => ['slug' => '[a-z0-9-]+']],
		['name' => 'settings_api#save', 'url' => '/api/boxes', 'verb' => 'POST'],
		['name' => 'settings_api#sticky', 'url' => '/api/sticky', 'verb' => 'POST'],
	],
];
