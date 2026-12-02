<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Controller;

use OCA\KdvnOpinion\AppInfo\Application;
use OCA\KdvnOpinion\Service\Access;
use OCA\KdvnOpinion\Service\BoxStore;
use OCA\KdvnOpinion\Service\ItemStore;
use OCA\KdvnOpinion\Service\SheetWriter;
use OCA\KdvnOpinion\Service\Strings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IConfig;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserManager;
use OCP\IUserSession;
use OCP\Util;

/**
 * The reader side: pages and API for the members of a box's reader group.
 * RULE: every method first loads the box that owns the data (for an item: from the item's box_id, never from the
 * request) and calls Access::isReader(); anything else is 403/404 with no data. Reading is not logged.
 */
class ReaderController extends Controller {
	private const LIMIT = 1000;
	private const EXPORT_LIMIT = 20000;

	public function __construct(
		string $appName,
		IRequest $request,
		private IUserSession $userSession,
		private IUserManager $userManager,
		private IURLGenerator $urlGenerator,
		private IConfig $config,
		private BoxStore $boxes,
		private ItemStore $items,
		private Access $access,
		private SheetWriter $writer,
	) {
		parent::__construct($appName, $request);
	}

	/** The boxes this user reads. */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(): TemplateResponse {
		$mine = $this->access->boxesFor($this->userSession->getUser());
		if ($mine === []) {
			return new TemplateResponse(Application::APP_ID, 'denied', [], 'user', Http::STATUS_FORBIDDEN);
		}
		Util::addStyle(Application::APP_ID, 'opinion');
		$rows = [];
		foreach ($mine as $box) {
			$rows[] = [
				'name' => $box['name'],
				'enabled' => $box['enabled'],
				'new' => $this->items->counts($box['id'])['new'],
				'url' => $this->urlGenerator->linkToRoute('kdvn_opinion.reader.opinions', ['slug' => $box['slug']]),
				't' => Strings::for($box['lang']),
			];
		}
		return new TemplateResponse(Application::APP_ID, 'readerindex', ['rows' => $rows]);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function opinions(string $slug): TemplateResponse {
		$box = $this->boxes->findBySlug($slug);
		if ($box === null || !$this->access->isReader($this->userSession->getUser(), $box)) {
			return new TemplateResponse(Application::APP_ID, 'denied', [], 'user', Http::STATUS_FORBIDDEN);
		}
		Util::addScript(Application::APP_ID, 'reader');
		Util::addStyle(Application::APP_ID, 'opinion');
		return new TemplateResponse(Application::APP_ID, 'reader', [
			'config' => [
				'name' => $box['name'],
				'topics' => $box['topics'],
				'allowOther' => $box['allowOther'],
				'itemsUrl' => $this->urlGenerator->linkToRoute('kdvn_opinion.reader.items', ['slug' => $box['slug']]),
				'exportUrl' => $this->urlGenerator->linkToRoute('kdvn_opinion.reader.export', ['slug' => $box['slug']]),
				'updateUrl' => $this->urlGenerator->linkToRoute('kdvn_opinion.reader.update', ['id' => 0]),
				't' => Strings::for($box['lang']),
				'lang' => $box['lang'],
			],
		]);
	}

	/** Filters: status (new|progress|done), topic (a topic label or "__other__"), from/to (YYYY-MM-DD), q (text search). */
	#[NoAdminRequired]
	public function items(string $slug, string $status = '', string $topic = '', string $from = '', string $to = '', string $q = ''): DataResponse {
		$box = $this->boxes->findBySlug($slug);
		if ($box === null || !$this->access->isReader($this->userSession->getUser(), $box)) {
			return new DataResponse(['message' => 'Forbidden'], Http::STATUS_FORBIDDEN);
		}
		[$out, $more] = $this->collect($box, $status, $topic, $from, $to, $q, self::LIMIT);
		return new DataResponse(['items' => $out, 'more' => $more, 'counts' => $this->items->counts($box['id'])]);
	}

	/**
	 * Excel file of the opinions that match the same filters as the list (all of them, up to 20000).
	 * NoCSRFRequired: this is a GET opened as a plain link (no request-token header possible); it only reads, and only
	 * for readers. A third-party page could at most make the reader's own browser download the file.
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function export(string $slug, string $status = '', string $topic = '', string $from = '', string $to = '', string $q = ''): DataResponse|DataDownloadResponse {
		$box = $this->boxes->findBySlug($slug);
		if ($box === null || !$this->access->isReader($this->userSession->getUser(), $box)) {
			return new DataResponse(['message' => 'Forbidden'], Http::STATUS_FORBIDDEN);
		}
		[$items] = $this->collect($box, $status, $topic, $from, $to, $q, self::EXPORT_LIMIT);
		$t = Strings::for($box['lang']);
		$statusLabel = ['new' => $t['rNew'], 'progress' => $t['rProgress'], 'done' => $t['rDone']];
		$vietnam = new \DateTimeZone('Asia/Ho_Chi_Minh');
		$rows = [[$t['xNo'], $t['xDate'], $t['xTopic'], $t['xOther'], $t['xType'], $t['xName'], $t['xText'], $t['xStatus'], $t['xNote']]];
		foreach ($items as $i => $item) {
			// anonymous: the date only (UTC midnight, as stored) and no name; named: date and time in Vietnam time
			$when = (new \DateTimeImmutable('@' . $item['createdAt']))->setTimezone($item['anonymous'] ? new \DateTimeZone('UTC') : $vietnam);
			$rows[] = [
				(string)($i + 1),
				$when->format($item['anonymous'] ? 'Y-m-d' : 'Y-m-d H:i'),
				(string)($item['topic'] ?? ''),
				(string)($item['topicOther'] ?? ''),
				$item['anonymous'] ? $t['anon'] : $t['xPublic'],
				$item['anonymous'] ? '' : (string)$item['name'],
				$item['text'],
				$statusLabel[$item['status']] ?? $item['status'],
				$item['note'],
			];
		}
		$bytes = $this->writer->build($rows, $t['xSheet'], [6, 17, 28, 24, 14, 24, 80, 14, 40]);
		return new DataDownloadResponse($bytes, $box['slug'] . '-' . gmdate('Ymd') . '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	}

	#[NoAdminRequired]
	public function update(int $id, string $status = '', string $note = ''): DataResponse {
		$item = $this->items->find($id);
		// the box comes from the item, never from the request
		$box = $item === null ? null : $this->boxes->find($item['boxId']);
		if ($item === null || $box === null || !$this->access->isReader($this->userSession->getUser(), $box)) {
			return new DataResponse(['message' => 'Forbidden'], Http::STATUS_FORBIDDEN);
		}
		if (!in_array($status, ItemStore::STATUSES, true)) {
			return new DataResponse(['message' => 'Bad status'], Http::STATUS_BAD_REQUEST);
		}
		$this->items->update($id, $status, mb_substr(trim($note), 0, 2000));
		return new DataResponse(['ok' => true, 'counts' => $this->items->counts($box['id'])]);
	}

	/**
	 * The opinions of a box that match the filters, in display order. The caller has checked Access::isReader().
	 * @return array{0: list<array<string, mixed>>, 1: bool} items and whether more matched than $limit
	 */
	private function collect(array $box, string $status, string $topic, string $from, string $to, string $q, int $limit): array {
		$filter = ['status' => $status, 'topic' => $topic];
		if (($ts = $this->day($from)) !== null) {
			$filter['from'] = $ts;
		}
		if (($ts = $this->day($to)) !== null) {
			$filter['to'] = $ts + 86399;
		}
		$rows = $this->items->rows($box['id'], $filter, $limit + 1);
		$more = count($rows) > $limit;
		$rows = array_slice($rows, 0, $limit);

		$out = [];
		$needle = mb_strtolower(trim($q));
		foreach ($rows as $row) {
			$name = $row['anonymous'] || $row['uid'] === null ? null : ($this->userManager->get($row['uid'])?->getDisplayName() ?? $row['uid']);
			if ($needle !== '' && !str_contains(mb_strtolower($row['text'] . ' ' . ($row['topicOther'] ?? '') . ' ' . ($name ?? '')), $needle)) {
				continue;
			}
			$out[] = [
				'id' => $row['id'],
				'anonymous' => $row['anonymous'],
				'name' => $name,
				'topic' => $row['topic'],
				'topicOther' => $row['topicOther'],
				'text' => $row['text'],
				'createdAt' => $row['createdAt'],
				'status' => $row['status'],
				'note' => $row['note'],
			];
		}
		return [$this->order($out), $more];
	}

	/** YYYY-MM-DD as a UTC midnight timestamp, or null. */
	private function day(string $value): ?int {
		if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) !== 1 || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
			return null;
		}
		return gmmktime(0, 0, 0, (int)$m[2], (int)$m[3], (int)$m[1]);
	}

	/**
	 * Newest day first. Inside a day: named opinions by time, then the anonymous ones in an order made from a keyed
	 * hash of the row id, so the order of anonymous rows never shows the order in which they were sent.
	 * @param list<array<string, mixed>> $rows
	 * @return list<array<string, mixed>>
	 */
	private function order(array $rows): array {
		$secret = $this->config->getSystemValueString('secret');
		$day = fn (array $r): int => $r['createdAt'] - ($r['createdAt'] % 86400);
		usort($rows, function (array $a, array $b) use ($day, $secret): int {
			if ($day($a) !== $day($b)) {
				return $day($b) <=> $day($a);
			}
			if ($a['anonymous'] !== $b['anonymous']) {
				return $a['anonymous'] <=> $b['anonymous'];
			}
			if (!$a['anonymous']) {
				return $b['createdAt'] <=> $a['createdAt'];
			}
			return strcmp(hash_hmac('sha256', (string)$a['id'], $secret), hash_hmac('sha256', (string)$b['id'], $secret));
		});
		return $rows;
	}
}
