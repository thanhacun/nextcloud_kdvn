<?php
/** @var array $_ */
?>
<main class="kv-pass kv-rcard-page">
<?php if ($_['error'] !== ''): ?>
	<div class="kv-card kv-card--empty"><p><?php p($_['error']); ?></p></div>
<?php else: ?>
	<div class="kv-rcard-wrap">
		<div class="kv-rcard">
			<div class="kv-rcard__head">
				<b>REGULAR</b>
				<span>THƯỜNG XUYÊN · 常連</span>
			</div>
			<div class="kv-rcard__brand">
				<?php if ($_['logoUrl'] !== ''): ?>
					<img src="<?php p($_['logoUrl']); ?>" alt="<?php p($_['company']); ?>">
				<?php else: ?>
					<strong><?php p($_['company']); ?></strong>
				<?php endif; ?>
			</div>
			<h1 class="kv-rcard__name"><?php p($_['name']); ?></h1>
			<p class="kv-rcard__company"><?php p($_['kindLabel']); ?></p>
			<div id="kv-qr" class="kv-rcard__qr" data-value="<?php p($_['qrValue']); ?>" role="img" aria-label="QR code"></div>
			<div class="kv-rcard__foot">Đưa thẻ vào camera tại lễ tân · Hold to the reception tablet camera</div>
		</div>
		<p class="kv-rcard__note">Valid until <?php p(date('d/m/Y', $_['validUntil'])); ?>. Keep this page private: anyone with the QR can check in as this person.</p>
		<p class="kv-rcard__actions"><button type="button" id="kv-pdf">Download PDF</button></p>
		<p class="kv-rcard__note">Print the PDF at 100% (Actual size) on A4, then cut along the grey line.</p>
	</div>
<?php endif; ?>
</main>
