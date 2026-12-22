<?php

declare(strict_types=1);

return [
	'routes' => [
		['name' => 'history#get', 'url' => '/api/history', 'verb' => 'GET'],
		['name' => 'settings#save', 'url' => '/api/settings', 'verb' => 'PUT'],
		['name' => 'settings#searchGroups', 'url' => '/api/groups', 'verb' => 'GET'],
		['name' => 'maintenance#status', 'url' => '/api/status', 'verb' => 'GET'],
		['name' => 'maintenance#baseline', 'url' => '/api/baseline', 'verb' => 'POST'],
		['name' => 'maintenance#importActivity', 'url' => '/api/import-activity', 'verb' => 'POST'],
	],
];
