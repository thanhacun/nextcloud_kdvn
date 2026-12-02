<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Service;

use OCP\ICache;
use OCP\ICacheFactory;
use OCP\IConfig;

/**
 * Stops one account from flooding a box, without writing the account anywhere permanent.
 * The counter lives only in the distributed cache (Redis), keyed by a keyed hash of account + box, and expires after
 * one hour. Honest limit: someone with access to Redis AND the server secret could test whether a given account sent
 * something in the last hour (never what, and never which anonymous text).
 */
class RateLimiter {
	public const MAX_PER_HOUR = 5;
	private const WINDOW = 3600;

	private ICache $cache;

	public function __construct(
		ICacheFactory $cacheFactory,
		private IConfig $config,
	) {
		$this->cache = $cacheFactory->createDistributed('kdvn_opinion');
	}

	public function allowed(string $uid, int $boxId): bool {
		return (int)($this->cache->get($this->key($uid, $boxId)) ?? 0) < self::MAX_PER_HOUR;
	}

	public function hit(string $uid, int $boxId): void {
		$key = $this->key($uid, $boxId);
		$this->cache->set($key, (int)($this->cache->get($key) ?? 0) + 1, self::WINDOW);
	}

	private function key(string $uid, int $boxId): string {
		return hash_hmac('sha256', $uid . '|' . $boxId, $this->config->getSystemValueString('secret'));
	}
}
