<?php
/* Match header wrapper */
if (!isset($isHome)) {
    $isHome = false;
}
?>

<?php if (!$isHome): ?>
        </div> <!-- Close .container -->
    </div> <!-- Close .main-content -->
<?php endif; ?>

<footer class="site-footer">
    &copy; <?= date('Y') ?> Hotel Management. All Rights Reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/hotel_management/assets/js/script.js"></script>
</body>
</html>