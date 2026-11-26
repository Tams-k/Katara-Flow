<?php
$pageScripts = $pageScripts ?? [];
foreach ($pageScripts as $script) {
    echo '  <script src="' . e($script) . '"></script>' . "\n";
}
// Signed-in pages: send the browser to the idle sign-out page when nothing has happened for a while.
if (!empty($_SESSION['user_id'])):
?>
  <script>
    (function () {
      var limit = <?php echo (int) IDLE_TIMEOUT_SECONDS; ?> * 1000, timer;
      function reset() {
        clearTimeout(timer);
        timer = setTimeout(function () { window.location.href = 'logout.php?idle=1'; }, limit);
      }
      ['click', 'keydown', 'mousemove', 'touchstart', 'scroll'].forEach(function (name) {
        document.addEventListener(name, reset, { passive: true });
      });
      reset();
    })();
  </script>
<?php endif; ?>
</body>
</html>