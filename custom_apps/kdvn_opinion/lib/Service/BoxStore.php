<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Service;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use OCP\IGroupManager;

/** Reads and writes the opinion boxes (admin side). Opinions themselves: ItemStore (step 2). */
class BoxStore {
	public const SLUG_PATTERN = '/^[a-z0-9][a-z0-9-]{2,39}$/';

	public function __construct(
		private IDBConnection $db,
		private IGroupManager $groups,
	) {
	}

	/**
	 * Adds the two default boxes (switched OFF, no reader group) when there is no box at all. Boxes cannot be deleted,
	 * so an empty table only happens on a fresh install. Called when the admin page opens.
	 */
	public function seedDefaultsIfEmpty(): void {
		if ($this->all() !== []) {
			return;
		}
		foreach (BoxDefaults::all() as $box) {
			$box['id'] = 0;
			$box['readerGroup'] = '';
			$box['enabled'] = false;
			$this->save($box);
		}
	}

	/** @return list<array<string, mixed>> */
	public function all(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from('kdvno_boxes')->orderBy('id', 'ASC');
		$res = $qb->executeQuery();
		$out = [];
		while ($row = $res->fetch()) {
			$out[] = $this->toArray($row);
		}
		$res->closeCursor();
		return $out;
	}

	public function find(int $id): ?array {
		return $this->one('id', $id);
	}

	public function findBySlug(string $slug): ?array {
		return $this->one('slug', $slug);
	}

