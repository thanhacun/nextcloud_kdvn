<?php

declare(strict_types=1);

namespace OCA\KdvnVisitors\Service;

use OCP\Http\Client\IClientService;

/**
 * Which department each employee belongs to, read from the HN Odoo server (att-hn, Odoo 12) for the TV areas.
 * Read-only over JSON-RPC with an ordinary internal Odoo account. Only the login and the department codes are kept:
 * no names, staff codes or other HR data. The last good list stays in use when Odoo cannot be reached.
 *
 * In Odoo sections and departments are both rows of hr.department; at HN the section is the parent (CA00-03 ADM-HO) and the
 * departments are below it (CA00-03-01 GA, CA00-03-05 IT). An employee may be attached to either, so a person gets the code of
 * their own row and of every row above it: "CA00-03" covers GA, IT and the people attached to CA00-03 itself.
 */
class DepartmentDirectory {
	public const PATH = '/jsonrpc';
	private const SYNC_EVERY = 86400;
	private const RETRY_AFTER = 3600;
	private const MAX_ROWS = 5000;

	/** @var array{at: int, codes: list<string>, users: array<string, list<string>>}|null */
	private ?array $list = null;

	public function __construct(
		private AppSettings $settings,
		private IClientService $clientService,
	) {
	}

	/** @return list<string> department codes of a Nextcloud user, upper case; [] = unknown */
	public function codesOf(string $uid): array {
		return array_map('strval', $this->list()['users'][mb_strtolower($uid)] ?? []);
	}

	/** @return array{at: int, people: int, codes: array<string, int>} codes with the number of people each one covers */
	public function summary(): array {
		$list = $this->list();
		$count = array_fill_keys($list['codes'], 0);
		foreach ($list['users'] as $codes) {
			foreach ($codes as $code) {
				$count[$code] = ($count[$code] ?? 0) + 1;
			}
		}
		ksort($count, SORT_STRING);
		return ['at' => $list['at'], 'people' => count($list['users']), 'codes' => $count];
	}

	/** False only when a list exists and the code is not in it (before the first sync nothing can be checked). */
	public function mayExist(string $code): bool {
		$list = $this->list();
		return $list['at'] === 0 || in_array($code, $list['codes'], true);
	}

	/** Called by the housekeeping job: once a day, and one hour after a failure. @throws \RuntimeException */
	public function syncIfDue(int $now): bool {
		if (!$this->settings->departmentSourceReady()
			|| $now - $this->list()['at'] < self::SYNC_EVERY
			|| $now - $this->settings->departmentLastTry() < self::RETRY_AFTER) {
			return false;
		}
		$this->sync($now);
		return true;
	}

	/** Reads the whole list and replaces the saved one only when everything worked. @throws \RuntimeException */
	public function sync(int $now): void {
		if (!$this->settings->departmentSourceReady()) {
			throw new \RuntimeException('Fill in the Odoo address, database, user and password first.');
		}
		$this->settings->setDepartmentLastTry($now);
		$db = $this->settings->departmentDb();
		$password = $this->settings->departmentPassword();

		$odooUid = $this->call('common', 'login', [$db, $this->settings->departmentUser(), $password]);
		if (!is_int($odooUid) || $odooUid <= 0) {
			throw new \RuntimeException('Odoo refused the user name or password.');
		}
		$read = fn (string $model, array $domain, array $fields): array => $this->rows($this->call('object', 'execute_kw', [
			$db, $odooUid, $password, $model, 'search_read', [$domain], ['fields' => $fields, 'limit' => self::MAX_ROWS],
		]), $model);

		$departments = [];
		foreach ($read('hr.department', [], ['code', 'parent_id']) as $row) {
			$departments[(int)$row['id']] = [
				'code' => mb_strtoupper(trim((string)($row['code'] ?: ''))),
				'parent' => is_array($row['parent_id'] ?? null) ? (int)$row['parent_id'][0] : 0,
			];
		}
		// is_employed = working, or Japanese staff (who host guests too).
		$employees = $read('hr.employee', [['is_employed', '=', true], ['user_id', '!=', false]], ['user_id', 'department_id']);
		$userIds = array_values(array_unique(array_map(fn ($e) => (int)$e['user_id'][0], $employees)));
		$logins = [];
		foreach ($read('res.users', [['id', 'in', $userIds]], ['login']) as $row) {
			$logins[(int)$row['id']] = $this->uid((string)$row['login']);
		}

		$users = [];
		foreach ($employees as $employee) {
			$uid = $logins[(int)$employee['user_id'][0]] ?? '';
			if ($uid === '' || !is_array($employee['department_id'] ?? null)) {
				continue;
			}
			$codes = $this->chain((int)$employee['department_id'][0], $departments);
			if ($codes !== []) {
				$users[$uid] = array_values(array_unique(array_merge($users[$uid] ?? [], $codes)));
			}
		}
		if ($users === []) {
			throw new \RuntimeException('Odoo answered, but no employee with a user and a department code was found. The old list is kept.');
		}
		$codes = array_values(array_unique(array_filter(array_column($departments, 'code'), fn ($c) => $c !== '')));
		sort($codes, SORT_STRING);
		$this->list = ['at' => $now, 'codes' => $codes, 'users' => $users];
		$this->settings->setDepartmentList($this->list);
	}

