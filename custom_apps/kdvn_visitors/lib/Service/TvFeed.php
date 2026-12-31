<?php

declare(strict_types=1);

namespace OCA\KdvnVisitors\Service;

use OCP\ICacheFactory;
use OCP\IGroupManager;
use OCP\IUserManager;

/**
 * Arrival notices for the office TVs. Read-only, built from the visits table, so it needs no hook in the
 * check-in code. Only the minimum leaves the server: the host's full name (many staff share a given name), the guest's
 * given name, company, a kind and a language. Never email, phone, pass code, room, purpose or the guest's full name.
 */
class TvFeed {
	public const MAX_ARRIVALS = 3;
	private const CACHE_SECONDS = 5;

	public function __construct(
		private VisitStore $store,
		private AppSettings $settings,
		private IUserManager $userManager,
		private IGroupManager $groupManager,
		private ICacheFactory $cacheFactory,
		private DepartmentDirectory $departments,
	) {
	}

	public function hasArea(string $slug): bool {
		foreach ($this->settings->tvAreas() as $area) {
			if ($area['slug'] === $slug) {
				return true;
			}
		}
		return false;
	}

	/** @return array{now: int, langs: list<string>, arrivals: list<array<string, mixed>>} */
	public function forArea(string $slug): array {
		$cache = $this->cacheFactory->createDistributed('kdvn_visitors_tv');
		$cached = $cache->get('area_' . $slug);
		if (!is_array($cached)) {
			$cached = $this->build($slug);
			$cache->set('area_' . $slug, $cached, self::CACHE_SECONDS);
		}
		return ['now' => time(), 'langs' => $this->settings->tvLangs(), 'arrivals' => $cached];
	}

	private function build(string $slug): array {
		$mine = null;
		foreach ($this->settings->tvAreas() as $a) {
			if ($a['slug'] === $slug) {
				$mine = $a;
			}
		}
		if ($mine === null) {
			return [];
		}
		$showHost = $this->settings->tvShowHost();
		$showCompany = $this->settings->tvShowCompany();
		$receptionArea = $this->settings->tvReceptionArea();
		$since = time() - $this->settings->tvWindowMinutes() * 60;

		$out = [];
		$inArea = []; // uid => bool, one lookup per host per build
		foreach ($this->store->listForTv($since) as $v) {
			if ($mine['building'] !== null && $v['building_id'] !== null && $v['building_id'] !== $mine['building']) {
				continue;
			}
			$host = (string)($v['host_uid'] ?? '');
			if ($host === '') {
				// Nobody named (walk-in or delivery for "reception"): the reception area's TV.
				if ($receptionArea !== $slug) {
					continue;
				}
			} else {
				$inArea[$host] ??= $this->isIn($host, $mine);
				if (!$inArea[$host]) {
					continue;
				}
			}
			$service = str_starts_with((string)($v['purpose'] ?? ''), VisitService::SERVICE_MARK);
			$walkIn = ($v['kind'] ?? '') === 'walk_in';
			$lang = Texts::normalize((string)($v['language'] ?? 'vi'));
			$out[] = [
				'id' => $v['id'],
				'at' => (int)($walkIn ? $v['start_at'] : ($v['checked_in_at'] ?? $v['start_at'])),
				'kind' => $service ? 'service' : 'guest',
				'host' => ($showHost && $host !== '') ? $this->hostDisplayName($host) : '',
				// A service visit stores the company in guest_name and the kind label in guest_company.
				'guest' => $service ? (string)$v['guest_name'] : $this->givenName((string)$v['guest_name'], $lang),
				'company' => ($showCompany || $service) ? (string)$v['guest_company'] : '',
				'lang' => $lang,
			];
			if (count($out) >= self::MAX_ARRIVALS) {
				break;
			}
		}
		return $out; // listForTv is newest first
	}

	/** The host sits in this area: one of their groups or department codes is listed. One person can be in several areas. */
	private function isIn(string $uid, array $area): bool {
		$user = $this->userManager->get($uid);
		if ($user === null || !$user->isEnabled()) {
			return false;
		}
		return array_intersect($area['groups'], $this->groupManager->getUserGroupIds($user)) !== []
			|| array_intersect($area['departments'], $this->departments->codesOf($user->getUID())) !== [];
	}

	private function hostDisplayName(string $uid): string {
		$name = trim((string)preg_replace('/\s+/u', ' ', $this->userManager->get($uid)?->getDisplayName() ?? $uid));
		return mb_substr($name, 0, 60);
	}

	/** Vietnamese: the given name is the last word. Japanese and English: the first word. One word: as is. */
	public function givenName(string $name, string $lang): string {
		$words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
		if ($words === []) {
			return '';
		}
		return mb_substr($lang === 'vi' ? end($words) : $words[0], 0, 40);
	}
}
