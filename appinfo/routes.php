<?php
declare(strict_types=1);

return [
	'resources' => [
		'item' => ['url' => '/api/items'],
		'category' => ['url' => '/api/categories']
	],
	'routes' => [
		[
			'name' => 'page#index',
			'url' => '/',
			'verb' => 'GET'
		],
		[
			'name' => 'item#index',
			'url' => '/api/items',
			'verb' => 'GET'
		],
		[
			'name' => 'item#create',
			'url' => '/api/items',
			'verb' => 'POST'
		],
		[
			'name' => 'item#update',
			'url' => '/api/items/{id}',
			'verb' => 'PUT'
		],
		[
			'name' => 'item#delete',
			'url' => '/api/items/{id}',
			'verb' => 'DELETE'
		],
		[
			'name' => 'item#reset',
			'url' => '/api/items/{id}/reset',
			'verb' => 'POST'
		],
		[
			'name' => 'category#index',
			'url' => '/api/categories',
			'verb' => 'GET'
		],
		[
			'name' => 'category#create',
			'url' => '/api/categories',
			'verb' => 'POST'
		]
	]
];
