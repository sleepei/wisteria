<?php
// views/footer.php - shared footer for all pages
?>

    <!-- newsletter inline cta for non-home pages -->

</main><!-- end main -->

<footer class="site-footer" role="contentinfo">
    <div class="container">
        <div class="footer-grid">

            <!-- brand column -->
            <div class="footer-brand">
                <span class="logo-text footer-logo">wisteria</span>
                <p>where dreams wear dark fabrics.<br>alternative fashion for the in-between.</p>
                <div class="footer-socials">
                    <a href="#" aria-label="instagram" class="social-link">ig</a>
                    <a href="#" aria-label="tiktok" class="social-link">tt</a>
                    <a href="#" aria-label="pinterest" class="social-link">pt</a>
                </div>
            </div>

            <!-- shop links -->
            <div class="footer-col">
                <h4>shop</h4>
                <ul>
                    <li><a href="/wisteria/shop.php?main_category=men">men</a></li>
                    <li><a href="/wisteria/shop.php?main_category=women">women</a></li>
                    <li><a href="/wisteria/shop.php?limited_drop=1">limited drops</a></li>
                    <li><a href="/wisteria/collections.php">collections</a></li>
                    <li><a href="/wisteria/lookbook.php">lookbook</a></li>
                </ul>
            </div>

            <!-- help links -->
            <div class="footer-col">
                <h4>help</h4>
                <ul>
                    <li><a href="/wisteria/about.php">about us</a></li>
                    <li><a href="/wisteria/contact.php">contact</a></li>
                    <li><a href="#">shipping info</a></li>
                    <li><a href="#">returns</a></li>
                    <li><a href="#">sizing guide</a></li>
                </ul>
            </div>

            <!-- account links -->
            <div class="footer-col">
                <h4>account</h4>
                <ul>
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="/wisteria/account.php">my account</a></li>
                    <li><a href="/wisteria/wishlist.php">wishlist</a></li>
                    <li><a href="/wisteria/account.php#orders">order history</a></li>
                    <li><a href="/wisteria/logout.php">logout</a></li>
                    <?php else: ?>
                    <li><a href="/wisteria/login.php">login</a></li>
                    <li><a href="/wisteria/register.php">register</a></li>
                    <?php endif; ?>
                </ul>
            </div>

        </div>

        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> wisteria. all rights reserved.</p>
            </div>
        </div>
    </div>
</footer>
</body>
</html>
