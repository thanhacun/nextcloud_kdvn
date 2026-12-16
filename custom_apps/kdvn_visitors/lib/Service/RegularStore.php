<?php

declare(strict_types=1);

namespace OCA\KdvnVisitors\Service;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/** All SQL for the kdvnv_regulars table (permanent QR cards of regular visitors). */
class RegularStore {
	private const TABLE = 'kdvnv_regulars';
	private const INT_COLUMNS = ['id', 'building_id', 'valid_until', 'created_at', 'ended_at', 'last_used_at'];

	public function __construct(
		private IDBConnection $db,
	) {
	}

	public function insert(array $values): int {
		$qb = $this->db->getQueryBuilder();
		$qb->insert(self::TABLE);
		foreach ($values as $column => $value) {
			$qb->setValue($column, $qb->createNamedParameter($value, $this->type($value)));
		}
		$qb->executeStatement();
		return $qb->getLastInsertId();
	}

	public function update(int $id, array $values): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update(self::TABLE);
		foreach ($values as $column => $value) {
			$qb->set($column, $qb->createNamedParameter($value, $this->type($value)));
		}
		$qb->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		$qb->executeStatement();
	}

	public function find(int $id): ?array {
		return $this->findOneBy('id', $id, IQueryBuilder::PARAM_INT);
	}

	public function findByHash(string $hash): ?array {
		return $this->findOneBy('token_hash', $hash, IQueryBuilder::PARAM_STR);
	}

	/** @return array[] */
	public function listAll(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from(self::TABLE)->orderBy('name', 'ASC')->setMaxResults(1000);
		return $this->fetch($qb);
	}

	public function countActive(): int {
		$qb = $this->db->getQueryBuilder();
		$qb->select($qb->func()->count('*', 'n'))->from(self::TABLE)
			->where($qb->expr()->eq('status', $qb->createNamedParameter('active')));
		return (int)$qb->executeQuery()->fetchOne();
	}

	/** Deletes cards that expired or were withdrawn before $before. Returns how many. */
	public function deleteEndedBefore(int $before): int {
		$qb = $this->db->getQueryBuilder();
		$qb->delete(self::TABLE)->where($qb->expr()->orX(
			$qb->expr()->lt('valid_until', $qb->createNamedParameter($before, IQueryBuilder::PARAM_INT)),
			$qb->expr()->andX(
				$qb->expr()->eq('status', $qb->createNamedParameter('withdrawn')),
				$qb->expr()->lt('ended_at', $qb->createNamedParameter($before, IQueryBuilder::PARAM_INT)),
			),
		));
		return $qb->executeStatement();
	}

	private function findOneBy(string $column, int|string $value, int $type): ?array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from(self::TABLE)->where($qb->expr()->eq($column, $qb->createNamedParameter($value, $type)))->setMaxResults(1);
		return $this->fetch($qb)[0] ?? null;
	}

	private function fetch(IQueryBuilder $qb): array {
		$rows = $qb->executeQuery()->fetchAll();
		return array_map(function (array $row) {
			foreach (self::INT_COLUMNS as $column) {
				if (array_key_exists($column, $row) && $row[$column] !== null) {
					$row[$column] = (int)$row[$column];
				}
			}
			return $row;
		}, $rows);
	}

	private function type(mixed $value): int {
		return match (true) {
			is_int($value) => IQueryBuilder::PARAM_INT,
			$value === null => IQueryBuilder::PARAM_NULL,
			default => IQueryBuilder::PARAM_STR,
		};
	}
}
