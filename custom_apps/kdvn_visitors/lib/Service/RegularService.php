<?php

declare(strict_types=1);

namespace OCA\KdvnVisitors\Service;

use OCP\Security\ICrypto;
use OCP\Security\ISecureRandom;

/**
 * Regular visitors (postman, couriers, cleaners): reception registers a person once and prints a permanent QR card.
 * The tablet's scan screen accepts the card ("KDVNR1.<32 letters/digits>"): a scan creates today's visit and tells reception.
 * Only the sha256 of the token is used for lookups; the encrypted copy lets reception print the card again. Never log the token.
 */
class RegularService {
	public const PREFIX = 'KDVNR1.';
	private const MAX_ACTIVE = 400;
	private const MAX_YEARS = 5;

	public function __construct(
		private RegularStore $store,
		private VisitService $visits,
		private AppSettings $settings,
		private ISecureRandom $random,
		private ICrypto $crypto,
	) {
	}

	/** Does the scanned text look like one of our cards? (A real pass or typed code goes the old way.) */
	public static function isCard(string $value): bool {
		return str_starts_with(trim($value), self::PREFIX);
	}

	// ------------------------------------------------------------ reception

	/** @return array{regulars: list<array>, kinds: list<array{id: string, label: string}>, offices: list<array>} */
	public function list(string $uid): array {
		$this->requireReception($uid);
		$rows = array_filter($this->store->listAll(), fn ($r) => $this->visits->canHandle($uid, $r['building_id']));
		$kinds = [];
		foreach (VisitService::SERVICE_KINDS as $id => $label) {
			$kinds[] = ['id' => $id, 'label' => $label];
		}
		return [
			'regulars' => array_values(array_map([$this, 'toView'], $rows)),
			'kinds' => $kinds,
			'offices' => $this->visits->offices(),
		];
	}

	public function add(string $uid, array $in): array {
		$this->requireReception($uid);
		$name = $this->text($in, 'name', 'Name');
		$company = $this->text($in, 'company', 'Company');
		$kind = (string)($in['kind'] ?? '');
		if (!isset(VisitService::SERVICE_KINDS[$kind])) {
			throw new UserError('Choose the kind of visitor.');
		}

		$offices = $this->visits->offices();
		$building = $in['officeId'] ?? '';
		if (count($offices) === 1) {
			$building = $offices[0]['id'];
		}
		if ($building === '' || $building === null || !in_array((int)$building, array_column($offices, 'id'), true)) {
			throw new UserError('Choose the office.');
		}
		$building = (int)$building;
		if (!$this->visits->canHandle($uid, $building)) {
			throw new UserError('You are not reception for this office.', 403);
		}

		$validUntil = $this->endOfDay((string)($in['validUntil'] ?? ''));
		if ($this->store->countActive() >= self::MAX_ACTIVE) {
			throw new UserError('There are already ' . self::MAX_ACTIVE . ' active cards. Withdraw cards that are no longer used.');
		}

		$token = $this->random->generate(32, ISecureRandom::CHAR_ALPHANUMERIC);
		$id = $this->store->insert([
			'name' => $name,
			'company' => $company,
			'kind' => $kind,
			'building_id' => $building,
			'token_hash' => hash('sha256', $token),
			'token_enc' => $this->crypto->encrypt($token),
			'valid_until' => $validUntil,
			'status' => 'active',
			'created_by' => $uid,
			'created_at' => time(),
		]);
		return $this->toView($this->store->find($id));
	}

	public function withdraw(string $uid, int $id): array {
		$row = $this->handled($uid, $id);
		$this->store->update($id, ['status' => 'withdrawn', 'ended_at' => time()]);
		return $this->toView($this->store->find($id));
	}

