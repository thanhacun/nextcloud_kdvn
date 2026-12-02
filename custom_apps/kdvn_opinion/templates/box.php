<?php
/** @var array $_ */
$box = $_['box'];
$t = $_['t'];
$hasTopics = $box['topics'] !== [] || $box['allowOther'];
?>
<div id="<?php p($_['embed'] ? 'ko-embed' : 'app-content'); ?>" class="ko-theme-<?php p($box['theme']); ?><?php if ($_['embed']) { p(' ko-embed'); } ?>">
<div class="ko-wrap ko-theme-<?php p($box['theme']); ?>" id="ko-root"
	data-submit-url="<?php p($_['submitUrl']); ?>"
	data-tick="<?php p($box['pubTick'] !== '' ? '1' : '0'); ?>"
	data-topics="<?php p($hasTopics ? '1' : '0'); ?>"
	data-err-generic="<?php p($t['errGeneric']); ?>"
	data-sending="<?php p($t['sending']); ?>"
	data-send="<?php p($t['send']); ?>">
	<?php if ($_['readerUrl'] !== ''): ?><p class="ko-box-link"><a href="<?php p($_['readerUrl']); ?>"><?php p($t['rOpen']); ?></a></p><?php endif; ?>
	<div id="ko-form">
		<h1><?php p($box['name']); ?></h1>
		<?php if ($box['intro'] !== ''): ?><p class="ko-intro"><?php p($box['intro']); ?></p><?php endif; ?>
		<?php if ($box['consent'] !== ''): ?><div class="ko-consent"><?php p($box['consent']); ?></div><?php endif; ?>

		<fieldset class="ko-field">
			<legend><?php p($t['choice']); ?></legend>
			<?php if ($box['anonAllowed']): ?>
			<label class="ko-opt"><input type="radio" name="ko-mode" value="anon" checked>
				<b><?php p($t['anon']); ?></b><small><?php p($box['anonText']); ?></small></label>
			<?php endif; ?>
			<label class="ko-opt"><input type="radio" name="ko-mode" value="pub"<?php if (!$box['anonAllowed']) { p(' checked'); } ?>>
				<b><?php p($t['pub']); ?></b><small><?php p($box['pubText']); ?></small></label>
		</fieldset>

		<?php if ($hasTopics): ?>
		<fieldset class="ko-field">
			<legend><?php p($t['topic']); ?></legend>
			<?php foreach ($box['topics'] as $topic): ?>
			<label class="ko-topic"><input type="radio" name="ko-topic" value="<?php p($topic); ?>"><?php p($topic); ?></label>
			<?php endforeach; ?>
			<?php if ($box['allowOther']): ?>
			<label class="ko-topic"><input type="radio" name="ko-topic" value="" id="ko-other"><?php p($t['other']); ?></label>
			<input type="text" id="ko-other-text" class="ko-hidden" maxlength="255" placeholder="<?php p($t['otherPlaceholder']); ?>">
			<?php endif; ?>
		</fieldset>
		<?php endif; ?>

		<fieldset class="ko-field">
			<legend><?php p($t['opinion']); ?></legend>
			<textarea id="ko-text" maxlength="4000" placeholder="<?php p($t['placeholder']); ?>"></textarea>
			<div class="ko-count"><span id="ko-count">0</span>/4000</div>
		</fieldset>

		<?php if ($box['pubTick'] !== ''): ?>
		<label class="ko-tick ko-hidden" id="ko-tick-row"><input type="checkbox" id="ko-tick"><span><?php p($box['pubTick']); ?></span></label>
		<?php endif; ?>

		<div class="ko-error" id="ko-error" role="alert"></div>
		<button type="button" class="primary" id="ko-send" disabled><?php p($t['send']); ?></button>
	</div>

	<div id="ko-done" class="ko-thanks ko-hidden">
		<h2><?php p($t['thanksTitle']); ?></h2>
		<p><?php p($box['thanks']); ?></p>
		<button type="button" id="ko-again"><?php p($t['again']); ?></button>
	</div>
</div>
</div>
