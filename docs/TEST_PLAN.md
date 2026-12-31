# Test plan

How to repeat the tests of SeatVoucher, take over testing, or find the cause of a fault.

| Tester | Date | Plugin version | Moodle, PHP, database | Browser and device | Site |
| --- | --- | --- | --- | --- | --- |
| | | | | | |

Boxes in the repository stay empty. Copy the file and tick your own copy.

- [Setup](#setup)
- [Test data](#test-data)
- [Automatic tests](#automatic-tests)
- [Smoke test](#smoke-test)
- [Cases](#cases)
- [Trial with realistic data](#trial-with-realistic-data)
- [Figures](#figures)
- [Finding the cause of a fault](#finding-the-cause-of-a-fault)

## Setup

- Moodle 4.5 (lowest version) and 5.3 (highest version), PHP 8.3, PostgreSQL 17; unit tests also on MariaDB 11.8 and MySQL 8.4.
- Chrome and Firefox, two windows with different users.
- Cron every minute, developer debugging on, outgoing mail to a mail catcher.
- The enrolment method is enabled. *Email change confirmation* in the site security settings is on.

## Test data

For test sites only. The script needs a site without clients:

```bash
php enrol/seatvoucher/tests/manual/seed.php --password=CHOOSE-ONE
```

| What | Details |
| --- | --- |
| Clients | *St. Mary Hospital* (`MARY`, domain mary.example), *Smith & Sons* (`SMITH`, smith.example), *Klinikum Nord* (`NORD`), *Riverside Care* (`CARE`), *City Taxi* (`TAXI`), *Former client* (`OLD`, contract over) |
| Pools of each client | *Safety basics 2027* with *Infection control*, *Lifting & carrying* and *Fire safety*; *Management* with two courses, one of them with a long German name |
| Training managers | `manager.mary`, `manager.smith`, `manager.nord` and so on, with both rights |
| Learners | `learner1` to `learner300` with a seat in *Safety basics 2027* of the hospital. A third has never opened a course, a third has completed the first one |
| Codes | One code without a limit, used by all learners, and three batches of 40 codes at the hospital, one batch of 5,000 codes at *Smith & Sons* |
| Invitations | 60 addresses at mary.example |

`learner1` has lost the seat again. The scripts are part of the repository, not of the ZIP file.

## Automatic tests

From the root of Moodle, with [PHPUnit](https://moodledev.io/general/development/tools/phpunit) and
[Behat](https://moodledev.io/general/development/tools/behat) set up:

```bash
vendor/bin/phpunit --testsuite enrol_seatvoucher_testsuite
vendor/bin/phpunit --filter test_open enrol/seatvoucher/tests/local/codes_test.php
php admin/tool/behat/cli/run.php --tags=@enrol_seatvoucher
```

A pass ends with `OK (... tests, ... assertions)` and with all scenarios passed; a run with skipped tests is not a pass. Static
checks run with [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/), see `.github/workflows/ci.yml`.

Cases marked **(auto)** have an automatic test for the main path. Try them by hand too before a release.

## Smoke test

About 15 minutes, on a site with the test data.

- [ ] TP-01 As administrator, open *Seat pools*. All pools are listed with seats in use.
- [ ] TP-02 Add the organisation *Lakeside Clinic* with the code `LAKE`.
- [ ] TP-03 Add a pool with 3 seats and the course *First aid*.
- [ ] TP-04 Create 2 codes. They begin with `LAKE-` and appear in the list.
- [ ] TP-05 Download the CSV file and open it in a spreadsheet.
- [ ] TP-06 As a learner without a seat, redeem the first code. *My courses* shows *First aid*.
- [ ] TP-07 Redeem the same code with another account. It is refused as used.
- [ ] TP-08 As administrator, take the seat back. The course is gone for the learner, and three seats are free.
- [ ] TP-09 As `manager.mary`, open *Client portal* from the main menu. Only the hospital is there.
- [ ] TP-10 As `manager.mary`, invite an address of your own. The email arrives after cron has run.
- [ ] TP-11 Accept the invitation with the account of that address.
- [ ] TP-12 As `manager.mary`, open the address of a pool of *Smith & Sons*. Access is refused.

## Cases

### Learners

- [ ] **TP-20 Code on the enrolment page (auto).** Open *Fire safety* without a seat. Enter a code of the pool in small letters and
  with spaces around it. You are enrolled in all three courses of the pool.
- [ ] **TP-21 Link with a code (auto).** Open the link from the CSV file while logged out. After the login the code is filled in.
- [ ] **TP-22 Second seat (auto).** Redeem another code of the same pool. The answer is that you already have a seat, and the code
  stays unused.
- [ ] **TP-23 Wrong codes (auto).** Enter ten wrong codes. The next try is refused for 15 minutes, also with a right one.
- [ ] **TP-24 Full pool (auto).** In a pool of one seat, redeem two codes with two accounts. The second is told that all seats are
  in use, and the training managers get a message.
- [ ] **TP-25 Invitation for somebody else (auto).** Open the link of an invitation with an account that has another address. It is
  refused, and the invited address is not shown.
- [ ] **TP-26 Invitation as guest (auto).** Open an invitation while logged in as guest. The login page appears, and the
  invitation after the login.
- [ ] **TP-27 Email domain (auto).** Switch on *Seats by email domain* in a pool of *Smith & Sons*. Create an account with an
  address at smith.example and log in. The courses are there.
- [ ] **TP-28 Domain with unsafe addresses (auto).** Switch off *Email change confirmation*. The same steps give no seat, and the
  page of the organisation shows a warning.
- [ ] **TP-29 After the seat was taken back (auto).** Take back the seat of TP-27 by hand. The next login does not give it again.

- [ ] **TP-30 Link opened again (auto).** Accept an invitation, then open the link of the email again. You read that you already
  have a seat. With another account the link is refused as used.
- [ ] **TP-31 Login ends (auto).** Type a code, log out in a second tab and press *Redeem*. After the login the code is still in the
  field.
- [ ] **TP-32 Double click (auto).** Double-click *Redeem* with a code of 2 uses. One seat and one use are gone.
- [ ] **TP-33 Suspended account (auto).** Suspend a learner with a seat. The seat stays in use until somebody takes it back, and the
  learner gets no message.

### Training managers

- [ ] **TP-40 Own organisation only (auto).** Log in as `manager.smith` and open `portal.php?pool=1`, `export.php` and `action.php`
  with ids of the hospital. Everything is refused.
- [ ] **TP-41 No administration.** Open `index.php`, `orgs.php`, `pool.php?id=3` as `manager.smith`. Everything is refused.
- [ ] **TP-42 Codes up to the free seats (auto).** With 4 free seats, create 2 codes, then 3. The second order is refused because 2
  seats are already promised.
- [ ] **TP-43 Without the rights (auto).** Remove both rights of the manager. The buttons for codes, invitations and seats are gone,
  and the addresses of these pages are refused.
- [ ] **TP-44 Many addresses.** Paste 201 addresses, then 5 addresses with one mistyped. Both are refused with a clear message.
- [ ] **TP-45 Download.** The CSV file has one line for each learner and course, letters such as "ü" are right, and a name that
  begins with "=" is not calculated.
- [ ] **TP-46 On a phone.** At 390 pixels, learners appear as cards. Search for *Müller* and take back a seat.

- [ ] **TP-47 List with one more name (auto).** With 4 seats, invite 4 people. Paste the same list with a fifth name: it is refused.
  Raise the pool to 5 seats and send it again. One email leaves, the other 4 are named as skipped.
- [ ] **TP-48 Manager of two clients (auto).** Give one account the right for codes at the hospital and the right for seats at
  *Smith & Sons*. In each pool only the buttons of that right appear.
- [ ] **TP-49 Unknown pool (auto).** As `manager.smith`, open `portal.php?pool=1` and `portal.php?pool=99999`, and `codes.php` and
  `invite.php` with `&portal=1` in the same way. The answers do not differ.
- [ ] **TP-50 Code without a limit (auto).** In a pool of 10 seats, 3 people redeem a code without a limit that staff have made. The
  manager can create 7 codes, not 8.
- [ ] **TP-51 Link for many (auto).** In a pool of 3,000 seats, make a shared link for 1,500 people.

### Administrators

- [ ] **TP-60 Large batch.** Create 5,000 codes. The page says that they are being created; after cron all are there. Revoke the
  batch: no code works any more.
- [ ] **TP-61 Fewer seats than in use (auto).** Set the hospital to 100 seats. It is refused.
- [ ] **TP-62 Add a course (auto).** Add *First aid* to a pool in use. After cron, all learners of the pool are enrolled, in the
  group you entered.
- [ ] **TP-63 Remove a course (auto).** The enrolments of this pool end. Learners who are enrolled there by another method stay.
- [ ] **TP-64 New end date (auto).** Move *Valid until*. After cron the end of all enrolments has moved.
- [ ] **TP-65 Unused seats (auto).** Run `reclaim_inactive_seats_task`. Only learners who never opened a course lose the seat, and
  the ledger names the reason.
- [ ] **TP-66 Course that has not started (auto).** The same task releases nobody while the only course starts next week.
- [ ] **TP-67 Notice before the end (auto).** A pool ends in 20 days. `pool_expiration_notice_task` sends one message, and none when
  it runs again.
- [ ] **TP-68 Contract over (auto).** Codes of *Former client* are refused. Staff see why, in words that are meant for them.
- [ ] **TP-69 Rights in a category (auto).** Somebody with `managepools` in one category sees only pools whose courses all lie
  there.
- [ ] **TP-70 Seat of another pool.** Open `action.php?action=release&pool=2&id=...` with a seat of pool 1. You are asked to select a
  learner, and nothing changes.
- [ ] **TP-71 Names with special characters.** Call an organisation `A & B`, a course `Lifting & <i>carrying</i>` and a person
  `<b>Ann</b>`. Names appear as text, no `&amp;` is visible.
- [ ] **TP-72 Deleted account (auto).** Delete a learner with a seat. The seat is free, and the ledger has no name.
- [ ] **TP-73 Privacy (auto).** Export and delete the data of a learner with *Data privacy*.
- [ ] **TP-74 Web services (auto).** Create a token and call `enrol_seatvoucher_get_pools` and `update_pool_seats`.
- [ ] **TP-75 Mail does not work.** Stop the mail server and invite somebody. The invitation shows *Not sent*, and cron goes on.
- [ ] **TP-76 Support tab (auto).** The links open the forms on GitHub with the versions filled in. They contain nothing about the
  site.
- [ ] **TP-77 Dark mode.** On Moodle 5.3, switch to dark mode and look at a pool, the portal and the page for codes.
- [ ] **TP-78 Deleted cohort (auto).** Give a pool a cohort and two learners, then delete the cohort. Take back one seat by hand and
  let `reclaim_inactive_seats_task` release the other. Both work without an error.
- [ ] **TP-79 Course removed by mistake (auto).** Remove a course from a pool in use and add it again before cron runs. After cron
  all learners are still enrolled.
- [ ] **TP-80 Signs in names (auto).** Call an organisation `Bio<Med AG & Sons`, a pool `Under <30 & over 60` and a batch
  `Order <17>`, and write `Discount <10 %` into the notes. The names are complete in headings, lists, the choice of the
  organisation, the CSV files, messages and emails.
- [ ] **TP-81 Pool opened again (auto).** Invite somebody, archive the pool before cron runs, let cron run, reopen the pool. The
  email leaves with the next cron.
- [ ] **TP-82 Address of a deleted account (auto).** Delete a learner who came by an email invitation. The address is gone from the
  tab *Invitations*.
- [ ] **TP-83 Copy of a course (auto).** Back up a course of a pool and restore it as a new course. The copy has no enrolments of the
  pool, and the pool has no new course.
- [ ] **TP-84 Login ended in a form (auto).** Open *Create codes*, *Invite learners* and *Edit pool*, each in turn. End the session
  (log out in a second tab), send the form and log in. The same form for the same pool is open again, and nothing was saved.

## Trial with realistic data

On a site with the test data:

1. Work through the smoke test.
2. Let many people claim at the same moment. The script creates a pool of its own and compares seats, enrolments, uses of the code
   and ledger:

   ```bash
   php enrol/seatvoucher/tests/manual/race.php
   php enrol/seatvoucher/tests/manual/race.php --people=120 --uses=50
   ```

   A pass has five lines with `ok`. One seat too many or too few is a failure.
3. Run both scheduled tasks with `admin/cli/scheduled_task.php --execute`, then cron. 100 of the 299 seats of the hospital are
   released.
4. Open all pages at 390, 768, 1366 and 1920 pixels. Nothing is cut off, and the page does not scroll sideways.
5. Download the learners of the hospital and the 5,000 codes. Both take less than two seconds.

## Figures

Version 1.0.0, December 2026, on a laptop with Moodle 4.5 and 5.3, PHP 8.3 and PostgreSQL 17.

| What | Moodle 4.5 | Moodle 5.3 |
| --- | --- | --- |
| 24 processes, 240 people, 200 seats | 200 seats, no fault | 200 seats, no fault |
| Time for a claim (median / 95 percent / longest) | 21 / 469 / 1060 ms | 23 / 525 / 1151 ms |
| 24 processes, 120 people, code with 50 uses | 50 seats, no fault | 50 seats, no fault |
| Download of 897 learner rows | not measured | 0.1 s |
| Download of 5,000 codes | not measured | 0.1 s |

## Finding the cause of a fault

| What you see | Where to look |
| --- | --- |
| Invitation or large batch does not move on | *Site administration > Server > Tasks > Ad hoc tasks* and the log of cron |
| Learner has a seat, but no course | *Movements* of the pool, then table `enrol_seatvoucher_pool_courses` (`status`) and the enrolments of the course |
| Number of seats looks wrong | Compare `used_seats` in `enrol_seatvoucher_pools` with the rows in `enrol_seatvoucher_seats` with status 1 |
| No seat by email domain | *Email change confirmation*, locked email field, status and free seats of the pool, earlier seat with the reason `revoked` |
| Who did it | *Movements*, and the site log with the component *Vouchers and seat licences* |

A bug report needs the versions of the plugin, Moodle, PHP and the database, the steps, and the message with developer debugging. Leave
out codes, links of invitations and names.
