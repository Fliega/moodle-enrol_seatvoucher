# Guide

- [First client in ten minutes](#first-client-in-ten-minutes)
- [Three ways to a seat](#three-ways-to-a-seat)
- [Client portal](#client-portal)
- [Taking seats back](#taking-seats-back)
- [Changing a pool that is in use](#changing-a-pool-that-is-in-use)
- [Rights for a category](#rights-for-a-category)
- [Web services](#web-services)
- [Questions and problems](#questions-and-problems)

## First client in ten minutes

1. Enable the enrolment method, then open *Site administration > Plugins > Enrolments > Seat pools*.
2. On the tab *Client organisations*, choose *Add organisation*. The short code, for example `MARY`, becomes the prefix of new
   voucher codes. When the contract has ended or the organisation is suspended, nobody can claim a new seat. Learners who hold a
   seat keep it until their pool ends.
3. Choose *Add training manager* and enter the username or email address of an existing account. Decide whether this person may
   create codes and invitations, and whether they may take back seats.
4. Choose *Add pool*. Enter the number of seats, choose the courses, and optionally:
   - *Valid until*: the enrolments end on this day.
   - *Take back unused seats after*: days without opening a course. 0 switches it off.
   - *Cohort*: learners join it with the seat and leave it when the seat is taken back.
   - *Group in the courses*: the group is created in each course if it does not exist.
5. Choose *Create codes* and download the CSV file for the client.

A course can be part of many pools. Each pool has its own enrolment instance in the course. It is managed from the pool only.

## Three ways to a seat

### Voucher codes

Codes look like `MARY-7KQ2-XW9P`. They leave out characters that are easily confused, such as 0 and O. Learners type them in under
*Redeem voucher code*, on the enrolment page of a course, or open the link from the CSV file. Small letters
and spaces do not matter.

A code can be used once, several times, or without a limit. Codes without a limit can only be made by staff and are limited by the
seats of the pool alone. Batches with more than 500 codes are created by cron.

### Email domain

Enter the domains of the organisation, for example `hospital.example`, and switch on *Seats by email domain* in the pool. Everybody
with such an address gets a seat at the next login. `*.hospital.example` covers all subdomains, but not `hospital.example` itself.

Public mail providers are refused. A domain can belong to one organisation only. If a seat was taken back by a person, the domain
does not give it again.

### Invitations

*Personal links by email* go to up to 200 addresses at once. The person does not need an account yet: the link survives the login
and the creation of an account. Only an account with the invited address can accept, unless the setting *Bind invitations to the
address* is off.

A *Shared link* can be used by several people. It is shown once. Copy it before you leave the page.

Addresses with an open invitation or a seat in the pool are left out, so you can paste a longer list again.

An organisation can send 1,000 invitations within 24 hours. A shared link counts as one.

## Client portal

Training managers find *Client portal* in the main menu. They see the pools of their organisation with seats and learners. With the
rights you gave them, they can create and revoke codes, invite people and take back seats. Codes and invitations of a client are
limited to the free seats, and open codes count as promised.

They see no other organisation, no other learner and no page of the administration. They cannot enter a course unless they are
enrolled there.

*Download learners* gives a CSV file with one line for each learner and course: date of the seat, status, last access and
completion. The status *Completed* needs completion tracking in the course.

## Taking seats back

- **By hand:** *Take back seat* next to a learner, or several at once with the boxes in the list.
- **By itself:** every night, seats are released if their learner has not opened any course of the pool within the days you set. The
  days count from the claim, but not before the first course of the pool has started and is visible. Whoever has opened a course
  once keeps the seat.
- **With the account:** when an account is deleted, its seats are free again.

The enrolment ends together with the seat. The tab *Movements* shows who did what and when.

## Changing a pool that is in use

- **More or fewer seats:** the number cannot be lower than the seats in use.
- **Another course:** learners who hold a seat are enrolled by cron within a few minutes.
- **Removing a course:** the enrolments of this pool in the course end.
- **New end date:** all enrolments follow.
- **Archiving:** nobody can claim a seat any more, and the pool disappears from the portal.

## Rights for a category

Give somebody `enrol/seatvoucher:managepools` in a course category to let them manage pools there. They see pools whose courses all
lie in that category. Organisations and training managers need `enrol/seatvoucher:manageorgs` on the site level.

## Web services

1. Enable web services and the REST protocol, then enable the service *SeatVoucher* under *Site administration > Server > Web
   services > External services*.
2. Create an account for the other system with `enrol/seatvoucher:managepools` (and `manageorgs` if it creates organisations), add
   it to the authorised users, and create a token.

After an order in a shop, a pool of 100 seats gets 20 more. The function takes the new total:

```bash
curl https://moodle.example/webservice/rest/server.php \
  -d wstoken=TOKEN -d moodlewsrestformat=json \
  -d wsfunction=enrol_seatvoucher_update_pool_seats \
  -d poolid=12 -d totalseats=120
```

## Questions and problems

**A learner gets no seat by email domain.** Check that the pool has *Seats by email domain* switched on, that there are free seats,
and that *Email change confirmation* is on or the email field is locked. The page of the organisation shows a warning if
addresses are not trustworthy.

**Invitations stay on "Being sent".** Cron does not run. If they show *Not sent*, check the outgoing mail of the site.

**A learner has a seat but does not see the course.** The course is hidden or has not started, or the pool has ended.

**A seat was not taken back.** The learner has opened a course since the claim, no course of the pool is visible, or the first course
started less than the set number of days ago.

**The line about custom integrations should not be visible.** Switch off *Show notices about further development* in the settings.