	/** Data for the printable card. Only for an active card. */
	public function card(string $uid, int $id): array {
		$row = $this->handled($uid, $id);
		if ($row['status'] !== 'active') {
			throw new UserError('This card was withdrawn.', 410);
		}
		return [
			'name' => $row['name'],
			'company' => $row['company'],
			'kindLabel' => VisitService::SERVICE_KINDS[$row['kind']] ?? '',
			'validUntil' => $row['valid_until'],
			'qrValue' => self::PREFIX . $this->crypto->decrypt((string)$row['token_enc']),
		];
	}

	// --------------------------------------------------------------- tablet

	/**
	 * A card scanned at the tablet (arriving). 'not_found' = no such card (the caller throttles it);
	 * 'card_invalid' = withdrawn or expired.
	 * @return array{ok: bool, error?: string, regular?: bool, already?: bool, guestName?: string, company?: string}
	 */
	public function scan(string $value, ?int $buildingId): array {
		$row = $this->lookup($value);
		if ($row === null) {
			return ['ok' => false, 'error' => 'not_found'];
		}
		if ($row['status'] !== 'active' || $row['valid_until'] < time()) {
			return ['ok' => false, 'error' => 'card_invalid'];
		}
		$result = $this->visits->regularVisit($row, $buildingId);
		$this->store->update($row['id'], ['last_used_at' => time()]);
		return ['ok' => true, 'regular' => true, 'already' => $result['already'], 'guestName' => $row['name'], 'company' => $row['company']];
	}

	/** A card scanned at "Leaving? Check-out". */
	public function scanOut(string $value): array {
		$row = $this->lookup($value);
		if ($row === null) {
			return ['ok' => false, 'error' => 'not_found'];
		}
		if (!$this->visits->regularCheckOut($row)) {
			return ['ok' => false, 'error' => 'not_checked_in'];
		}
		return ['ok' => true, 'guestName' => $row['name']];
	}

	// -------------------------------------------------------------- helpers

	private function lookup(string $value): ?array {
		$value = trim($value);
		if (!preg_match('/^' . preg_quote(self::PREFIX, '/') . '([A-Za-z0-9]{32})$/', $value, $m)) {
			return null;
		}
		return $this->store->findByHash(hash('sha256', $m[1]));
	}

	private function handled(string $uid, int $id): array {
		$this->requireReception($uid);
		$row = $this->store->find($id);
		if ($row === null || !$this->visits->canHandle($uid, $row['building_id'])) {
			throw new UserError('This card was not found.', 404);
		}
		return $row;
	}

	private function requireReception(string $uid): void {
		if (!$this->visits->isReception($uid)) {
			throw new UserError('Only reception can manage regular visitors.', 403);
		}
	}

	private function toView(array $r): array {
		$status = $r['status'] === 'withdrawn' ? 'withdrawn' : ($r['valid_until'] < time() ? 'expired' : 'active');
		return [
			'id' => $r['id'],
			'name' => $r['name'],
			'company' => $r['company'],
			'kind' => $r['kind'],
			'kindLabel' => VisitService::SERVICE_KINDS[$r['kind']] ?? $r['kind'],
			'buildingId' => $r['building_id'],
			'validUntil' => $r['valid_until'],
			'status' => $status,
			'lastUsedAt' => $r['last_used_at'] ?? null,
		];
	}

	private function endOfDay(string $date): int {
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
			throw new UserError('Pick the date until which the card is valid.');
		}
		try {
			$end = (new \DateTimeImmutable($date . ' 23:59:59', $this->settings->officeTimezone()))->getTimestamp();
		} catch (\Throwable) {
			throw new UserError('Pick a valid date.');
		}
		if ($end < time()) {
			throw new UserError('The valid-until date is in the past.');
		}
		if ($end > time() + self::MAX_YEARS * 366 * 86400) {
			throw new UserError('A card can be valid for at most ' . self::MAX_YEARS . ' years.');
		}
		return $end;
	}

	private function text(array $in, string $key, string $label): string {
		$value = trim((string)($in[$key] ?? ''));
		if ($value === '') {
			throw new UserError("$label is required.");
		}
		if (mb_strlen($value) > 255) {
			throw new UserError("$label is too long.");
		}
		return $value;
	}
}
