<?php defined('BLUDIT') or die('Bludit CMS.'); ?>
<script>
function showAlert(text, status) {
	var toast = document.getElementById('toast');
	if (!toast) { return; }
	toast.innerHTML = text;
	toast.classList.toggle('border-destructive/40', status === 'fail');
	toast.classList.toggle('bg-destructive/10', status === 'fail');
	toast.classList.remove('hidden');
	clearTimeout(window.__bluditToastTimer);
	window.__bluditToastTimer = setTimeout(function () {
		toast.classList.add('hidden');
	}, 4000);
}
<?php if (Alert::defined()): ?>
setTimeout(function () {
	showAlert(<?php echo json_encode(Alert::get(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>, <?php echo (Alert::status() == ALERT_STATUS_FAIL) ? "'fail'" : "'ok'" ?>);
}, 200);
<?php endif; ?>
</script>
