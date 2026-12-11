<?php
require "lib.php";

if (isset($_SESSION["member"])) {
    header("Location: garage.php");
    exit;
}

$fail = false;
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $member = find_member($_POST["who"] ?? "");
    if ($member && password_verify($_POST["pass"] ?? "", $member["password"])) {
        session_regenerate_id(true);
        $_SESSION["member"] = $member["username"];
        header("Location: garage.php");
        exit;
    }
    $fail = true;
}

top("Member Login");
?>

<section class="login">
    <p class="kicker">MEMBERS ONLY</p>
    <h1>LOG IN</h1>
    <?php if ($fail): ?><div class="oops">Wrong username/email or password.</div><?php endif; ?>
    <div class="js-oops oops" style="display:none;"></div>
    <form method="post" id="loginForm" novalidate>
        <label>Username or Email<input type="text" name="who" value="<?= esc($_POST["who"] ?? "") ?>" autofocus></label>
        <label>Password
            <span class="peek-wrap"><input type="password" name="pass" id="pass"><button type="button" id="peek">&#128065;</button></span>
        </label>
        <button type="submit" class="submit wide">Enter the Garage</button>
    </form>
    <p class="switch">No account? <a href="index.php">Book your first build</a></p>
</section>

<?php bottom(); ?>
