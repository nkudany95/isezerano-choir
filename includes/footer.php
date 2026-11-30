<?php if (current_user()): ?>
    </main>
    <footer class="foot">© <?= date('Y') ?> Korali Isezerano, ADEPR Paroisse ya Nyarugenge</footer>
  </div>
</div>
<?php endif; ?>
<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js?v=1"></script>
<?php if (!empty($extraJs)) echo $extraJs; ?>
</body>
</html>
