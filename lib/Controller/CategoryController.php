<?php
declare(strict_types=1);

namespace OCA\FoodList\Controller;

use OCA\FoodList\Service\CategoryService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

class CategoryController extends Controller {
	private CategoryService $service;

	public function __construct(string $appName, IRequest $request, CategoryService $service) {
		parent::__construct($appName, $request);
		$this->service = $service;
	}

	/**
	 * @NoAdminRequired
	 */
	public function index(): DataResponse {
		return new DataResponse($this->service->findAll());
	}

	/**
	 * @NoAdminRequired
	 */
	public function create(): DataResponse {
		$data = $this->request->getParams();
		return new DataResponse($this->service->create(
			$data['name'] ?? '',
			$data['color'] ?? '#3b82f6'
		));
	}
}

