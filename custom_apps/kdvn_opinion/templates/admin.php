<?php
/** @var array $_ */
$data = json_encode([
	'boxes' => $_['boxes'],
	'groups' => $_['groups'],
	'saveUrl' => $_['saveUrl'],
	'addressTemplate' => $_['addressTemplate'],
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div id="ko-admin" class="section" data-config="<?php p($data); ?>">
	<h2>Opinion boxes</h2>
	<p class="settings-hint">Each box has its own wording, topics and readers. Only members of a box's reader group can open its
		opinions: Nextcloud administrators can NOT, unless they are in that group. A box stays switched off until it has a
		reader group. The address of a box is locked after its first opinion, because it may be printed on a poster.</p>
	<div id="ko-boxes"></div>
	<button type="button" id="ko-new">Add a box</button>
</div>
