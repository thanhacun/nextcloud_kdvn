<?php

declare(strict_types=1);

namespace OCA\KdvnVision\Service;

use OCP\AppFramework\Utility\ITimeFactory;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCA\KdvnVision\AppInfo\Application;
use OCP\IAppConfig;
use OCP\IDBConnection;

/** Yearly versions of the vision (table kdvn_vision_versions). Content is validated and trimmed here, not in the controllers. */
class VersionStore {
	private const TABLE = 'kdvn_vision_versions';
	private const MAX_ITEMS = 12;
	private const MAX_TEXT = 1500;

	public function __construct(
		private IDBConnection $db,
		private ITimeFactory $time,
		private IAppConfig $config,
	) {
	}

	/** The published version, or null. */
	public function current(): ?array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from(self::TABLE)
			->where($qb->expr()->eq('status', $qb->createNamedParameter('published')))
			->setMaxResults(1);
		$row = $qb->executeQuery()->fetch();
		return $row ? $this->map($row) : null;
	}

	public function find(int $id): ?array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from(self::TABLE)
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		$row = $qb->executeQuery()->fetch();
		return $row ? $this->map($row) : null;
	}

	/** @return list<array> newest year first, without content. Drafts only for editors. */
	public function list(bool $includeDrafts): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('id', 'year', 'effective_date', 'status', 'updated_at', 'published_at')->from(self::TABLE)
			->orderBy('year', 'DESC');
		if (!$includeDrafts) {
			$qb->where($qb->expr()->neq('status', $qb->createNamedParameter('draft')));
		}
		$out = [];
		foreach ($qb->executeQuery()->fetchAll() as $r) {
			$out[] = [
				'id' => (int)$r['id'], 'year' => (int)$r['year'], 'effectiveDate' => $r['effective_date'],
				'status' => $r['status'], 'updatedAt' => (int)$r['updated_at'],
			];
		}
		return $out;
	}

	/**
	 * Create (id null) or update a version. A published version may be edited in place (typo fixes).
	 * @throws \InvalidArgumentException with a message safe to show to the editor
	 */
	public function save(?int $id, int $year, string $effectiveDate, string $signerJa, string $signerVi, array $content, string $status = 'draft'): array {
		if ($year < 2000 || $year > 2100) {
			throw new \InvalidArgumentException('Year must be between 2000 and 2100.');
		}
		$date = \DateTimeImmutable::createFromFormat('!Y-m-d', $effectiveDate);
		if ($date === false || $date->format('Y-m-d') !== $effectiveDate) {
			throw new \InvalidArgumentException('Effective date must look like 2027-01-01.');
		}
		$clean = $this->cleanContent($content);
		$now = $this->time->getTime();

		$other = $this->idOfYear($year);
		if ($other !== null && $other !== $id) {
			throw new \InvalidArgumentException('A version for ' . $year . ' already exists. Edit that one instead.');
		}

		$qb = $this->db->getQueryBuilder();
		if ($id === null) {
			$qb->insert(self::TABLE)->values([
				'year' => $qb->createNamedParameter($year, IQueryBuilder::PARAM_INT),
				'effective_date' => $qb->createNamedParameter($effectiveDate),
				'signer_ja' => $qb->createNamedParameter($this->text($signerJa, 200)),
				'signer_vi' => $qb->createNamedParameter($this->text($signerVi, 200)),
				'content' => $qb->createNamedParameter(json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)),
				'status' => $qb->createNamedParameter($status === 'archived' ? 'archived' : 'draft'),
				'created_at' => $qb->createNamedParameter($now, IQueryBuilder::PARAM_INT),
				'updated_at' => $qb->createNamedParameter($now, IQueryBuilder::PARAM_INT),
			])->executeStatement();
			$id = $qb->getLastInsertId();
		} else {
			if ($this->find($id) === null) {
				throw new \InvalidArgumentException('Version not found.');
			}
			$qb->update(self::TABLE)
				->set('year', $qb->createNamedParameter($year, IQueryBuilder::PARAM_INT))
				->set('effective_date', $qb->createNamedParameter($effectiveDate))
				->set('signer_ja', $qb->createNamedParameter($this->text($signerJa, 200)))
				->set('signer_vi', $qb->createNamedParameter($this->text($signerVi, 200)))
				->set('content', $qb->createNamedParameter(json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)))
				->set('updated_at', $qb->createNamedParameter($now, IQueryBuilder::PARAM_INT))
				->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
				->executeStatement();
		}
		return $this->find($id);
	}

	/** Makes this version the published one and archives the previous one. */
	public function publish(int $id): ?array {
		if ($this->find($id) === null) {
			return null;
		}
		$now = $this->time->getTime();
		$this->db->beginTransaction();
		try {
			$qb = $this->db->getQueryBuilder();
			$qb->update(self::TABLE)->set('status', $qb->createNamedParameter('archived'))
				->where($qb->expr()->eq('status', $qb->createNamedParameter('published')))
				->executeStatement();
			$qb = $this->db->getQueryBuilder();
			$qb->update(self::TABLE)
				->set('status', $qb->createNamedParameter('published'))
				->set('published_at', $qb->createNamedParameter($now, IQueryBuilder::PARAM_INT))
				->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
				->executeStatement();
			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
		return $this->find($id);
	}

	/** Only drafts can be deleted; published and archived versions are history. */
	public function deleteDraft(int $id): bool {
		$qb = $this->db->getQueryBuilder();
		$qb->delete(self::TABLE)
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('status', $qb->createNamedParameter('draft')));
		return $qb->executeStatement() > 0;
	}

	/**
	 * Adds each seed/vision_<year>.json once (the years already added are remembered in app config `seeded_years`, so a
	 * deleted draft does not come back). Seeds are 2027 (draft, to be published) and the past years (archived).
	 * Called when an editor opens the app: postSchemaChange does not run on `occ app:enable`.
	 */
	public function ensureSeeded(): void {
		$done = json_decode($this->config->getValueString(Application::APP_ID, 'seeded_years', '[]'), true);
		$done = is_array($done) ? $done : [];
		$before = $done;
		foreach (glob(__DIR__ . '/../../seed/vision_*.json') ?: [] as $file) {
			$seed = json_decode((string)file_get_contents($file), true);
			if (!is_array($seed) || in_array((int)$seed['year'], $done, true)) {
				continue;
			}
			if ($this->idOfYear((int)$seed['year']) === null) {
				$this->save(null, (int)$seed['year'], (string)$seed['effective_date'], (string)$seed['signer_ja'], (string)$seed['signer_vi'], $seed['content'], (string)($seed['status'] ?? 'draft'));
			}
			$done[] = (int)$seed['year'];
		}
		if ($done !== $before) {
			$this->config->setValueString(Application::APP_ID, 'seeded_years', json_encode(array_values($done)));
		}
	}

	/** Shape used by the page, the widget and the editor. */
	private function map(array $r): array {
		$content = json_decode((string)$r['content'], true);
		return [
			'id' => (int)$r['id'],
			'year' => (int)$r['year'],
			'effectiveDate' => $r['effective_date'],
			'signerJa' => (string)($r['signer_ja'] ?? ''),
			'signerVi' => (string)($r['signer_vi'] ?? ''),
			'status' => $r['status'],
			'updatedAt' => (int)$r['updated_at'],
			'content' => $this->cleanContent(is_array($content) ? $content : []),
		];
	}

	private function idOfYear(int $year): ?int {
		$qb = $this->db->getQueryBuilder();
		$qb->select('id')->from(self::TABLE)
			->where($qb->expr()->eq('year', $qb->createNamedParameter($year, IQueryBuilder::PARAM_INT)));
		$id = $qb->executeQuery()->fetchOne();
		return $id === false ? null : (int)$id;
	}

	private function text(mixed $v, int $max = self::MAX_TEXT): string {
		return mb_substr(trim(is_scalar($v) ? (string)$v : ''), 0, $max);
	}

	/** Fixed shape, trimmed strings, empty rows dropped. Output is always escaped by the templates (p()). */
	public function cleanContent(array $c): array {
		$rows = function ($list): array {
			$out = [];
			foreach (is_array($list) ? array_slice($list, 0, self::MAX_ITEMS) : [] as $r) {
				if (!is_array($r)) {
					continue;
				}
				$row = [];
				foreach (['tja', 'dja', 'tvi', 'dvi'] as $k) {
					$row[$k] = $this->text($r[$k] ?? '');
				}
				if (implode('', $row) !== '') {
					$out[] = $row;
				}
			}
			return $out;
		};
		return [
			'title_ja' => $this->text($c['title_ja'] ?? '', 200),
			'title_vi' => $this->text($c['title_vi'] ?? '', 200),
			'banner_ja' => $this->text($c['banner_ja'] ?? '', 200),
			'banner_vi' => $this->text($c['banner_vi'] ?? '', 200),
			'vision_ja' => $this->text($c['vision_ja'] ?? ''),
			'vision_vi' => $this->text($c['vision_vi'] ?? ''),
			'policies' => $rows($c['policies'] ?? []),
			'priorities' => $rows($c['priorities'] ?? []),
		];
	}
}
