# SurfOps · South Shore Surf Co.

Database prototype by **Data Dawgs Consulting** for ITM 354 (Group 2). A PHP + MySQL website for a Waikīkī surf school, with one interface each for customers, employees and the manager.

![SurfOps homepage](docs/homepage.jpg)

## Run it in XAMPP (about 2 minutes)

1. Download this project: click the green **Code** button above, then **Download ZIP**, and unzip it.
2. Rename the unzipped folder to `surfops` (GitHub names it `SurfOps-main`).
3. Move the `surfops` folder into XAMPP's `htdocs` folder (`C:\xampp\htdocs\surfops` on Windows).
4. Open the XAMPP Control Panel and click **Start** next to **Apache** and **MySQL**.
5. Go to **http://localhost/surfops/setup.php** and click **Install SurfOps**.
6. Open **http://localhost/surfops/**

Run `setup.php` again any time to reset the demo data. Do this the morning of the presentation, since sample dates are built around the day you install.

## Sign in

Every account uses the password `surfops`.

| Username | Opens |
|---|---|
| `owner` | Manager interface: overview, scheduling, inventory, reports R1–R8, ad hoc reports, database views |
| `assistant` | Employee interface: today's lessons, check-in, boards and rentals, filming |
| `kai` / `leilani` | Instructor view: own lessons only, accept or decline offered lessons |

Customers don't sign in. They book on the homepage and look up bookings and videos by email, phone or FareHarbor reference.

## New after Dr. Chen's feedback

- **Brighter look.** Turquoise, sunshine and coral colors instead of the vintage gold. The homepage opens with "Ride your next wave in world-famous Waikīkī" and lists what you get right away.
- **Clear sign-up offer.** Sign up free and get 10% off your first lesson (code `OHANA10`).
- **Punch card.** Every 5th lesson booking, one surfer is free. It comes off the total by itself. Try booking as `kaleo.kapule72@example.com` to see it.
- **Keiki lessons.** Kids ages 5 to 12, $65 each, up to 4 per lesson.
- **Chat assistant.** The "Questions? Chat with us" button answers prices, times, kids and rentals questions and saves contact details. Staff see them under **Chat inbox**.

## Demo checklist

Open **http://localhost/surfops/requirements.php** in a second tab. It lists every requirement from the proposal (FR1.0–7.0, T1–T4, Q1–Q5, R1–R8, forms, non-functional) with an **Open** button and a box to tick as you demo it.

## What's inside

| Path | What it is |
|---|---|
| `index.php`, `book.php`, `open-times.php`, `my-bookings.php`, `my-videos.php` | Customer and partner site |
| `staff/` | Employee operational interface, including the Chat inbox |
| `manager/` | Manager interface (owner only) |
| `database/surfops.sql` | Full database: 13 tables (3NF), 6 views, indexes, CHECK constraints, sample data |
| `database/roles.sql` | Optional MySQL accounts per role with GRANTs |
| `api/chat.php` | Chat assistant: answers questions and saves leads to the Inquiry table |
| `includes/booking.php` | Booking engine: Query 1 availability, double-booking protection in a transaction |
| `config.php` | MySQL login (XAMPP defaults: user `root`, no password) |

To change the homepage photos, replace the files in `assets/img` with new photos that use the same file names. Color photos work best.

<img src="docs/phone.jpg" alt="SurfOps on a phone" width="300">

*All names and records are fictional sample data. Payments stay in FareHarbor; no card data is stored.*
