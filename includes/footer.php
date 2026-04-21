    </div><!-- .app-wrapper -->

    <script>
    // Live clock in sidebar
    function updateClock() {
        const now = new Date();
        const timeEl = document.getElementById('sidebarClock');
        const dateEl = document.getElementById('sidebarDate');
        if (timeEl) {
            timeEl.textContent = now.toLocaleTimeString('en-IN', {hour:'2-digit',minute:'2-digit',second:'2-digit'});
        }
        if (dateEl) {
            dateEl.textContent = now.toLocaleDateString('en-IN', {weekday:'short',day:'numeric',month:'short',year:'numeric'});
        }
    }
    updateClock();
    setInterval(updateClock, 1000);
    </script>
    <?php if (isset($extraJS)) echo $extraJS; ?>
</body>
</html>
