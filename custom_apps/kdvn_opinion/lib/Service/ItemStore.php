<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Service;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/** Writes opinions and, for the reader routes only, reads them. Callers must have checked Access::isReader() for the box. */
class ItemStore {
	public function __construct(
		private IDBConnection $db,
	) {
	}

	/**
	 * Store one opinion. PRIVACY: for an anonymous opinion pass $uid = null; the row then has no account, and a date
	 * without a time of day (UTC midnight). Nothing else about the sender (IP, browser) is ever stored.
	 */
	public function add(int $boxId, ?string $topic, ?string $topicOther, string $text, ?string $uid): void {
		$anonymous = $uid === null;
		$now = time();
		$createdAt = $anonymous ? $now - ($now % 86400) : $now;
		$qb = $this->db->getQueryBuilder();
		$qb->insert('kdvno_items')->values([
			'box_id' => $qb->createNamedParameter($boxId, IQueryBuilder::PARAM_INT),
			'topic' => $qb->createNamedParameter($topic),
			'topic_other' => $qb->createNamedParameter($topicOther),
			'body' => $qb->createNamedParameter($text),
			'anonymous' => $qb->createNamedParameter($anonymous ? 1 : 0, IQueryBuilder::PARAM_INT),
			'submitter_uid' => $qb->createNamedParameter($uid),
			'created_at' => $qb->createNamedParameter($createdAt, IQueryBuilder::PARAM_INT),
			'status' => $qb->createNamedParameter('new'),
		]);
		$qb->executeStatement();
	}

	public const STATUSES = ['new', 'progress', 'done'];
	public const OTHER = '__other__';

	/**
	 * Opinions of one box, newest first by stored time, at most $limit. Order inside a day is set by the caller.
	 * @param array{status?: string, topic?: string, from?: int, to?: int} $filter from/to are unix times (inclusive)
	 * @return list<array<string, mixed>>
	 */
	public function rows(int $boxId, array $filter, int $limit): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from('kdvno_items')
			->where($qb->expr()->eq('box_id', $qb->createNamedParameter($boxId, IQueryBuilder::PARAM_INT)));
		if (($filter['status'] ?? '') !== '' && in_array($filter['status'], self::STATUSES, true)) {
			$qb->andWhere($qb->expr()->eq('status', $qb->createNamedParameter($filter['status'])));
		}
		if (($filter['topic'] ?? '') === self::OTHER) {
			$qb->andWhere($qb->expr()->isNotNull('topic_other'));
		} elseif (($filter['topic'] ?? '') !== '') {
			$qb->andWhere($qb->expr()->eq('topic', $qb->createNamedParameter($filter['topic'])));
		}
		if (isset($filter['from'])) {
			$qb->andWhere($qb->expr()->gte('created_at', $qb->createNamedParameter($filter['from'], IQueryBuilder::PARAM_INT)));
		}
		if (isset($filter['to'])) {
			$qb->andWhere($qb->expr()->lte('created_at', $qb->createNamedParameter($filter['to'], IQueryBuilder::PARAM_INT)));
		}
		$qb->orderBy('created_at', 'DESC')->setMaxResults($limit);
		$res = $qb->executeQuery();
		$out = [];
		while ($row = $res->fetch()) {
			$out[] = $this->toArray($row);
		}
		$res->closeCursor();
		return $out;
	}

	public function find(int $id): ?array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from('kdvno_items')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		$res = $qb->executeQuery();
		$row = $res->fetch();
		$res->closeCursor();
		return $row === false ? null : $this->toArray($row);
	}

	/** @return array{new: int, progress: int, done: int} */
	public function counts(int $boxId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('status')->selectAlias($qb->func()->count('*'), 'n')->from('kdvno_items')
			->where($qb->expr()->eq('box_id', $qb->createNamedParameter($boxId, IQueryBuilder::PARAM_INT)))
			->groupBy('status');
		$res = $qb->executeQuery();
		$out = ['new' => 0, 'progress' => 0, 'done' => 0];
		while ($row = $res->fetch()) {
			if (isset($out[$row['status']])) {
				$out[$row['status']] = (int)$row['n'];
			}
		}
		$res->closeCursor();
		return $out;
	}

	/**
	 * Opinions still "new" that arrived after the item id $afterId (ids only grow), for the daily notification.
	 * @return array{count: int, max: int}
	 */
	public function countNewAfter(int $boxId, int $afterId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->selectAlias($qb->func()->count('*'), 'n')->selectAlias($qb->func()->max('id'), 'm')->from('kdvno_items')
			->where($qb->expr()->eq('box_id', $qb->createNamedParameter($boxId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('status', $qb->createNamedParameter('new')))
			->andWhere($qb->expr()->gt('id', $qb->createNamedParameter($afterId, IQueryBuilder::PARAM_INT)));
		$res = $qb->executeQuery();
		$row = $res->fetch();
		$res->closeCursor();
		return ['count' => (int)($row['n'] ?? 0), 'max' => (int)($row['m'] ?? 0)];
	}

	public function update(int $id, string $status, string $note): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update('kdvno_items')
			->set('status', $qb->createNamedParameter($status))
			->set('note', $qb->createNamedParameter($note === '' ? null : $note))
			->set('handled_at', $qb->createNamedParameter($status === 'new' ? null : time(), IQueryBuilder::PARAM_INT))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		$qb->executeStatement();
	}

	/** @param array<string, mixed> $row */
	private function toArray(array $row): array {
		return [
			'id' => (int)$row['id'],
			'boxId' => (int)$row['box_id'],
			'topic' => $row['topic'] === null ? null : (string)$row['topic'],
			'topicOther' => $row['topic_other'] === null ? null : (string)$row['topic_other'],
			'text' => (string)$row['body'],
			'anonymous' => (int)$row['anonymous'] === 1,
			'uid' => $row['submitter_uid'] === null ? null : (string)$row['submitter_uid'],
			'createdAt' => (int)$row['created_at'],
			'status' => (string)$row['status'],
			'note' => (string)($row['note'] ?? ''),
		];
	}
}
