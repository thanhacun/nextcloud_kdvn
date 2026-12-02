<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Controller;

use OCA\KdvnOpinion\Service\BoxStore;
use OCA\KdvnOpinion\Service\ItemStore;
use OCA\KdvnOpinion\Service\RateLimiter;
use OCA\KdvnOpinion\Service\Strings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Sending an opinion. There is deliberately NO route here that returns opinions: readers get theirs in step 3
 * through their own checked routes, and a sender can never read back what was sent.
 * PRIVACY: do not log from this class (no text, no account), and pass the account to the store only for named opinions.
 */
class ApiController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private IUserSession $userSession,
		private BoxStore $boxes,
		private ItemStore $items,
		private RateLimiter $limiter,
	) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	public function submit(string $slug, string $mode = '', string $topic = '', string $topicOther = '', string $text = '', bool $agree = false): DataResponse {
		$user = $this->userSession->getUser();
		$box = $this->boxes->findBySlug($slug);
		if ($user === null || $box === null || !$box['enabled']) {
			return $this->fail(Strings::for($box['lang'] ?? 'en')['errClosed'], Http::STATUS_NOT_FOUND);
		}
		$t = Strings::for($box['lang']);

		$anonymous = $mode === 'anon';
		if (!in_array($mode, ['anon', 'pub'], true) || ($anonymous && !$box['anonAllowed'])) {
			return $this->fail($t['errGeneric'], Http::STATUS_BAD_REQUEST);
		}
		if (!$anonymous && $box['pubTick'] !== '' && !$agree) {
			return $this->fail($t['errTick'], Http::STATUS_BAD_REQUEST);
		}

		$text = trim($text);
		if (mb_strlen($text) < 5) {
			return $this->fail($t['errShort'], Http::STATUS_BAD_REQUEST);
		}
		$text = mb_substr($text, 0, 4000);

		$topicOther = trim($topicOther);
		$storedTopic = null;
		$storedOther = null;
		if ($box['topics'] !== [] || $box['allowOther']) {
			if ($topicOther !== '') {
				if (!$box['allowOther']) {
					return $this->fail($t['errGeneric'], Http::STATUS_BAD_REQUEST);
				}
				$storedOther = mb_substr($topicOther, 0, 255);
			} elseif (in_array($topic, $box['topics'], true)) {
				$storedTopic = $topic;
			} else {
				return $this->fail($t['errTopic'], Http::STATUS_BAD_REQUEST);
			}
		}

		$uid = $user->getUID();
		if (!$this->limiter->allowed($uid, $box['id'])) {
			return $this->fail($t['errLimit'], Http::STATUS_TOO_MANY_REQUESTS);
		}
		$this->items->add($box['id'], $storedTopic, $storedOther, $text, $anonymous ? null : $uid);
		$this->limiter->hit($uid, $box['id']);
		return new DataResponse(['ok' => true]);
	}

	private function fail(string $message, int $status): DataResponse {
		return new DataResponse(['message' => $message], $status);
	}
}