	/** @return list<string> the code of a department row and of all rows above it */
	private function chain(int $id, array $departments): array {
		$out = [];
		$seen = [];
		while (isset($departments[$id]) && !isset($seen[$id])) {
			$seen[$id] = true; // a loop in the data must not hang the job
			if ($departments[$id]['code'] !== '') {
				$out[] = $departments[$id]['code'];
			}
			$id = $departments[$id]['parent'];
		}
		return $out;
	}

	/** Same user name in Odoo and Nextcloud, without a domain part (Thanh, 2026-11-27). */
	private function uid(string $login): string {
		$uid = strstr($login, '@', true);
		return mb_strtolower(trim($uid === false ? $login : $uid));
	}

	private function rows(mixed $result, string $model): array {
		if (!is_array($result)) {
			throw new \RuntimeException("Odoo gave an unexpected answer for $model.");
		}
		if (count($result) >= self::MAX_ROWS) {
			throw new \RuntimeException("Odoo returned too many rows for $model.");
		}
		return $result;
	}

	/** One JSON-RPC call. Error texts never contain the request, because it holds the password. */
	private function call(string $service, string $method, array $args): mixed {
		try {
			$response = $this->clientService->newClient()->post($this->settings->departmentUrl() . self::PATH, [
				'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
				'body' => json_encode(['jsonrpc' => '2.0', 'method' => 'call', 'id' => 1,
					'params' => ['service' => $service, 'method' => $method, 'args' => $args]], JSON_THROW_ON_ERROR),
				'timeout' => 20,
				'http_errors' => false,
				'allow_redirects' => false, // never repeat the password to another address
				'nextcloud' => ['allow_local_address' => true], // Odoo is on the company network
			]);
		} catch (\Throwable $e) {
			throw new \RuntimeException('Odoo could not be reached (' . (new \ReflectionClass($e))->getShortName() . ').');
		}
		$body = $response->getBody();
		$data = json_decode(is_string($body) ? $body : (string)stream_get_contents($body), true);
		if ($response->getStatusCode() !== 200 || !is_array($data)) {
			throw new \RuntimeException('Odoo answered with an unexpected reply (HTTP ' . $response->getStatusCode() . ').');
		}
		if (isset($data['error'])) {
			$name = $data['error']['data']['name'] ?? 'unknown error';
			throw new \RuntimeException('Odoo reported an error: ' . mb_substr(is_string($name) ? $name : 'unknown error', 0, 100) . '.');
		}
		return $data['result'] ?? null;
	}

	/** @return array{at: int, codes: list<string>, users: array<string, list<string>>} */
	private function list(): array {
		return $this->list ??= $this->settings->departmentList();
	}
}
