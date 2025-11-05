<?php
declare(strict_types=1);

namespace OCA\FoodList\Service;

use OCP\IDBConnection;
use OCP\IUserSession;

class CategoryService {
	private IDBConnection $db;
	private ?string $userId;

	public function __construct(IDBConnection $db, IUserSession $userSession) {
		$this->db = $db;
		$this->userId = $userSession->getUser()?->getUID();
	}

	public function findAll(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('foodlist_categories')
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($this->userId)))
			->orderBy('name', 'ASC');

		$result = $qb->executeQuery();
		$categories = $result->fetchAll();
		$result->closeCursor();

		return array_map(function($category) {
			return [
				'id' => (int)$category['id'],
				'name' => $category['name'],
				'color' => $category['color'],
			];
		}, $categories);
	}

	public function create(string $name, string $color = '#3b82f6'): array {
		$qb = $this->db->getQueryBuilder();
		$qb->insert('foodlist_categories')
			->values([
				'user_id' => $qb->createNamedParameter($this->userId),
				'name' => $qb->createNamedParameter($name),
				'color' => $qb->createNamedParameter($color),
			]);

		$qb->executeStatement();
		$id = $qb->getLastInsertId();

		return [
			'id' => (int)$id,
			'name' => $name,
			'color' => $color,
		];
	}
}

