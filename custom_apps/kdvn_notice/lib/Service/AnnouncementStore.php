<?php

declare(strict_types=1);

namespace OCA\KdvnNotice\Service;

use OCP\AppFramework\Utility\ITimeFactory;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

class AnnouncementStore {
	private const TABLE = 'kdvn_notice_items';
	public const LEVELS = ['info', 'warn', 'urgent'];

	public function __construct(
		private IDBConnection $db,
		private ITimeFactory $time,
	) {
	}

	/** @return list<array> newest first, for the admin page */
	public function all(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from(self::TABLE)->orderBy('starts_at', 'DESC')->setMaxResults(200);
		return array_map([$this, 'map'], $qb->executeQuery()->fetchAll());
	}

	/** @return list<array> those running now, urgent first, then oldest start first */
	public function active(): array {
		$now = $this->time->getTime();
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from(self::TABLE)
			->where($qb->expr()->lte('starts_at', $qb->createNamedParameter($now, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->orX(
				$qb->expr()->isNull('ends_at'),
				$qb->expr()->gte('ends_at', $qb->createNamedParameter($now, IQueryBuilder::PARAM_INT)),
			))
			->orderBy('starts_at', 'ASC')->setMaxResults(10);
		$rows = array_map([$this, 'map'], $qb->executeQuery()->fetchAll());
		usort($rows, fn ($a, $b) => array_search($b['level'], self::LEVELS, true) <=> array_search($a['level'], self::LEVELS, true));
		return $rows;
	}

	/** @throws \InvalidArgumentException with a message safe to show to the admin */
	public function save(?int $id, string $level, string $textJa, string $textVi, string $url, ?int $startsAt, ?int $endsAt): array {
		if (!in_array($level, self::LEVELS, true)) {
			throw new \InvalidArgumentException('Unknown level.');
		}
		$textJa = mb_substr(trim($textJa), 0, 400);
		$textVi = mb_substr(trim($textVi), 0, 400);
		if ($textJa === '' && $textVi === '') {
			throw new \InvalidArgumentException('Write the text in Vietnamese or Japanese.');
		}
		$url = trim($url);
		if ($url !== '' && !preg_match('#^(https://|/)#', $url)) {
			throw new \InvalidArgumentException('The link must start with https:// or /.');
		}
		$now = $this->time->getTime();
		$startsAt = $startsAt && $startsAt > 0 ? $startsAt : $now;
		$endsAt = $endsAt && $endsAt > 0 ? $endsAt : null;
		if ($endsAt !== null && $endsAt < $startsAt) {
			throw new \InvalidArgumentException('The end must be after the start.');
		}
		$qb = $this->db->getQueryBuilder();
		if ($id === null) {
			$qb->insert(self::TABLE)->values([
				'level' => $qb->createNamedParameter($level),
				'text_ja' => $qb->createNamedParameter($textJa),
				'text_vi' => $qb->createNamedParameter($textVi),
				'url' => $qb->createNamedParameter(mb_substr($url, 0, 500)),
				'starts_at' => $qb->createNamedParameter($startsAt, IQueryBuilder::PARAM_INT),
				'ends_at' => $qb->createNamedParameter($endsAt, $endsAt === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_INT),
				'created_at' => $qb->createNamedParameter($now, IQueryBuilder::PARAM_INT),
			])->executeStatement();
			$id = $qb->getLastInsertId();
		} else {
			$n = $qb->update(self::TABLE)
				->set('level', $qb->createNamedParameter($level))
				->set('text_ja', $qb->createNamedParameter($textJa))
				->set('text_vi', $qb->createNamedParameter($textVi))
				->set('url', $qb->createNamedParameter(mb_substr($url, 0, 500)))
				->set('starts_at', $qb->createNamedParameter($startsAt, IQueryBuilder::PARAM_INT))
				->set('ends_at', $qb->createNamedParameter($endsAt, $endsAt === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_INT))
				->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
				->executeStatement();
			if ($n === 0) {
				throw new \InvalidArgumentException('Announcement not found.');
			}
		}
		return ['id' => $id];
	}

	public function delete(int $id): bool {
		$qb = $this->db->getQueryBuilder();
		$qb->delete(self::TABLE)->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $qb->executeStatement() > 0;
	}

	private function map(array $r): array {
		return [
			'id' => (int)$r['id'], 'level' => $r['level'], 'textJa' => (string)$r['text_ja'], 'textVi' => (string)$r['text_vi'],
			'url' => (string)$r['url'], 'startsAt' => (int)$r['starts_at'], 'endsAt' => $r['ends_at'] === null ? null : (int)$r['ends_at'],
		];
	}
}
