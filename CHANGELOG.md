# Changelog

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow
[Semantic Versioning](https://semver.org/).

## [1.0.1] - 2027-01-01

### Fixed

- After the cohort of a pool was deleted, taking back a seat ended with an error, and the nightly task stopped at the first unused
  seat.
- Every use of a code without a limit let the client create one code more than there were free seats.
- Pasting a list of addresses again with one more name was refused when the seats were already promised to the others on the list.
  People who already had a seat were invited again, although the page said that they were left out.
- A shared link for more than 1,000 people was refused because of the limit for emails.
- Invitations that were waiting when a pool was archived were never sent after it was opened again.
- Whoever opened the link of an invitation a second time was told that it had been used, and not that the seat was already there.
- The email address of an invitation stayed in the database after its account was deleted. The nightly task also removes addresses
  that are left from earlier deletions.
- A course that was removed from a pool and added again before cron had run disappeared in spite of the message "Changes saved".
- Names of organisations, pools and batches, and the notes, were cut after a "<" as in "Under <30". Wrong signs in a short code or
  prefix are refused now, not left out.
- After a long break, sending a form led to "A required parameter (pool) was missing" once people had logged in again, or to an empty
  form for a new pool or organisation. They now get back to the form they had open. What they had typed has to be entered again.
- A training manager could find out by the number in the address which pools exist, but not whose they are.

## [1.0.0] - 2026-12-31

First release.

### Added

- Client organisations with contract dates, email domains and training managers
- Seat pools for one or more courses, with role, groups and cohort
- Voucher codes in batches of up to 20,000, with prefix, end date, number of uses and CSV download
- Seats at login by email domain
- Invitations by email, and links for several people
- Unused seats are taken back after a number of days
- Client portal with seats, codes, invitations, progress and CSV download
- Ledger of all seat movements
- Notices before a pool ends and when its last seat is taken
- Web services and events for other systems
- Privacy support

[1.0.1]: https://github.com/Fliega/moodle-enrol_seatvoucher/releases/tag/v1.0.1
[1.0.0]: https://github.com/Fliega/moodle-enrol_seatvoucher/releases/tag/v1.0.0
