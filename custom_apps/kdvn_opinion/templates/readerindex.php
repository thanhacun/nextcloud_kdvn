<?php
/** @var array $_ */
?>
<div id="app-content">
<div class="ko-wrap">
	<h1>Opinion boxes</h1>
	<ul class="ko-list">
	<?php foreach ($_['rows'] as $row): ?>
		<li><a href="<?php p($row['url']); ?>"><?php p($row['name']); ?></a>
			<span class="ko-badge<?php if ($row['new'] > 0) { p(' is-on'); } ?>"><?php p($row['t']['rNew'] . ': ' . $row['new']); ?></span>
			<?php if (!$row['enabled']): ?><span class="ko-badge">off</span><?php endif; ?>
		</li>
	<?php endforeach; ?>
	</ul>
</div>
</div>
