<?php
/** @var array $_ */
?>
<div id="kv-admin" class="section" data-save-url="<?php p($_['saveUrl']); ?>">
	<h2>Vision</h2>
	<p class="settings-hint">Who may edit: Nextcloud admins plus the editor group. Who may read: everyone signed in except the denied group
		(temporary/guest accounts). Admins and editors are never denied. The vision itself is edited in the Vision app (top bar, Edit).</p>
	<p><label>Editor group <input type="text" id="kv-editor" maxlength="64" value="<?php p($_['editorGroup']); ?>"></label></p>
	<p><label>Denied group <input type="text" id="kv-denied" maxlength="64" value="<?php p($_['deniedGroup']); ?>"></label>
		<span class="settings-hint">leave empty to deny nobody</span></p>
	<p><input type="checkbox" id="kv-banner" class="checkbox" <?php if ($_['banner']) { p('checked'); } ?>>
		<label for="kv-banner">Show the thin vision bar under the header on every page, until the user has opened the full Vision page
			(it comes back when a new version is published)</label></p>
	<p><input type="checkbox" id="kv-force" class="checkbox" <?php if ($_['force']) { p('checked'); } ?>>
		<label for="kv-force">Force the Vision widget into every user's dashboard (added first on save, and put back daily if a user removes it)</label></p>
	<button type="button" id="kv-save" class="primary">Save</button> <span id="kv-status"></span>
</div>
