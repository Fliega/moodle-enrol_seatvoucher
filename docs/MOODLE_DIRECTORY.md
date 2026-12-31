# Listing for the Moodle Marketplace

## Name

SeatVoucher: seat licences, vouchers and client portal

## Short summary

Moodle enrolment plugin for B2B training: sell seats to organisations, enrol by voucher code, email domain or invitation link, and give each client a portal. Unused seats come back. For Moodle 4.5 to 5.3.

## Description

SeatVoucher is an enrolment method for Moodle sites that train the staff of other organisations. You create a client, give it a pool of seats for one or more courses, and hand over voucher codes. The training manager of the client sees who has started, invites colleagues and downloads the completion report, without any access to your site administration.

It works with standard Moodle and needs no other plugin and no outside service.

### Typical uses

- A training provider sells 80 places in a compliance course to a hospital.
- A continuing education centre gives each partner company its own codes and report.
- An association offers a course bundle to its member organisations until the end of the year.

### Three ways to enrol

- Voucher codes: batches of up to 20,000 codes with prefix, end date and number of uses, as CSV download. Learners enter a code or open it as a link.
- Email domain: everybody with an address of the client gets a seat at login. Subdomains are supported, public mail providers are refused.
- Invitations: a personal link by email, or one link for a team.

### Seat pools

- A pool covers one course or a bundle, with a role, a group in each course and a cohort.
- Seats that nobody uses within the days you set are free again for others.
- Every movement is listed in a ledger with the balance after it.
- The last seat is given only once, also when many people click at the same moment.
- Managers get a message when a pool is full or about to end.

### Client portal

- Seats in total, in use and free, and the progress of the learners.
- Create and revoke codes, invite by email, and take back seats, if you allow it.
- Enrolment and completion report as CSV.
- Clients see only their own organisation.

### For administrators and developers

- Twelve web service functions and events for a connection to a CRM, shop or student information system.
- Rights can be given for a single course category.
- Large batches, emails and enrolments run in the background. Cron has to run.
- Tested on PostgreSQL, MariaDB and MySQL.

### Privacy

The plugin stores who holds a seat, when it was claimed and by which way, invited email addresses, and the movements of seats. Training managers of a client see the name, email address and progress of their own learners; learners read this before they claim a seat. Unused invitations are deleted 30 days after their end. The Privacy API covers export and deletion. Nothing is sent to outside services. The support tab has links to GitHub, which open only on a click.

### Limits

The plugin takes no payments. Seats are not part of course backups, because they belong to a client and not to a course.

### First steps

1. Install the plugin and enable it under Manage enrol plugins.
2. Open Seat pools and add a client organisation.
3. Add a pool with seats and courses.
4. Create codes, or appoint a training manager who does it.

## Tags

enrolment, voucher, seats, licence, b2b, corporate training, enrolment key, client portal

## Links

- Source code: https://fliega.github.io/#plugin=moodle-enrol_seatvoucher
- Issues: https://github.com/Fliega/moodle-enrol_seatvoucher/issues
- Documentation: https://github.com/Fliega/moodle-enrol_seatvoucher#readme
