#  Web Covoiturage — PHP Application

##  Project Overview
This carpooling project is a dynamic web application designed to facilitate ride sharing between drivers and passengers.  
It allows users to propose, search, and book rides while reducing transportation costs and environmental impact.

The application is developed using HTML, CSS, JavaScript, PHP, and a relational database for data storage.

---

##  Project Objectives
- Build a simple and intuitive carpooling platform
- Allow users to create accounts and authenticate
- Enable ride publishing, searching, and booking
- Manage ride reservations
- Provide an administration interface for system supervision

---

##  User Roles

###  Users (Drivers & Passengers)
- **Driver**: can publish carpooling trips
- **Passenger**: can search and reserve available trips

###  Administrator
- Manage users
- Manage rides
- Manage reservations
- View platform usage statistics

---

##  Main Features

###  User Side
- User registration and login
- Profile management
- Search for available rides
- Book a ride
- View booking history
- Publish new rides

###  Admin Side
- User management (add, delete, block)
- Ride management
- Reservation management
- Dashboard with statistics

---

##  Project Architecture

### Frontend
- HTML for structure
- CSS for styling
- JavaScript for interactivity

### Backend
- PHP for business logic (authentication, rides, reservations)
- MySQL database for data persistence

### Folder Structure
- `pages/` : user-facing pages
- `admin/` : administration interface
- `includes/` : shared components (header, footer, database config)

---

##  Security
- Email/password authentication
- Password hashing
- User session management
- Restricted access to admin pages

---

##  How to Run Locally
1. Install **WAMP**
2. Place the project in: C:\wamp64\www\
3. Start **Apache** and **MySQL**
4. Import the database (SQL file not included)
5. Open in browser: http://localhost/Projet_WEB_Covoiturage_VF

---

## 📌 Notes
- Database files and uploaded files are not included in this repository.
- This project was developed as an academic web development project.
