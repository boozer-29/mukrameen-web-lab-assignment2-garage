<?php
require "lib.php";

$errors = [1 => [], 2 => [], 3 => []];   // error messages grouped by form step
$done = null;
$f = $_POST;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Step 1: owner
    $name = trim($f["name"] ?? "");
    $username = strtolower(trim($f["username"] ?? ""));
    $email = strtolower(trim($f["email"] ?? ""));
    $phone = trim($f["phone"] ?? "");
    $pass = $f["pass"] ?? "";
    // Step 2: vehicle
    $type = $f["type"] ?? "";
    $make = trim($f["make"] ?? "");
    $model = trim($f["model"] ?? "");
    $year = (int) ($f["year"] ?? 0);
    $regno = strtoupper(trim($f["regno"] ?? ""));
    $fuel = $f["fuel"] ?? "";
    $colour = $f["colour"] ?? "";
    // Step 3: modifications
    $mods = array_values(array_intersect($f["mods"] ?? [], array_keys(MODS)));
    $budget = $f["budget"] ?? "";
    $dropoff = $f["dropoff"] ?? "";
    $notes = trim($f["notes"] ?? "");

    if (strlen($name) < 3) $errors[1][] = "Full name is too short.";
    if (!preg_match('/^[a-z0-9_]{4,15}$/', $username)) $errors[1][] = "Username: 4-15 letters, numbers or _ only.";
    elseif (find_member($username)) $errors[1][] = "That username is taken.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[1][] = "Email address is not valid.";
    elseif (find_member($email)) $errors[1][] = "That email already has an account. Log in instead.";
    if (!preg_match('/^[6-9][0-9]{9}$/', $phone)) $errors[1][] = "Phone must be a 10-digit mobile number.";
    if (strlen($pass) < 6) $errors[1][] = "Password needs at least 6 characters.";
    if ($pass !== ($f["pass2"] ?? "")) $errors[1][] = "Passwords do not match.";

    if (!in_array($type, ["Car", "Bike"], true)) $errors[2][] = "Pick car or bike.";
    if ($make === "") $errors[2][] = "Enter the make (e.g. Honda).";
    if ($model === "") $errors[2][] = "Enter the model (e.g. City).";
    if ($year < 1990 || $year > (int) date("Y")) $errors[2][] = "Pick the year of manufacture.";
    if (!preg_match('/^[A-Z]{2}[ -]?[0-9]{1,2}[ -]?[A-Z]{1,3}[ -]?[0-9]{4}$/', $regno)) $errors[2][] = "Registration number should look like KA 01 AB 1234.";
    if (!in_array($fuel, FUELS, true)) $errors[2][] = "Pick the fuel type.";
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $colour)) $errors[2][] = "Pick the current colour.";

    if (!$mods) $errors[3][] = "Select at least one modification.";
    if (!in_array($budget, BUDGETS, true)) $errors[3][] = "Pick your budget.";
    $tomorrow = date("Y-m-d", strtotime("+1 day"));
    if (!DateTime::createFromFormat("Y-m-d", $dropoff) || $dropoff < $tomorrow) $errors[3][] = "Drop-off date must be tomorrow or later.";
    if (!isset($f["agree"])) $errors[3][] = "Please accept the workshop terms.";

    if (!$errors[1] && !$errors[2] && !$errors[3]) {
        $members = load_members();
        $done = [
            "build_id" => "TLC-" . str_pad(count($members) + 101, 4, "0", STR_PAD_LEFT),
            "name" => $name,
            "username" => $username,
            "email" => $email,
            "phone" => $phone,
            "password" => password_hash($pass, PASSWORD_DEFAULT), // hashed, not plain text
            "type" => $type,
            "make" => $make,
            "model" => $model,
            "year" => $year,
            "regno" => $regno,
            "fuel" => $fuel,
            "colour" => $colour,
            "mods" => $mods,
            "budget" => $budget,
            "dropoff" => $dropoff,
            "notes" => $notes,
            "joined" => date("d M Y, h:i A"),
        ];
        $members[$username] = $done;
        if (!save_members($members)) {
            $errors[3][] = "Could not save your booking. Check the folder is writable.";
            $done = null;
        }
    }
}

// The step to open first: the first one with an error, otherwise step 1
$startStep = 1;
foreach ($errors as $step => $list) { if ($list) { $startStep = $step; break; } }

function val($k) { return esc($_POST[$k] ?? ""); }
function sel($k, $v) { return (string) ($_POST[$k] ?? "") === (string) $v ? "selected" : ""; }
function step_errors($list) {
    if (!$list) return;
    echo '<div class="oops"><b>Fix these:</b><ul>';
    foreach ($list as $e) echo "<li>" . esc($e) . "</li>";
    echo "</ul></div>";
}

top("Book a Build");
?>

<?php if ($done): ?>
    <section class="ticket">
        <div class="ticket-top">
            <p class="kicker">BUILD CONFIRMED</p>
            <h1>You're on the lift, <?= esc(explode(" ", $done["name"])[0]) ?>!</h1>
            <p>Build ID <b><?= esc($done["build_id"]) ?></b> &middot; Login username <b>@<?= esc($done["username"]) ?></b></p>
        </div>
        <div class="ticket-body">
            <div class="plate"><?= esc($done["regno"]) ?></div>
            <p class="ride"><?= esc($done["year"] . " " . $done["make"] . " " . $done["model"]) ?> (<?= esc($done["type"]) ?>, <?= esc($done["fuel"]) ?>)
                <span class="swatch" style="background:<?= esc($done["colour"]) ?>"></span></p>
            <table class="bill">
                <?php foreach ($done["mods"] as $m): ?>
                    <tr><td><?= esc($m) ?></td><td><?= rupees(MODS[$m]) ?></td></tr>
                <?php endforeach; ?>
                <tr class="sum"><td>Estimated Total</td><td><?= rupees(total_cost($done["mods"])) ?></td></tr>
            </table>
            <p><b>Drop-off:</b> <?= date("l, d M Y", strtotime($done["dropoff"])) ?> &nbsp;|&nbsp; <b>Budget:</b> &#8377;<?= esc($done["budget"]) ?></p>
            <a href="login.php" class="go">Log In to My Garage &rarr;</a>
        </div>
    </section>

