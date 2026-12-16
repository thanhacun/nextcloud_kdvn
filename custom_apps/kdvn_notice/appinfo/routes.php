<?php

declare(strict_types=1);

return [
	'routes' => [
		['name' => 'api#admin', 'url' => '/api/admin', 'verb' => 'GET'],
		['name' => 'api#saveSettings', 'url' => '/api/settings', 'verb' => 'POST'],
		['name' => 'api#saveAnnouncement', 'url' => '/api/announcements', 'verb' => 'POST'],
		['name' => 'api#deleteAnnouncement', 'url' => '/api/announcements/{id}', 'verb' => 'DELETE'],
	],
];
