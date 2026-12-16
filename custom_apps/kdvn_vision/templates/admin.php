<?php
/** @var array $_ */
?>
<div id="kv-admin" class="section" data-save-url="<?php p($_['saveUrl']); ?>">
	<h2>Vision</h2>
	<p class="settings-hint">Who may edit: Nextcloud admins plus the editor group. Who may read: everyone signed in except the denied group
		(temporary/guest accounts). Admins and editors are never denied. The vision itself is edited in the Vision app (top bar, Edit), where its editors also choose whether the vision shows in the thin bar and whether the Vision widget is sticky (both need you to allow Vision in Administration settings > Notices).</p>
	<p><label>Editor group <input type="text" id="kv-editor" maxlength="64" value="<?php p($_['editorGroup']); ?>"></label></p>
	<p><label>Denied group <input type="text" id="kv-denied" maxlength="64" value="<?php p($_['deniedGroup']); ?>"></label>
		<span class="settings-hint">leave empty to deny nobody</span></p>
	<button type="button" id="kv-save" class="primary">Save</button> <span id="kv-status"></span>
</div>
