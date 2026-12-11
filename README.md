# Web Lab Assignment 2 - TorqueLab Customs Garage Registration

An online registration and login system for a car and bike modification garage, built with HTML, CSS, JavaScript, jQuery and PHP.

- **index.php** - three-step registration form (owner, vehicle, modifications) with a live cost estimate; shows a booking ticket on success
- **login.php** - log in with username or email and password
- **garage.php** - My Garage page, only for logged-in members
- **logout.php** - ends the session
- **lib.php** - shared settings, price list and helper functions
- **garage.css / garage.js** - styles and jQuery validation, steps and estimate

Passwords are stored as hashes with `password_hash()`. Members are saved in `members.json`, which is created automatically.

## How to run

```bash
php -S localhost:8000
```

Then open http://localhost:8000 in the browser. With XAMPP, copy the folder into `htdocs` and open http://localhost/assignment2-garage/.
