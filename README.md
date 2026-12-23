# Sixth Side

A football-pitch landing page and basic account registration/sign-in flow for the synthetic football pitch at Padang Bola Sintetik Presint 4, Putrajaya.

## Run locally with XAMPP

1. Place this folder inside `C:\xampp\htdocs\ca25014_wge`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. If setting up a fresh database, import `database.sql` using phpMyAdmin. It creates the `sixth_side` database and `users` table.
4. Check the MySQL host, username, and password in `db.php`. The defaults are `localhost`, `root`, and a blank password.
5. Open [http://localhost/ca25014_wge/](http://localhost/ca25014_wge/) in a browser. Use Apache's URL rather than opening the HTML or PHP files directly.

## Features

- Responsive landing page describing a full-size synthetic 11-a-side pitch.
- Interactive Leaflet map using OpenStreetMap tiles, centered on the supplied venue pin.
- Account registration with input validation and hashed passwords.
- Sign-in and sign-out using PHP sessions.

The map requires an internet connection to load Leaflet and OpenStreetMap tiles. No map API key is required.

The booking form is currently a front-end demonstration. It does not check live availability or save bookings to the database.

## Project files

- `index.html` — landing page and booking-form demonstration.
- `styles.css` — shared page and account-page styles.
- `register.php` — account registration.
- `login.php` — sign-in and sign-out.
- `auth.php` — shared PHP session setup and HTML escaping helper.
- `db.php` — PDO connection settings for MySQL/MariaDB.
- `database.sql` — database and users-table schema.
