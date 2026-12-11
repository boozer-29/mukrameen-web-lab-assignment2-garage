$(function () {
    const form = $("#wizard");
    const v = name => $.trim($("[name='" + name + "']").val() || "");
    const tomorrow = new Date(Date.now() + 86400000).toISOString().slice(0, 10);

    // Checks for each step; each returns a list of problems (empty = OK)
    const checks = {
        1: function () {
            const e = [];
            if (v("name").length < 3) e.push("Full name is too short.");
            if (!/^[a-z0-9_]{4,15}$/i.test(v("username"))) e.push("Username: 4-15 letters, numbers or _ only.");
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v("email"))) e.push("Email address is not valid.");
            if (!/^[6-9][0-9]{9}$/.test(v("phone"))) e.push("Phone must be a 10-digit mobile number.");
            if ($("[name=pass]").val().length < 6) e.push("Password needs at least 6 characters.");
            if ($("[name=pass]").val() !== $("[name=pass2]").val()) e.push("Passwords do not match.");
            return e;
        },
        2: function () {
            const e = [];
            if (!$("[name=type]:checked").length) e.push("Pick car or bike.");
            if (!v("make")) e.push("Enter the make (e.g. Honda).");
            if (!v("model")) e.push("Enter the model (e.g. City).");
            if (!v("year")) e.push("Pick the year of manufacture.");
            if (!/^[A-Z]{2}[ -]?[0-9]{1,2}[ -]?[A-Z]{1,3}[ -]?[0-9]{4}$/.test(v("regno").toUpperCase())) e.push("Registration number should look like KA 01 AB 1234.");
            if (!v("fuel")) e.push("Pick the fuel type.");
            return e;
        },
        3: function () {
            const e = [];
            if (!$("[name='mods[]']:checked").length) e.push("Select at least one modification.");
            if (!v("budget")) e.push("Pick your budget.");
            if (!v("dropoff") || v("dropoff") < tomorrow) e.push("Drop-off date must be tomorrow or later.");
            if (!$("[name=agree]").is(":checked")) e.push("Please accept the workshop terms.");
            return e;
        }
    };

    // Show one step and move the progress bar
    function goTo(step) {
        $(".step").hide();
        $(".step[data-step=" + step + "]").fadeIn(300);
        $(".bar-fill").animate({ width: (step / 3 * 100) + "%" }, 400);
        $(".labels span").each(function () {
            $(this).toggleClass("active", $(this).data("for") <= step);
        });
        form.data("step", step);
        $("html, body").animate({ scrollTop: form.offset().top - 20 }, 300);
    }

    // Show a step's problems in its red box; returns true when there are none
    function report(step) {
        const problems = checks[step]();
        const box = $(".step[data-step=" + step + "] .js-oops");
        if (problems.length) {
            box.html("<b>Fix these:</b><ul><li>" + problems.join("</li><li>") + "</li></ul>").hide().slideDown(200);
        } else {
            box.slideUp(200);
        }
        return problems.length === 0;
    }

    if (form.length) {
        goTo(form.data("start") || 1);

        $(".next").click(function () {
            const step = form.data("step");
            if (report(step)) goTo(step + 1);
        });
        $(".back").click(function () {
            goTo(form.data("step") - 1);
        });

        // Final check of every step before sending to PHP
        form.submit(function (e) {
            for (let s = 1; s <= 3; s++) {
                if (!report(s)) {
                    e.preventDefault();
                    goTo(s);
                    return;
                }
            }
        });
    }

    // Live cost estimate and highlighted mod tiles
    function updateEstimate() {
        let total = 0;
        $("[name='mods[]']").each(function () {
            $(this).closest(".mod").toggleClass("on", this.checked);
            if (this.checked) total += Number($(this).data("price"));
        });
        $("#estimate").text("₹" + total.toLocaleString("en-IN"));
    }
    $("[name='mods[]']").change(updateEstimate);
    updateEstimate();

    // Type registration numbers in capitals
    $(".upper").on("input", function () {
        this.value = this.value.toUpperCase();
    });

    // Login: peek at password and check both boxes are filled
    $("#peek").click(function () {
        const p = $("#pass");
        p.attr("type", p.attr("type") === "password" ? "text" : "password");
    });
    $("#loginForm").submit(function (e) {
        if (!v("who") || !$("#pass").val()) {
            e.preventDefault();
            $(".login .js-oops").text("Enter your username/email and password.").hide().slideDown(200);
        }
    });

    // Garage page: light up the status dots one by one
    $(".status .dot").hide().each(function (i) {
        $(this).delay(200 * i).fadeIn(300);
    });
});
