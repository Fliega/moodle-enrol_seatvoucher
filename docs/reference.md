# SeatVoucher: reference

## Compatibility

| | |
| --- | --- |
| Component | `enrol_seatvoucher` |
| Install path | `enrol/seatvoucher` (`public/enrol/seatvoucher` in Moodle 5.1 and later) |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | PostgreSQL, MariaDB and MySQL (tested) |
| Release | 1.0.0 (stable) |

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
*Site administration > Server > Web services > API documentation*, and an example is in the [guide](GUIDE.md#web-services).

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

## Custom integrations

Connections to a student information system, CRM or shop, and special export formats, can be requested with the
[integration form](https://github.com/Fliega/moodle-enrol_seatvoucher/issues/new?template=custom_integration.yml). The
[list of requests](https://github.com/Fliega/moodle-enrol_seatvoucher/issues) is also the roadmap.
