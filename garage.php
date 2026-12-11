<?php
require "lib.php";

// Only logged-in members can open their garage
$members = load_members();
$me = $members[$_SESSION["member"] ?? ""] ?? null;
if (!$me) {
    header("Location: login.php");
    exit;
}

top("My Garage");
?>

<section class="garage">
    <p class="kicker">MY GARAGE &middot; <?= esc($me["build_id"]) ?></p>
    <h1>Welcome back, <span><?= esc($me["name"]) ?></span></h1>

    <!-- Build status steps -->
    <div class="status">
        <div class="dot done">Registered<br><small><?= esc($me["joined"]) ?></small></div>
        <div class="dot now">Drop-off<br><small><?= date("d M Y", strtotime($me["dropoff"])) ?></small></div>
        <div class="dot">In Workshop</div>
        <div class="dot">Ready to Roll</div>
    </div>

    <div class="panels">
        <div class="box">
            <h2>The Ride</h2>
            <div class="plate"><?= esc($me["regno"]) ?></div>
            <p><b><?= esc($me["year"] . " " . $me["make"] . " " . $me["model"]) ?></b></p>
            <p><?= esc($me["type"]) ?> &middot; <?= esc($me["fuel"]) ?> &middot; Colour <span class="swatch" style="background:<?= esc($me["colour"]) ?>"></span></p>
        </div>

        <div class="box">
            <h2>Build Sheet</h2>
            <table class="bill">
                <?php foreach ($me["mods"] as $m): ?>
                    <tr><td><?= esc($m) ?></td><td><?= rupees(MODS[$m] ?? 0) ?></td></tr>
                <?php endforeach; ?>
                <tr class="sum"><td>Estimated Total</td><td><?= rupees(total_cost($me["mods"])) ?></td></tr>
            </table>
            <p><b>Budget:</b> &#8377;<?= esc($me["budget"]) ?></p>
            <p><b>Notes:</b> <?= esc($me["notes"] ?: "None") ?></p>
        </div>

        <div class="box">
            <h2>Owner</h2>
            <p><b>Name:</b> <?= esc($me["name"]) ?></p>
            <p><b>Username:</b> @<?= esc($me["username"]) ?></p>
            <p><b>Email:</b> <?= esc($me["email"]) ?></p>
            <p><b>Mobile:</b> <?= esc($me["phone"]) ?></p>
        </div>
    </div>

    <a href="logout.php" class="go">Log Out</a>
</section>

<?php bottom(); ?>
