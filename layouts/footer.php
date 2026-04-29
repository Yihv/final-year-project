<footer>
    © <?php echo date('Y'); ?> DayTrip Planner.
</footer>

<!-- MDB -->
<script
    type="text/javascript"
    src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/9.2.0/mdb.umd.min.js"></script>
<script>
    $(document).ready(function() {
        const error = "<?php echo isset($_SESSION['error']) ? $_SESSION['error'] : '' ?>";
        if (error) {
            Swal.fire({
                icon: 'warning',
                title: 'Warning',
                text: error,
            });
            <?php unset($_SESSION['error']); ?>
        }
    });
</script>
</body>

</html>