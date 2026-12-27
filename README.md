# Car Rental Management System

Built with PHP, MySQL, HTML and CSS (Bootstrap stylesheet).

## Group members (Group 4)

| # | Name | ID |
|---|------|----|
| 1 | Abdiaziz Mohamed Abdi Muse | C1230383 |
| 2 | Amina Suleiman Abdisalan | C1230449 |
| 3 | Hawa Yusuf Mohamud | C1230384 |
| 4 | Sagal Heile Abdullahi | C1230721 |

## Features
- Register, login, logout and account editing with hashed passwords
- Roles: Admin, Staff, Customer
- Manage users, vehicles, customers and payments
- Customers browse cars, book with delivery ($2 per km from Heliwaa) and pay
- Staff approve, reject and return rentals, and confirm payments
- Search, filters, dashboard, reports with CSV and PDF export
- Dark mode and auto logout after 15 idle minutes

## Setup (XAMPP)
1. Copy the `car_rental` folder into `C:\xampp\htdocs`.
2. Start Apache and MySQL.
3. In phpMyAdmin, import `car_rental.sql`.
4. Open `http://localhost/car_rental/login.php`.

Admin login: admin@example.com / 1234

Bootstrap needs an internet connection. PDF export uses the FPDF library.
District distances are estimates.