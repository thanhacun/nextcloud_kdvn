<?php
/** @var array $_ */
?>
<div id="<?php p(!empty($_['embed']) ? 'ko-embed' : 'app-content'); ?>"<?php if (!empty($_['embed'])) { print_unescaped(' class="ko-embed"'); } ?>>
<div class="ko-wrap">
	<p class="ko-muted"><?php p($_['t']['closed']); ?></p>
</div>
</div>
