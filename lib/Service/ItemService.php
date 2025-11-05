<?php
declare(strict_types=1);

namespace OCA\FoodList\Service;

use OCP\IDBConnection;
use OCP\IUserSession;

class ItemService {
	private IDBConnection $db;
	private ?string $userId;

	public function __construct(IDBConnection $db, IUserSession $userSession) {
		$this->db = $db;
		$this->userId = $userSession->getUser()?->getUID();
	}

	public function findAll(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('foodlist_items')
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($this->userId)))
			->orderBy('name', 'ASC');

		$result = $qb->executeQuery();
		$items = $result->fetchAll();
		$result->closeCursor();

		return array_map(function($item) {
			return [
				'id' => (int)$item['id'],
				'name' => $item['name'],
				'category_id' => $item['category_id'] ? (int)$item['category_id'] : null,
				'icon' => $item['icon'],
				'date_added' => $item['date_added'],
				'estimated_days' => $item['estimated_days'] ? (int)$item['estimated_days'] : null,
				'average_days' => $item['average_days'] ? (float)$item['average_days'] : null,
			];
		}, $items);
	}

	public function find(int $id): ?array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('foodlist_items')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, \PDO::PARAM_INT)))
			->andWhere($qb->expr()->eq('user_id', $qb->createNamedParameter($this->userId)));

		$result = $qb->executeQuery();
		$item = $result->fetch();
		$result->closeCursor();

		if (!$item) {
			return null;
		}

		return [
			'id' => (int)$item['id'],
			'name' => $item['name'],
			'category_id' => $item['category_id'] ? (int)$item['category_id'] : null,
			'icon' => $item['icon'],
			'date_added' => $item['date_added'],
			'estimated_days' => $item['estimated_days'] ? (int)$item['estimated_days'] : null,
			'average_days' => $item['average_days'] ? (float)$item['average_days'] : null,
		];
	}

	public function create(string $name, ?int $categoryId, string $icon, ?int $estimatedDays): array {
		$qb = $this->db->getQueryBuilder();
		$qb->insert('foodlist_items')
			->values([
				'user_id' => $qb->createNamedParameter($this->userId),
				'name' => $qb->createNamedParameter($name),
				'category_id' => $qb->createNamedParameter($categoryId, \PDO::PARAM_INT),
				'icon' => $qb->createNamedParameter($icon),
				'date_added' => $qb->createNamedParameter(date('Y-m-d H:i:s')),
				'estimated_days' => $qb->createNamedParameter($estimatedDays, \PDO::PARAM_INT),
			]);

		$qb->executeStatement();
		$id = $qb->getLastInsertId();

		return $this->find((int)$id);
	}

	public function update(int $id, array $data): array {
		$qb = $this->db->getQueryBuilder();
		$qb->update('foodlist_items')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, \PDO::PARAM_INT)))
			->andWhere($qb->expr()->eq('user_id', $qb->createNamedParameter($this->userId)));

		if (isset($data['name'])) {
			$qb->set('name', $qb->createNamedParameter($data['name']));
		}
		if (isset($data['category_id'])) {
			$qb->set('category_id', $qb->createNamedParameter($data['category_id'], \PDO::PARAM_INT));
		}
		if (isset($data['icon'])) {
			$qb->set('icon', $qb->createNamedParameter($data['icon']));
		}
		if (isset($data['estimated_days'])) {
			$qb->set('estimated_days', $qb->createNamedParameter($data['estimated_days'], \PDO::PARAM_INT));
		}

		$qb->executeStatement();
		return $this->find($id);
	}

	public function delete(int $id): void {
		$qb = $this->db->getQueryBuilder();
		$qb->delete('foodlist_items')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, \PDO::PARAM_INT)))
			->andWhere($qb->expr()->eq('user_id', $qb->createNamedParameter($this->userId)));

		$qb->executeStatement();
	}

	public function reset(int $id): array {
		$item = $this->find($id);
		if (!$item) {
			throw new \Exception('Item not found');
		}

		$oldDate = new \DateTime($item['date_added']);
		$newDate = new \DateTime();
		$daysUsed = $oldDate->diff($newDate)->days;

		// Save to history
		$qb = $this->db->getQueryBuilder();
		$qb->insert('foodlist_history')
			->values([
				'item_id' => $qb->createNamedParameter($id, \PDO::PARAM_INT),
				'date_added' => $qb->createNamedParameter($item['date_added']),
				'date_reset' => $qb->createNamedParameter($newDate->format('Y-m-d H:i:s')),
				'days_used' => $qb->createNamedParameter($daysUsed, \PDO::PARAM_INT),
			]);
		$qb->executeStatement();

		// Calculate new average
		$history = $this->getHistory($id);
		$avgDays = null;
		if (count($history) >= 2) {
			$totalDays = array_sum(array_column($history, 'days_used'));
			$avgDays = round($totalDays / count($history), 1);
		}

		// Update item
		$qb = $this->db->getQueryBuilder();
		$qb->update('foodlist_items')
			->set('date_added', $qb->createNamedParameter($newDate->format('Y-m-d H:i:s')))
			->set('average_days', $qb->createNamedParameter($avgDays))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, \PDO::PARAM_INT)))
			->andWhere($qb->expr()->eq('user_id', $qb->createNamedParameter($this->userId)));

		$qb->executeStatement();

		return $this->find($id);
	}

	private function getHistory(int $itemId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('days_used')
			->from('foodlist_history')
			->where($qb->expr()->eq('item_id', $qb->createNamedParameter($itemId, \PDO::PARAM_INT)))
			->orderBy('date_reset', 'DESC');

		$result = $qb->executeQuery();
		$history = $result->fetchAll();
		$result->closeCursor();

		return array_map(function($entry) {
			return ['days_used' => (int)$entry['days_used']];
		}, $history);
	}
}

