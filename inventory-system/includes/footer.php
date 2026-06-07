    </div><!-- end page-wrapper -->
</div><!-- end main-content -->

<!-- Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:9999" id="toastContainer"></div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= $assetPath ?? '../' ?>assets/js/app.js"></script>

<?php if (isset($extraJs)) echo $extraJs; ?>

</body>
</html>
