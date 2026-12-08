<nav aria-label="Main navigation">
    <a href="index.php">Equipment</a>
    <a href="borrowers.php">Borrowers</a>
    <a href="checkout.php">New Checkout</a>
    <a href="returns.php">Returns</a>
    <form method="post" action="logout.php">
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <button>Sign out</button>
    </form>
</nav>