	/** @param int|string $value */
	private function one(string $column, $value): ?array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from('kdvno_boxes')
			->where($qb->expr()->eq($column, $qb->createNamedParameter($value, is_int($value) ? IQueryBuilder::PARAM_INT : IQueryBuilder::PARAM_STR)));
		$res = $qb->executeQuery();
		$row = $res->fetch();
		$res->closeCursor();
		return $row === false ? null : $this->toArray($row);
	}

	/** Once a box holds an opinion its address (slug) is frozen: it may be printed on a poster. */
	public function hasItems(int $boxId): bool {
		$qb = $this->db->getQueryBuilder();
		$qb->select('id')->from('kdvno_items')
			->where($qb->expr()->eq('box_id', $qb->createNamedParameter($boxId, IQueryBuilder::PARAM_INT)))
			->setMaxResults(1);
		$res = $qb->executeQuery();
		$found = $res->fetch() !== false;
		$res->closeCursor();
		return $found;
	}

	/**
	 * Create (id 0) or update a box from the admin form.
	 * @param array<string, mixed> $in
	 * @throws UserError
	 */
	public function save(array $in): array {
		$id = (int)($in['id'] ?? 0);
		$existing = $id > 0 ? $this->find($id) : null;
		if ($id > 0 && $existing === null) {
			throw new UserError('This box no longer exists. Reload the page.');
		}

		$theme = (string)($in['theme'] ?? 'plain');
		if (!in_array($theme, ['plain', 'union'], true)) {
			$theme = 'plain';
		}
		$name = $this->text($in['name'] ?? '', 120);
		if ($name === '') {
			throw new UserError('Give the box a name.');
		}
		$lang = (string)($in['lang'] ?? 'vi');
		if (!in_array($lang, ['vi', 'en'], true)) {
			throw new UserError('Language must be Vietnamese or English.');
		}

		if ($existing !== null && $existing['locked']) {
			$slug = $existing['slug'];
		} else {
			$slug = strtolower(trim((string)($in['slug'] ?? '')));
			if (preg_match(self::SLUG_PATTERN, $slug) !== 1) {
				throw new UserError('The address needs 3 to 40 characters: lower-case letters, digits and "-".');
			}
			$other = $this->findBySlug($slug);
			if ($other !== null && $other['id'] !== $id) {
				throw new UserError('Another box already uses the address "' . $slug . '".');
			}
		}

		$group = trim((string)($in['readerGroup'] ?? ''));
		if ($group !== '' && !$this->groups->groupExists($group)) {
			throw new UserError('There is no group "' . $group . '".');
		}
		$enabled = !empty($in['enabled']);
		if ($enabled && $group === '') {
			throw new UserError('Choose the reader group before switching the box on: without readers nobody could open the opinions.');
		}

		$topics = $in['topics'] ?? [];
		if (is_string($topics)) {
			$topics = preg_split('/\R/u', $topics) ?: [];
		}
		$clean = [];
		foreach (is_array($topics) ? $topics : [] as $topic) {
			$label = $this->text($topic, 120);
			if ($label !== '' && !in_array($label, $clean, true)) {
				$clean[] = $label;
			}
		}
		if (count($clean) > 30) {
			throw new UserError('At most 30 topics.');
		}
		$allowOther = !empty($in['allowOther']);
		$pubTick = $this->text($in['pubTick'] ?? '', 500);

		$values = [
			'slug' => [$slug, IQueryBuilder::PARAM_STR],
			'name' => [$name, IQueryBuilder::PARAM_STR],
			'lang' => [$lang, IQueryBuilder::PARAM_STR],
			'theme' => [$theme, IQueryBuilder::PARAM_STR],
			'intro' => [$this->text($in['intro'] ?? '', 2000), IQueryBuilder::PARAM_STR],
			'consent' => [$this->text($in['consent'] ?? '', 2000), IQueryBuilder::PARAM_STR],
			'thanks' => [$this->text($in['thanks'] ?? '', 1000), IQueryBuilder::PARAM_STR],
			'anon_allowed' => [!empty($in['anonAllowed']) ? 1 : 0, IQueryBuilder::PARAM_INT],
			'anon_text' => [$this->text($in['anonText'] ?? '', 1000), IQueryBuilder::PARAM_STR],
			'pub_text' => [$this->text($in['pubText'] ?? '', 1000), IQueryBuilder::PARAM_STR],
			'pub_tick' => [$pubTick === '' ? null : $pubTick, IQueryBuilder::PARAM_STR],
			'topics' => [json_encode($clean, JSON_UNESCAPED_UNICODE), IQueryBuilder::PARAM_STR],
			'allow_other' => [$allowOther ? 1 : 0, IQueryBuilder::PARAM_INT],
			'reader_group' => [$group === '' ? null : $group, IQueryBuilder::PARAM_STR],
			'enabled' => [$enabled ? 1 : 0, IQueryBuilder::PARAM_INT],
		];

		$qb = $this->db->getQueryBuilder();
		if ($existing === null) {
			$values['created_at'] = [time(), IQueryBuilder::PARAM_INT];
			$qb->insert('kdvno_boxes');
			foreach ($values as $column => [$value, $type]) {
				$qb->setValue($column, $qb->createNamedParameter($value, $type));
			}
			$qb->executeStatement();
			$id = $qb->getLastInsertId();
		} else {
			$qb->update('kdvno_boxes');
			foreach ($values as $column => [$value, $type]) {
				$qb->set($column, $qb->createNamedParameter($value, $type));
			}
			$qb->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
			$qb->executeStatement();
		}
		return $this->find($id) ?? throw new UserError('The box could not be saved.');
	}

	/** @param mixed $value */
	private function text($value, int $max): string {
		if (!is_string($value)) {
			return '';
		}
		return mb_substr(trim(str_replace("\r", '', $value)), 0, $max);
	}

	/** @param array<string, mixed> $row */
	private function toArray(array $row): array {
		$topics = json_decode((string)($row['topics'] ?? '[]'), true);
		$id = (int)$row['id'];
		return [
			'id' => $id,
			'slug' => (string)$row['slug'],
			'name' => (string)$row['name'],
			'lang' => (string)$row['lang'],
			'theme' => (string)($row['theme'] ?? 'plain'),
			'intro' => (string)($row['intro'] ?? ''),
			'consent' => (string)($row['consent'] ?? ''),
			'thanks' => (string)($row['thanks'] ?? ''),
			'anonAllowed' => (int)$row['anon_allowed'] === 1,
			'anonText' => (string)($row['anon_text'] ?? ''),
			'pubText' => (string)($row['pub_text'] ?? ''),
			'pubTick' => (string)($row['pub_tick'] ?? ''),
			'topics' => is_array($topics) ? array_values(array_filter($topics, 'is_string')) : [],
			'allowOther' => (int)$row['allow_other'] === 1,
			'readerGroup' => (string)($row['reader_group'] ?? ''),
			'enabled' => (int)$row['enabled'] === 1,
			'locked' => $this->hasItems($id),
		];
	}
}
