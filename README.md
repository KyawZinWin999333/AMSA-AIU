# AMSA AIU — Association Website

A PHP-based website for the AIU Myanmar Students' Association (AMSA) at Albukhary International University, Malaysia.

**Live website:** [amsa-aiu.com](https://amsa-aiu.com/)

## Overview

The website provides public association information, committee and developer team pages, events and news, achievements, fundraising information, a contact workflow, and a frontend chatbot interface. The PHP application uses a MySQL-compatible database.

## Source included

- Main public-facing PHP and HTML pages
- CSS, JavaScript, and the supplied frontend library source
- Shared database, session, CSRF, and application helpers using environment-provided credentials
- Contact workflow source
- Data-free SQL schema snapshot (no exported records)

## Local setup notes

Use a local PHP environment with MySQLi and a MySQL-compatible server. Create an **empty local database** and review/import `database/schema.sql`. Set these environment variables in your PHP runtime: `AMSA_DB_HOST`, `AMSA_DB_USER`, `AMSA_DB_PASS`, and `AMSA_DB_NAME`. An example configuration is included in `.env.example`; it is documentation and is not loaded automatically. Use dummy data for local development. Do not connect this copy to the live database. Email forwarding is disabled by default in this portfolio copy; only enable it in an authorized deployment. Static non-association contact details were replaced with the public association email address.

This is a portfolio source snapshot, not a complete deployable copy. The original uploaded media, private documents, database records, administrative and points interfaces, election and CETU subsystems, internal documentation, and old Git history are excluded. Some pages depend on omitted media or modules. No full runtime or security test was performed against the live site. Do not deploy this snapshot over the live installation.

## Attribution

This project was developed for AMSA AIU. Original project contributors are credited in the supplied developer-team page. Third-party libraries retain their original license notices. Confirm association approval before redistribution; no additional open-source license is granted by this snapshot.
