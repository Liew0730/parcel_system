    </div> <!-- /.main-content -->
</div> <!-- /.app-shell -->

<script>
    window.APP_BASE_URL = '<?= BASE_URL ?>';
    window.LOCATION_UPDATE_INTERVAL = <?= LOCATION_UPDATE_INTERVAL ?>;
    window.RIDER_INITIAL_STATUS = '<?= $riderStatus ?? 'offline' ?>';
</script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script src="<?= BASE_URL ?>/assets/js/tracking.js"></script>
<script src="<?= BASE_URL ?>/assets/js/rider.js"></script>
<?= $extraScripts ?? '' ?>
</body>
</html>
