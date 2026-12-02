<?php
/** @var array $_ */
$config = json_encode($_['config'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div id="app-content">
<div class="ko-wrap ko-wide" id="ko-reader" data-config="<?php p($config); ?>">
	<h1 id="ko-title"></h1>
	<div id="ko-counts" class="ko-counts"></div>
	<div id="ko-filters" class="ko-filters"></div>
	<div id="ko-msg" class="ko-muted"></div>
	<div id="ko-items"></div>
</div>
</div>
