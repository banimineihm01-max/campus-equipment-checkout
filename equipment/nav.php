<aside class="sidebar">
    <a class="brand" href="index.php">
        <span class="skyline-mark" aria-hidden="true"><span class="skyline"></span></span>
        <span>University of<br>Central Chicago</span>
    </a>
    <div class="portal-name">Equipment Checkout</div>
    <nav aria-label="Main navigation">
        <a href="index.php" <?= ($section ?? '') === 'index' ? 'aria-current="page"' : '' ?>>Equipment</a>
        <a href="borrowers.php" <?= ($section ?? '') === 'borrowers' ? 'aria-current="page"' : '' ?>>Borrowers</a>
        <a href="checkout.php" <?= ($section ?? '') === 'checkout' ? 'aria-current="page"' : '' ?>>New Checkout</a>
        <a href="returns.php" <?= ($section ?? '') === 'returns' ? 'aria-current="page"' : '' ?>>Returns</a>
        <form method="post" action="logout.php">
            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
            <button>Sign out</button>
        </form>
    </nav>
</aside>
