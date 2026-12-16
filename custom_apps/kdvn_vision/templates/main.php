<?php
/** @var array $_ */
$v = $_['version'];
?>
<div id="app-content">
	<div id="kv-app" class="kv" data-lang="both">
		<div class="kv-toolbar">
			<span>Ngôn ngữ / 言語:</span>
			<button type="button" data-l="ja">日本語</button>
			<button type="button" data-l="vi">Tiếng Việt</button>
			<button type="button" data-l="both" class="is-on">JA + VI</button>
			<span class="kv-spacer"></span>
			<?php if (count($_['versions']) > 1) { ?>
				<label>Năm / 年度:
					<select id="kv-version" data-base="<?php p($_['pageUrl']); ?>">
						<?php foreach ($_['versions'] as $o) { ?>
							<option value="<?php p((string)$o['id']); ?>" <?php if ($v && $v['id'] === $o['id']) { p('selected'); } ?>>
								<?php p($o['year'] . ($o['status'] === 'draft' ? ' (draft)' : ($o['status'] === 'archived' ? ' (archive)' : ''))); ?>
							</option>
						<?php } ?>
					</select>
				</label>
			<?php } ?>
			<?php if ($v) { ?><button type="button" id="kv-print" class="primary">In / Lưu PDF · 印刷</button><?php } ?>
			<?php if ($_['mayEdit']) { ?><a class="button" href="<?php p($_['editUrl']); ?>">Chỉnh sửa / Edit</a><?php } ?>
		</div>
		<?php if ($v) { ?>
			<?php if ($v['status'] === 'draft') { ?><p class="kv-banner">Bản nháp: chỉ người chỉnh sửa nhìn thấy / Draft, visible to editors only.</p><?php } ?>
			<?php print_unescaped($this->inc('sheet', ['version' => $v])); ?>
		<?php } else { ?>
			<p class="kv-empty">Chưa có nội dung được công bố. / まだ公開されていません。</p>
		<?php } ?>
	</div>
</div>
