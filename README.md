# Parkini – Smart Parking Management System

## Overview

Parkini is a Smart Parking Management System developed as an academic project at **Esprit School of Engineering – Tunisia**.

The application aims to simplify parking management by providing an organized platform for administrators and users to manage vehicles, parking spaces, reservations and maintenance operations.

The system is designed to improve parking space organization, facilitate reservations and provide a clear view of parking availability.

## Table of Contents

- [Features](#features)
- [Tech Stack](#tech-stack)
- [Architecture](#architecture)
- [Contributors](#contributors)
- [Academic Context](#academic-context)
- [Getting Started](#getting-started)
- [Installation](#installation)
- [Utilisation](#utilisation)
- [Contributions](#contributions)
- [Acknowledgments](#acknowledgments)
- [License](#license)

## Features

### Admin

- Manage users and their accounts.
- Manage vehicles.
- Manage parking spaces.
- Monitor parking availability.
- Manage reservations.
- Manage vehicle maintenance.
- Access parking management statistics.

### User

- Access a personal dashboard.
- View available parking spaces.
- Manage vehicle information.
- Make parking reservations.
- View reservation history.
- Track vehicle status.

### Parking Management

- Display parking spaces and their status.
- Identify available and occupied spaces.
- Display reserved spaces.
- Identify spaces under maintenance.

## Tech Stack

### Frontend
- HTML5
- CSS3
- JavaScript
- Canva (UI design and prototyping)

### Backend
- PHP
- MySQL

### Development Tools
- Visual Studio Code
- Git
- GitHub
- XAMPP

## Architecture

The project follows an MVC-inspired structure to organize its source code.

```text
Parkini/
│
├── assets/
│   └── CSS, JavaScript and images
│
├── config/
│   └── Database configuration
│
├── controllers/
│   └── Application controllers
│
├── includes/
│   └── Shared components
│
├── models/
│   └── Data models
│
├── views/
│   └── Application interfaces
│
├── database.sql
├── index.php
└── README.md
```

## Contributors

This project was developed collaboratively by:

1. Erij Ettayeb
2. Ezzeddine Maamouri
3. Mohamed Hassine
4. Mohamed Aziz Selmi
5. Amen Allah Sghiri
6. Mohamed Sidaoui

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**.

- Module: PW – Projet Web
- Class: 2A11
- Academic Year: 2026–2027
- Project: Parkini – Smart Parking Management System

## Getting Started

### Prerequisites

Before running the project, make sure you have:

- PHP installed.
- MySQL database.
- XAMPP or another local PHP development environment.
- A web browser.
- Git.

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/erijetteyeb123/Esprit-PW-2A11-2026-2027-Parkini.git
```

### 2. Open the project

```bash
cd Esprit-PW-2A11-2026-2027-Parkini
```

### 3. Configure the local server

- Install and launch XAMPP.
- Start Apache and MySQL.
- Place the project folder inside the `htdocs` directory.

### 4. Configure the database

- Open phpMyAdmin.
- Create the project database.
- Import the `database.sql` file.
- Check the database connection settings in the `config/` directory.

### 5. Run the application

Open your browser and navigate to:

```text
http://localhost/Esprit-PW-2A11-2026-2027-Parkini/
```

## Utilisation

1. Launch the application through your local server.
2. Access the login page.
3. Sign in using an administrator or user account.
4. Administrators can manage users, vehicles, parking spaces and maintenance.
5. Users can consult parking availability and manage reservations.

## Contributions

We welcome collaboration and improvements to the project.

### How to contribute

1. Fork or clone the repository.
2. Create a dedicated branch for your changes.

```bash
git checkout -b feature/your-feature
```

3. Implement your changes.
4. Commit your work.

```bash
git add .
git commit -m "Add: describe your changes"
```

5. Push your branch.

```bash
git push origin feature/your-feature
```

6. Create a Pull Request for review and integration.

## Acknowledgments

We would like to thank **Esprit School of Engineering** for the academic framework and guidance provided throughout this project.

We also acknowledge our instructors and all team members for their collaboration and contributions.

## License

License selection is pending agreement among the project contributors.

For licensing information, refer to the LICENSE file once a license has been selected.
