<?php
/**
 * @file includes/footer.php
 * @author Abdelrahman Atia
 * @part Closes the page and loads the JavaScript at the end of the body.
 *
 * includes/footer.php - closes the document opened by includes/header.php
 * and loads the JavaScript at the end of the page so the HTML paints first.
 */
?>
</main>

<footer class="app-footer">
    <div class="container-xxl d-flex flex-wrap justify-content-between gap-2 py-3">
        <span>Northbridge Academy &middot; Student Talent Directory</span>
        <span>CET214 Web Programming &middot; Project 11</span>
    </div>
</footer>

<!-- Bootstrap's JavaScript: navbar collapse, modals, dismissible alerts -->
<script src="assets/vendor/bootstrap.bundle.min.js"></script>
<!-- Our own JavaScript: form validation, live search, delete modal, counters -->
<script src="assets/js/app.js"></script>
</body>
</html>
