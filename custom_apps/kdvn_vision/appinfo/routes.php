<?php

declare(strict_types=1);

return [
	'routes' => [
		['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
		['name' => 'page#edit', 'url' => '/edit', 'verb' => 'GET'],
		['name' => 'settings_api#save', 'url' => '/api/settings', 'verb' => 'POST'],
		['name' => 'api#switches', 'url' => '/api/switches', 'verb' => 'POST'],
		['name' => 'api#list', 'url' => '/api/versions', 'verb' => 'GET'],
		['name' => 'api#get', 'url' => '/api/versions/{id}', 'verb' => 'GET'],
		['name' => 'api#save', 'url' => '/api/versions', 'verb' => 'POST'],
		['name' => 'api#publish', 'url' => '/api/versions/{id}/publish', 'verb' => 'POST'],
		['name' => 'api#delete', 'url' => '/api/versions/{id}', 'verb' => 'DELETE'],
	],
];
