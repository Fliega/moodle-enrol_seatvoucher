<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/hero-dark.svg"><img src="docs/images/hero-light.svg" width="100%" alt="SeatVoucher: St. Mary Hospital has 25 seats, 18 are taken. The voucher MARY-7KQ2-XW9P takes one more. A list on the side writes down each seat that is taken or comes back."></picture>

<p align="center">
<a href="https://github.com/Fliega/moodle-enrol_seatvoucher/releases"><img src="docs/images/button-download.svg" width="124" alt="Download"></a>
<a href="docs/GUIDE.md#first-client-in-ten-minutes"><img src="docs/images/button-guide.svg" width="232" alt="First client in ten minutes"></a>
</p>

A hospital books 25 seats in your Moodle course. You do not want to enrol 25 people by hand, and the hospital wants to know who has
started. SeatVoucher is an enrolment method for that. It counts the seats; it does not sell them and takes no payment.

| A seat | How it is taken |
|---|---|
| with a code | You create a batch and send the file. Learners type the code or open its link. |
| by address | Everybody with `@hospital.example` gets a seat at the next login. |
| by invitation | A personal link by email, or one link for a whole team. |

### What the hospital does without you

A training manager of the client has a portal of their own, without access to your administration. They see seats and progress,
create codes, invite people, take a seat back when somebody leaves, and download the list.

<img src="docs/screenshots/portal.png" alt="The portal of St. Mary Hospital: two pools with 0 of 25 and 300 of 400 seats in use, and how many learners have started">

### Two people, one seat

Seats are counted under a lock. In a trial, 240 people sent 480 requests for 200 seats at the same moment: exactly 200 got one.
If nobody opens a course within the days you set, the seat is free again. Each movement is in a ledger that you can download.

> [!IMPORTANT]
> Seats by address need an address you can trust. Keep *Email change confirmation* switched on in Moodle, or lock the email field.
> Otherwise the plugin gives no seats this way.

**Install:** Moodle 4.5 to 5.3 with cron. Upload the [ZIP](https://github.com/Fliega/moodle-enrol_seatvoucher/releases), then enable
*Vouchers and seat licences* under *Site administration > Plugins > Enrolments > Manage enrol plugins*.

<details>
<summary><b>Connect it to a shop, a CRM or a student system</b>: twelve web services and events</summary>

<br>

The service is disabled after the installation. The [reference](docs/reference.md#web-services) names the functions, the
[guide](docs/GUIDE.md#web-services) has an example. If something is missing, use the
[integration form](https://github.com/Fliega/moodle-enrol_seatvoucher/issues/new?template=custom_integration.yml).

</details>

<details>
<summary><b>Limits</b>: one seat per person in a pool, and seats are not in course backups</summary>

<br>

When a seat is taken back, the enrolment ends, and Moodle keeps the grades as after any other unenrolment. Pools that were used can
be archived but not deleted, so that the ledger stays complete.

</details>

## Quality

<details>
<summary>110 unit tests on two databases, and a rush on the last seats. Not tried on Safari, with a real mail provider or on several web servers.</summary>

<br>

| What | How much (version 1.0.1; the rows marked * were measured with 1.0.0) |
|---|---|
| Unit tests | 110 tests with 811 checks, on Moodle 4.5 and 5.3, each on PostgreSQL 17 and MariaDB 11.4 |
| Browser tests | 20 scenarios with 358 steps in Chrome on Moodle 4.5 and 5.3, with accessibility checks (axe) |
| Seats at the same moment * | 480 requests of 240 people from 24 processes for 200 seats: exactly 200 seats, enrolments and ledger entries |
| Limited code at the same moment * | 240 requests of 120 people for a code with 50 uses: exactly 50 seats |
| Realistic data * | 6 clients, 12 pools, 300 learners in one pool, a batch of 5,000 codes, 60 invitations; an invitation accepted from its email, caught by a test mail server |
| Access * | 27 addresses opened as visitor, guest, learner, two training managers and administrator |
| Appearance * | Pages looked at from 390 to 1920 pixels wide, contrast measured in dark mode |

Version 1.0.0 was also tried in Firefox and on MySQL 8.4; the booking of seats is the same since then. Not tested: Safari, screen readers with real users, sending through a real mail provider, and sites with several web servers. The
[test plan](docs/TEST_PLAN.md) shows how to repeat the tests on your own site.

</details>

---

<p align="center"><a href="docs/GUIDE.md">Guide</a> | <a href="docs/reference.md">Reference</a> | <a href="CHANGELOG.md">Changes</a> | <a href="UPGRADING.md">Upgrading</a> | <a href="SUPPORT.md">Help</a> | <a href="SECURITY.md">Security</a> | <a href="LICENSE">GPL v3 or later</a>, by <a href="http://fliega.com">Fliega</a>, no warranty</p>
