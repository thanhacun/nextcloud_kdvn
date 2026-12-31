<?php
/** @var array $_ */
?>
<main class="kv-pass">
<?php if ($_['notFound']): ?>
	<div class="kv-card kv-card--empty">
		<?php foreach ($_['messages'] as $message): ?>
			<p><?php p($message); ?></p>
		<?php endforeach; ?>
	</div>
<?php else: $L = $_['labels']; ?>
	<div class="kv-card" lang="<?php p($_['lang']); ?>" style="--kv-accent: <?php p($_['accent']); ?>; --kv-accent-text: <?php p($_['accentText']); ?>">
		<header class="kv-card__head" aria-label="<?php p($L['pass_title']); ?>">
			<b class="kv-card__type">VISITOR</b>
			<span class="kv-card__type-sub">KHÁCH · 来訪者</span>
		</header>

		<div class="kv-card__brand">
			<?php if ($_['logoUrl'] !== ''): ?>
				<img class="kv-card__logo" src="<?php p($_['logoUrl']); ?>" alt="<?php p($_['company']); ?>">
			<?php else: ?>
				<span class="kv-card__company"><?php p($_['company']); ?></span>
			<?php endif; ?>
		</div>

		<h1 class="kv-card__guest"><?php p($_['guestName']); ?></h1>
		<p class="kv-card__guest-company"><?php p($_['guestCompany']); ?></p>

		<?php if ($_['notice'] !== ''): ?>
			<p class="kv-card__notice"><?php p($_['notice']); ?></p>
		<?php endif; ?>

		<dl class="kv-card__facts">
			<div><dt><?php p($L['host']); ?></dt><dd><?php p($_['hostName']); ?></dd></div>
			<div><dt><?php p($L['when']); ?></dt><dd><?php p($_['when']); ?></dd></div>
			<?php if (!$_['ended'] && $_['roomName'] !== ''): ?>
				<div><dt><?php p($L['room']); ?></dt><dd><?php p($_['roomName']); ?></dd></div>
			<?php endif; ?>
			<?php if (!$_['ended'] && $_['address'] !== ''): ?>
				<div><dt><?php p($L['address']); ?></dt><dd><?php p($_['address']); ?></dd></div>
			<?php endif; ?>
		</dl>

		<?php if (!$_['ended']): ?>
			<div id="kv-qr" class="kv-card__qr" data-value="<?php p($_['qrValue']); ?>" role="img" aria-label="QR code"></div>
			<p class="kv-card__hint"><?php p($_['showHint']); ?></p>
			<p class="kv-card__tip"><?php p($L['pass_brightness']); ?></p>
			<footer class="kv-card__foot"><span><?php p($L['pass_code']); ?></span> <strong><?php p($_['code']); ?></strong></footer>
		<?php endif; ?>
	</div>
<?php endif; ?>
</main>
