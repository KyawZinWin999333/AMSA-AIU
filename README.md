# AMSA AIU â€” Association Website

**A real-world web platform supporting the Myanmar student community at Albukhary International University (AIU), Malaysia.**

[Visit the live website](https://amsa-aiu.com/) Â· [View the source code](https://github.com/KyawZinWin999333/AMSA-AIU) Â· [Meet the development team](devteam.html)

PHP Â· MySQL Â· HTML Â· CSS Â· JavaScript Â· Hostinger

---

## Website Preview

### Homepage

![AMSA AIU Homepage](screenshots/homepage.png)

### Events and News

![AMSA AIU Events](screenshots/events.png)

### Achievements

![AMSA AIU Achievements](screenshots/achievements.png)

---

## About the project

AMSA AIU is the website of the AIU Myanmar Students' Association. The platform provides a central point for association announcements, student engagement, community activities, cultural initiatives and official communication.

It brings public-facing information together with a PHP-based application and a MySQL-compatible database. The live website is hosted on Hostinger.

## Features

| Feature | Description |
| --- | --- |
| Association information | Introduces AMSA, its purpose and community initiatives. |
| Committee and team | Presents the association committee and credits the development team. |
| Events and news | Publishes association activities, announcements and updates. |
| Achievements | Highlights student and association accomplishments. |
| Fundraising | Presents fundraising initiatives and related information. |
| Contact workflow | Handles contact submissions using PHP, with server-side validation and CSRF-related utilities. |
| Chatbot interface | Provides a frontend chatbot interface for navigating association information. |

## Technology stack

| Layer | Technology |
| --- | --- |
| Frontend | HTML5, CSS, JavaScript, Bootstrap and supporting UI libraries |
| Backend | PHP, shared application helpers, sessions and contact handling |
| Database | MySQL-compatible relational database, MySQLi |
| Hosting | Hostinger |
| Version control | Git and GitHub |

## System architecture

```mermaid
flowchart TD
    V["Website visitors"] --> W["Public HTML and PHP pages"]
    W --> U["CSS, JavaScript and chatbot UI"]
    W --> P["PHP application logic"]
    P --> C["Database configuration and shared helpers"]
    P --> F["Contact submission workflow"]
    F --> C
    C --> D[("MySQL-compatible database")]
```

The diagram represents the main application architecture included in this repository, not every subsystem of the live production website.

## Repository structure

```text
AMSA-AIU/
â”œâ”€â”€ assets/              # Custom chatbot styles and scripts
â”œâ”€â”€ config/              # Sanitized database configuration and shared helpers
â”œâ”€â”€ css/                 # Website styling and design system
â”œâ”€â”€ database/
â”‚   â””â”€â”€ schema.sql       # Data-free database schema snapshot
â”œâ”€â”€ js/                  # Main frontend JavaScript
â”œâ”€â”€ lib/                 # Frontend libraries and supplied notices
â”œâ”€â”€ .env.example         # Example local environment settings
â”œâ”€â”€ index.php            # Main public application entry point
â”œâ”€â”€ events.php           # Events and news
â”œâ”€â”€ achievements.php     # Achievements
â”œâ”€â”€ fundraising.php      # Fundraising information
â”œâ”€â”€ contact.html         # Contact page
â”œâ”€â”€ contact_submit.php   # Contact submission handler
â”œâ”€â”€ contact_token.php    # Contact token endpoint
â”œâ”€â”€ devteam.html         # Development team and attribution
â””â”€â”€ README.md
```

## My role

**Kyaw Zin Win â€” Full Stack Developer**

I am credited as a Full Stack Developer on the association's [development team page](devteam.html). AMSA AIU is a collaborative project developed for a real student organization; the original development team retains its attribution.

This repository presents a deliberately sanitized portfolio edition of the association website, rather than a claim of sole authorship.

## Local exploration

This repository is primarily intended for source review and portfolio demonstration. It is **not** a complete production deployment.

1. Clone the repository.
2. Install a local PHP environment with MySQLi support and a MySQL-compatible database server.
3. Create an empty local database and review/import `database/schema.sql`. It contains table definitions and structural statements, but no exported production records.
4. Configure the PHP runtime using the following environment variables:

   | Variable | Purpose |
   | --- | --- |
   | `AMSA_DB_HOST` | Local database host |
   | `AMSA_DB_USER` | Local database user |
   | `AMSA_DB_PASS` | Local database password |
   | `AMSA_DB_NAME` | Local database name |
   | `AMSA_ENABLE_MAIL` | Keep set to `0` for local testing |

5. Refer to `.env.example` for the configuration format. PHP does not automatically load it; supply the environment variables through your local runtime.
6. Use only synthetic or dummy records during testing.

Some pages reference media and modules excluded from this edition. Full PHP runtime and production security testing of this snapshot have not been performed. Do not connect this copy to the live database or deploy it over the official website.

## Security and privacy

The portfolio edition intentionally separates public source code from production data and credentials.

- Production database login values were replaced with environment-provided settings.
- Database exports containing records, private uploads, internal documentation and prior Git history were excluded.
- The included SQL schema contains no exported production rows.
- Static non-association contact details were replaced with the public association email.
- Live email forwarding is disabled by default in this edition.
- Administrative, points, election and CETU subsystems and the original website media are excluded pending separate review and approval.

These controls are part of portfolio preparation, not a certification that the live website or this snapshot is free of security vulnerabilities.

## Attribution and usage

Developed for the AIU Myanmar Students' Association at Albukhary International University.

Original contributors are credited in [devteam.html](devteam.html). Third-party libraries retain their supplied notices. Association-owned content and code remain subject to the relevant permissions; no additional open-source license is granted by this repository.

**Official website:** https://amsa-aiu.com/

