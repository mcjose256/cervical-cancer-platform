<?php
/**
 * Common Footer Template
 * Included at the bottom of every page
 */
?>
    </div> <!-- Close page-wrapper from header.php -->
    
    <!-- Footer Section -->
    <footer class="main-footer">
        <div class="container">
            <div class="footer-content">
                <p>&copy; <?php echo date('Y'); ?> Mbarara University of Science and Technology</p>
                <p class="footer-links">
                    <a href="/cervical_cancer_platform/index.php">Home</a> |
                    <a href="/cervical_cancer_platform/pages/patients/list.php">Patients</a> |
                    <a href="/cervical_cancer_platform/pages/specimens/list.php">Specimens</a>
                    <?php if (isLoggedIn() && hasRole('admin')): ?>
                        | <a href="/cervical_cancer_platform/admin/dashboard.php">Admin</a>
                    <?php endif; ?>
                </p>
                <p class="footer-version">Version 1.0 | ML-Based Digital Histopathology Platform</p>
            </div>
        </div>
    </footer>
    
    <!-- JavaScript Files -->
    <script src="/cervical_cancer_platform/assets/js/main.js"></script>
    
    <!-- Additional page-specific JavaScript can be added here -->
    <?php if (isset($extraJS)): ?>
        <?php foreach ($extraJS as $jsFile): ?>
            <script src="<?php echo htmlspecialchars($jsFile); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
<?php
// Close database connection if it exists
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>