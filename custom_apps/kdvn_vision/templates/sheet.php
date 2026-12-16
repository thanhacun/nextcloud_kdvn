<?php
/** @var array $_  version: from VersionStore::map() */
$v = $_['version'];
$c = $v['content'];
$d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v['effectiveDate']);
$dateJa = $d ? $d->format('Y年n月j日') . '-' : '';
$dateVi = $d ? '(' . $d->format('d/m/Y') . ')' : '';
?>
<div class="kv-sheet">
	<div class="kv-meta">
		<div><?php p($dateJa . ' ' . $dateVi); ?></div>
		<?php if ($v['signerJa'] !== '') { ?><div class="ja"><?php p($v['signerJa']); ?></div><?php } ?>
		<?php if ($v['signerVi'] !== '') { ?><div class="vi"><b><?php p($v['signerVi']); ?></b></div><?php } ?>
	</div>
	<h1 class="ja"><?php p($c['title_ja']); ?></h1>
	<h2 class="vi"><?php p($c['title_vi']); ?></h2>
	<div class="kv-cols">
		<div class="kv-left">
			<div class="kv-sec">
				<h4><span class="ja">経営ビジョン（私たちの目指す姿）</span><span class="vi">Tầm Nhìn Kinh Doanh</span></h4>
				<div class="ja"><b><?php p($c['vision_ja']); ?></b></div>
				<div class="vi"><?php p($c['vision_vi']); ?></div>
			</div>
			<div class="kv-sec">
				<h4><span class="ja">経営方針（ビジョン実現の為の考え方・行動指針）</span><span class="vi">Phương Châm Kinh Doanh</span></h4>
				<?php foreach ($c['policies'] as $i => $r) { ?>
					<div class="kv-pol">
						<div class="t ja"><?php p(($i + 1) . '. ' . $r['tja']); ?></div>
						<div class="d ja"><?php p($r['dja']); ?></div>
						<div class="t vi hl"><?php p($r['tvi']); ?></div>
						<div class="d vi"><?php p($r['dvi']); ?></div>
					</div>
				<?php } ?>
			</div>
		</div>
		<div class="kv-right">
			<div class="kv-sec">
				<h4><span class="ja">重点取組事項（会社として取り組む主たる施策）</span><span class="vi">Các Hạng Mục Trọng Điểm Cần Triển Khai</span></h4>
				<div class="kv-items">
					<?php foreach ($c['priorities'] as $i => $r) { ?>
						<div class="kv-item">
							<div class="t ja"><?php p(($i + 1) . '. ' . $r['tja']); ?></div>
							<div class="why ja"><?php p($r['dja']); ?></div>
							<div class="t vi"><?php p($r['tvi']); ?></div>
							<div class="why vi"><?php p($r['dvi']); ?></div>
						</div>
					<?php } ?>
				</div>
			</div>
		</div>
	</div>
</div>
