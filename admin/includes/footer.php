  </main>
  <footer class="foot">&copy; <?= date('Y') ?> Kopi Nusa. Sistem manajemen usaha oleh Kelompok 2.</footer>
</div>
</div>
<script>window.NUSA={base:"<?= BASE_URL ?>",csrf:"<?= csrf_token() ?>"};</script>
<script src="<?= BASE_URL ?>assets/js/admin.js"></script>
<?= $extra_js ?? '' ?>
</body>
</html>
