<?php

declare(strict_types=1);

namespace OCA\KdvnVisitors\Controller;

use OCA\KdvnVisitors\Service\AppSettings;
use OCA\KdvnVisitors\Service\TvFeed;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\BruteForceProtection;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

/**
 * Arrival feed for the office TVs (Raspberry Pi kiosk pages). No login: the URL holds a secret TV key,
 * separate from every other key. GET only, read-only. ?area=<slug> picks the TV area. The key is never logged.
 */
class TvController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private AppSettings $settings,
		private TvFeed $feed,
		private LoggerInterface $logger,
	) {
		parent::__construct($appName, $request);
	}

	#[PublicPage]
	#[NoCSRFRequired]
	#[BruteForceProtection(action: 'kdvn_visitors_tv')]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function arrivals(string $key, string $area = ''): DataResponse {
		$stored = $this->settings->tvKeyHash();
		if ($stored === '' || !hash_equals($stored, hash('sha256', $key))) {
			$response = new DataResponse(['message' => 'not_found'], Http::STATUS_NOT_FOUND);
			$response->throttle();
			return $response;
		}
		if (!$this->feed->hasArea($area)) {
			return $this->plain(new DataResponse(['message' => 'not_found'], Http::STATUS_NOT_FOUND));
		}
		try {
			return $this->plain(new DataResponse($this->feed->forArea($area)));
		} catch (\Throwable $e) {
			$this->logger->error('kdvn_visitors tv feed: ' . $e->getMessage(), ['exception' => $e]);
			return $this->plain(new DataResponse(['message' => 'error'], Http::STATUS_INTERNAL_SERVER_ERROR));
		}
	}

	/** The TV page is a local file on the Pi: allow any origin to read (GET, no cookies), never cache. */
	private function plain(DataResponse $response): DataResponse {
		$response->addHeader('Access-Control-Allow-Origin', '*');
		$response->addHeader('Cache-Control', 'no-store');
		return $response;
	}
}
