<?php
declare(strict_types=1);

namespace OCA\FoodList\Controller;

use OCA\FoodList\Service\ItemService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

class ItemController extends Controller {
	private ItemService $service;

	public function __construct(string $appName, IRequest $request, ItemService $service) {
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
			isset($data['category_id']) ? (int)$data['category_id'] : null,
			$data['icon'] ?? 'box',
			isset($data['estimated_days']) ? (int)$data['estimated_days'] : null
		));
	}

	/**
	 * @NoAdminRequired
	 */
	public function update(int $id): DataResponse {
		$data = $this->request->getParams();
		$updateData = [];
		if (isset($data['name'])) {
			$updateData['name'] = $data['name'];
		}
		if (isset($data['category_id'])) {
			$updateData['category_id'] = (int)$data['category_id'];
		}
		if (isset($data['icon'])) {
			$updateData['icon'] = $data['icon'];
		}
		if (isset($data['estimated_days'])) {
			$updateData['estimated_days'] = (int)$data['estimated_days'];
		}
		return new DataResponse($this->service->update($id, $updateData));
	}

	/**
	 * @NoAdminRequired
	 */
	public function delete(int $id): DataResponse {
		$this->service->delete($id);
		return new DataResponse([]);
	}

	/**
	 * @NoAdminRequired
	 */
	public function reset(int $id): DataResponse {
		return new DataResponse($this->service->reset($id));
	}
}

