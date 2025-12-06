<?php
// includes/footer.php
?>
    </div> <!-- .container -->
</main>

<footer class="footer">
    <p>&copy; <?php echo date('Y'); ?> Supermarket POS. All rights reserved.</p>
</footer>

<!-- Expose BASE_URL to JS -->
<script>
    window.BASE_URL = '<?php echo BASE_URL; ?>';
</script>

<!-- Main JS (barcode lookup, etc.) -->
<script src="<?php echo BASE_URL; ?>/assets/js/main.js?v=1"></script>

<!-- Dark mode toggle script -->
<script>
(function () {
    var body = document.body;
    var btn = document.getElementById('themeToggleBtn');
    var icon = document.getElementById('themeToggleIcon');

    function setIcon(theme) {
        if (!icon) return;
        if (theme === 'dark') {
            icon.classList.remove('fa-moon');
            icon.classList.add('fa-sun');
        } else {
            icon.classList.remove('fa-sun');
            icon.classList.add('fa-moon');
        }
    }

    function applyTheme(theme, save) {
        if (!body) return;

        if (theme === 'dark') {
            body.classList.add('dark-mode');
        } else {
            body.classList.remove('dark-mode');
            theme = 'light';
        }

        setIcon(theme);

        if (save) {
            try {
                localStorage.setItem('pos_theme', theme);
            } catch (e) {}
        }
    }

    // On load: read saved theme (default: light)
    var savedTheme = 'light';
    try {
        var stored = localStorage.getItem('pos_theme');
        if (stored === 'dark' || stored === 'light') {
            savedTheme = stored;
        }
    } catch (e) {}

    applyTheme(savedTheme, false);

    if (btn) {
        btn.addEventListener('click', function () {
            var newTheme = body.classList.contains('dark-mode') ? 'light' : 'dark';
            applyTheme(newTheme, true);
        });
    }
})();
</script>

</body>
</html>
