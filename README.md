# SeatVoucher: seat licences and vouchers for Moodle

An enrolment method for sites that sell or provide training to organisations. Each client gets seat pools for one or more courses.
Learners take a seat with a voucher code, by the domain of their email address or through an invitation link. Training managers of
the client look after their seats in a portal of their own, without any access to the administration of the site.

[![CI](https://github.com/Fliega/moodle-enrol_seatvoucher/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Fliega/moodle-enrol_seatvoucher/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/Fliega/moodle-enrol_seatvoucher?label=release)](https://github.com/Fliega/moodle-enrol_seatvoucher/releases)
![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
[![License: GPL v3 or later](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE)

[Features](#features) · [Compatibility](#compatibility) · [Installation](#installation) · [Guide](docs/GUIDE.md) ·
[Changelog](CHANGELOG.md) · [Support](SUPPORT.md)

![Seat pool of a hospital with seats in use, learners and their progress](docs/screenshots/pool.png)

## Features

### Administrators

- **Client organisations** with contract dates, email domains, notes and training managers
- **Seat pools** for one course or a bundle, with a role, a group in each course and a cohort
- **Unused seats come back:** if nobody opens a course within the days you set, the seat is free again
- **Ledger:** every seat that is taken, returned, added or removed, with the balance after it, as a page and as CSV
- Notices before a pool ends and when its last seat is taken
- Web services and events for a connection to other systems

### Learners

- **Voucher code:** typed in on the enrolment page of the course, or opened as a link
- **Email domain:** a seat at login for everybody with an address of the organisation
- **Invitation:** a personal link by email, or a link for a whole team

### Training managers of a client

- Seats in total, in use and free, and who has started or completed the courses
- Create and revoke codes, up to the number of free seats
- Invite people by email
- Take back seats, for example after somebody has left
- Download enrolments and completion of their own organisation as CSV

## Screenshots

| Client portal | Codes of a pool |
| --- | --- |
| ![Portal of a client with two pools](docs/screenshots/portal.png) | ![Batches of voucher codes with uses and status](docs/screenshots/codes.png) |

| Redeeming a code | On a phone |
| --- | --- |
| ![Page for the voucher code](docs/screenshots/claim.png) | <img src="docs/screenshots/phone.png" alt="Learners of a pool on a phone" width="270"> |

## Compatibility

| | |
| --- | --- |
| Component | `enrol_seatvoucher` |
| Install path | `enrol/seatvoucher` (`public/enrol/seatvoucher` in Moodle 5.1 and later) |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | PostgreSQL, MariaDB and MySQL (tested) |
| Release | 1.0.0 (stable) |

## Quality

Figures of version 1.0.0.

| What | How much |
| --- | --- |
| Unit tests | 77 tests with 695 checks, on Moodle 4.5 and 5.3, each on PostgreSQL 17, MariaDB 11.8 and MySQL 8.4 |
| Browser tests | 12 scenarios with 217 steps in Chrome on Moodle 4.5 and 5.3 and in Firefox on 5.3, with accessibility checks (axe) |
| Seats at the same moment | 480 requests of 240 people from 24 processes for 200 seats: exactly 200 seats, enrolments and ledger entries |
| Limited code at the same moment | 240 requests of 120 people for a code with 50 uses: exactly 50 seats |
| Realistic data | 6 clients, 12 pools, 300 learners in one pool, a batch of 5,000 codes, 60 invitations; an invitation accepted from its email, caught by a test mail server |
| Access | 27 addresses opened as visitor, guest, learner, two training managers and administrator |
| Appearance | Pages looked at from 390 to 1920 pixels wide, contrast measured in dark mode |

Not tested: Safari, screen readers with real users, sending through a real mail provider, and sites with several web servers. The
figures do not replace a trial on your own site. How to repeat the tests is described in the [test plan](docs/TEST_PLAN.md).

## Installation

1. Download the ZIP file from the [releases page](https://github.com/Fliega/moodle-enrol_seatvoucher/releases) and upload it under
   *Site administration > Plugins > Install plugins*. Alternatively, copy the plugin to the install path above.
2. Open *Site administration > Notifications* and complete the installation.
3. Enable *Vouchers and seat licences* under *Site administration > Plugins > Enrolments > Manage enrol plugins*.
4. Open *Seat pools* in the same section and add an organisation, a pool and its courses.

Cron has to run. It sends invitations, creates large batches of codes, enrols learners in courses that are added later, and takes
back unused seats.

## Configuration

| Setting | Default | Purpose |
| --- | --- | --- |
| Default role | Student | Role of the learners in the courses of a new pool |
| Length of the codes | 8 | Random characters behind the prefix: 8, 12 or 16 |
| Days an invitation is valid | 30 | Unused invitations are deleted 30 days after their end |
| Bind invitations to the address | On | Only the account with the invited address can accept |
| Notice before a pool ends | 30, 7 | Days before the end |
| Show notices about further development | On | Line below the pages of administration and portal with a link to GitHub |

> [!IMPORTANT]
> Seats by email domain need a trustworthy address. Keep *Email change confirmation* (site security settings) switched on, or lock the email
> field in the authentication method. Otherwise the plugin gives no seats by domain, because anybody could enter an address of the
> client.

## Capabilities

| Capability | Default roles | Purpose |
| --- | --- | --- |
| `enrol/seatvoucher:manageorgs` | Manager | Organisations and their training managers |
| `enrol/seatvoucher:managepools` | Manager | Pools, codes, invitations and learners. In a category: pools whose courses all lie there |
| `enrol/seatvoucher:clientportal` | Authenticated user | Portal, only for organisations in which the person is a training manager |
| `enrol/seatvoucher:claim` | Authenticated user | Take a seat |

## Web services

The service *SeatVoucher* is disabled after the installation. It offers `enrol_seatvoucher_get_organisations`,
`create_organisation`, `get_pools`, `create_pool`, `update_pool_seats`, `create_codes`, `revoke_code`, `get_seats`, `assign_seat`,
`release_seat`, `get_ledger` and `claim_code`. Each function checks the same rights as the pages. Parameters are listed under
*Site administration > Server > Web services > API documentation*, and an example is in the [guide](docs/GUIDE.md#web-services).

Other plugins can listen to events such as `\enrol_seatvoucher\event\seat_claimed`, `seat_reclaimed` and `pool_exhausted`.

## Security and privacy

- Seats are counted inside of a lock, so that the last seat is never given twice.
- The secret of an invitation is stored as a hash. A link is shown once.
- After ten wrong codes, an account has to wait for 15 minutes.
- Training managers see name, email address and progress of the people with a seat of their organisation. Learners read this
  before they claim a seat.
- The Privacy API covers export and deletion. After a deletion, the ledger keeps its numbers without the person.

## Limitations

- The plugin sells nothing and takes no payment.
- Seats are not part of course backups, because they belong to an organisation and not to a course.
- A person can hold one seat in each pool.
- When a seat is taken back, the enrolment ends. Moodle keeps grades as after any other unenrolment.
- Pools that were used can be archived, but not deleted, so that the ledger stays complete.

## Documentation

- [Guide](docs/GUIDE.md) for administrators and training managers
- [Test plan](docs/TEST_PLAN.md)
- [Changelog](CHANGELOG.md) and [upgrade notes](UPGRADING.md)

## Custom integrations

Connections to a student information system, CRM or shop, and special export formats, can be requested with the
[integration form](https://github.com/Fliega/moodle-enrol_seatvoucher/issues/new?template=custom_integration.yml). The
[list of requests](https://github.com/Fliega/moodle-enrol_seatvoucher/issues) is also the roadmap.

## License

Copyright 2026 [Fliega](http://fliega.com). GNU General Public License v3 or later, see [LICENSE](LICENSE). Use at your own risk.