<?php else: ?>
    <section class="intro">
        <h1>BOOK YOUR <span>BUILD</span></h1>
        <p>Register your ride, pick your mods, get an instant estimate.</p>
    </section>

    <form method="post" id="wizard" data-start="<?= $startStep ?>" novalidate>
        <div class="progress">
            <div class="bar"><div class="bar-fill"></div></div>
            <div class="labels"><span data-for="1">01 Owner</span><span data-for="2">02 Vehicle</span><span data-for="3">03 Mods</span></div>
        </div>

        <!-- STEP 1 -->
        <div class="step" data-step="1">
            <?php step_errors($errors[1]); ?>
            <div class="js-oops oops" style="display:none;"></div>
            <div class="two">
                <label>Full Name<input type="text" name="name" value="<?= val("name") ?>" placeholder="Mukrameen Khan"></label>
                <label>Username<input type="text" name="username" value="<?= val("username") ?>" placeholder="turbo_king"></label>
                <label>Email<input type="email" name="email" value="<?= val("email") ?>" placeholder="you@mail.com"></label>
                <label>Mobile<input type="tel" name="phone" maxlength="10" value="<?= val("phone") ?>" placeholder="9XXXXXXXXX"></label>
                <label>Password<input type="password" name="pass" placeholder="6+ characters"></label>
                <label>Confirm Password<input type="password" name="pass2"></label>
            </div>
            <div class="nav-btns"><span></span><button type="button" class="next">Next: Vehicle &rarr;</button></div>
        </div>

        <!-- STEP 2 -->
        <div class="step" data-step="2">
            <?php step_errors($errors[2]); ?>
            <div class="js-oops oops" style="display:none;"></div>
            <div class="toggle">
                <label><input type="radio" name="type" value="Car" <?= ($_POST["type"] ?? "") === "Car" ? "checked" : "" ?>><span>&#128663; Car</span></label>
                <label><input type="radio" name="type" value="Bike" <?= ($_POST["type"] ?? "") === "Bike" ? "checked" : "" ?>><span>&#127949; Bike</span></label>
            </div>
            <div class="two">
                <label>Make<input type="text" name="make" value="<?= val("make") ?>" placeholder="Maruti / Royal Enfield"></label>
                <label>Model<input type="text" name="model" value="<?= val("model") ?>" placeholder="Swift / Classic 350"></label>
                <label>Year
                    <select name="year">
                        <option value="">Select year</option>
                        <?php for ($y = (int) date("Y"); $y >= 1990; $y--): ?><option <?= sel("year", $y) ?>><?= $y ?></option><?php endfor; ?>
                    </select>
                </label>
                <label>Registration No.<input type="text" name="regno" value="<?= val("regno") ?>" placeholder="KA 01 AB 1234" class="upper"></label>
                <label>Fuel
                    <select name="fuel">
                        <option value="">Select fuel</option>
                        <?php foreach (FUELS as $x): ?><option <?= sel("fuel", $x) ?>><?= $x ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label>Current Colour<input type="color" name="colour" value="<?= esc($_POST["colour"] ?? "#c0c0c0") ?>"></label>
            </div>
            <div class="nav-btns"><button type="button" class="back">&larr; Back</button><button type="button" class="next">Next: Mods &rarr;</button></div>
        </div>

        <!-- STEP 3 -->
        <div class="step" data-step="3">
            <?php step_errors($errors[3]); ?>
            <div class="js-oops oops" style="display:none;"></div>
            <p class="small-title">Pick your modifications</p>
            <div class="mods">
                <?php foreach (MODS as $mod => $price): ?>
                    <label class="mod">
                        <input type="checkbox" name="mods[]" value="<?= esc($mod) ?>" data-price="<?= $price ?>" <?= in_array($mod, $_POST["mods"] ?? [], true) ? "checked" : "" ?>>
                        <span class="mod-name"><?= esc($mod) ?></span>
                        <span class="mod-price"><?= rupees($price) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="estimate">Estimated cost: <b id="estimate">&#8377;0</b></div>
            <div class="two">
                <label>Budget
                    <select name="budget">
                        <option value="">Select budget</option>
                        <?php foreach (BUDGETS as $b): ?><option value="<?= $b ?>" <?= sel("budget", $b) ?>>&#8377;<?= $b ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label>Drop-off Date<input type="date" name="dropoff" value="<?= val("dropoff") ?>" min="<?= date("Y-m-d", strtotime("+1 day")) ?>"></label>
            </div>
            <label>Notes for the mechanic<textarea name="notes" rows="2" placeholder="e.g. matte black wrap, keep stock seats"><?= val("notes") ?></textarea></label>
            <label class="agree"><input type="checkbox" name="agree" <?= isset($_POST["agree"]) ? "checked" : "" ?>> I agree that modifications must follow RTO rules and the estimate may change after inspection.</label>
            <div class="nav-btns"><button type="button" class="back">&larr; Back</button><button type="submit" class="submit">Register &amp; Book</button></div>
            <p class="switch">Already a member? <a href="login.php">Log in</a></p>
        </div>
    </form>
<?php endif; ?>

<?php bottom(); ?>
