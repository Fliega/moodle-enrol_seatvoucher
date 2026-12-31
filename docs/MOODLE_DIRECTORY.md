# Listing for the Moodle Marketplace

## Name

SeatVoucher: seat licences, vouchers and client portal

## Short summary

Moodle enrolment plugin for training providers: give a client a number of seats, enrol by voucher code, email domain or invitation, and let the client see progress in a portal. Unused seats come back. Moodle 4.5 to 5.3.

## Description

"Dear course team, we would like to book 25 places in your hygiene course for our nurses. I do not have all the names yet. Could you also tell me every month who has started?"

If you get emails like this one, SeatVoucher is for you. It is an enrolment method for Moodle sites that train the staff of other organisations. You give the client a number of seats. Their people enrol themselves, and somebody at the client looks after the rest in a small portal.

**What you do with this email**

Add the hospital as an organisation with the short code MARY. Add a pool of 25 seats and choose the hygiene course, or several courses that belong together. Then create 25 codes and send the hospital the file. A code looks like MARY-7KQ2-XW9P. A nurse types it in, or opens the link beside it, and is enrolled.

After a week, 18 seats are taken. Two of these nurses never open the course. You set 14 days for this, so their seats are taken back in the night and nine are free again. A list called Movements shows who got a seat, who lost it and when.

**And the monthly question?**

You do not have to answer it any more. Make the person who wrote the email a training manager. They find Client portal in the main menu and see their seats, who has started and who has finished, and can download the list. If you allow it, they also create codes, invite colleagues and take back the seat of somebody who has left. They see no other client and nothing of your administration. They need an account on your site for this.

**Without codes**

Everybody with an address such as @hospital.example can get a seat at the next login. Or you send invitations by email, or one link for a whole team.

Be careful with the first way: it is only as safe as the addresses. Keep the email change confirmation of Moodle switched on, or lock the email field. If neither is the case, the plugin gives no seats by address, because anybody could enter one.

**What if two people take the last seat?**

One of them gets it. I let 240 people send 480 requests for 200 seats at the same moment, and exactly 200 were enrolled. This was on one web server; I have not tried it on a site with several. Safari and a real mail provider are not tried either.

**Does it sell the seats?**

No. It counts them and takes no payment. If you have a shop or a CRM, it can create pools and codes through web services, which are off until you enable them.

**Some rules it follows**

A person can hold one seat in each pool. When a seat is taken back, the enrolment ends, and Moodle treats the grades as after any other unenrolment. A pool that has been used can be archived but not deleted. Seats are not part of a course backup, because they belong to the client and not to the course.

**From the ZIP to the first client**

After the installation, enable Vouchers and seat licences under Site administration > Plugins > Enrolments > Manage enrol plugins. Then open Seat pools in the same section. Cron has to run, for invitations, large batches of codes and seats that come back. Nothing else has to be installed.

**Who sees the learners**

The training manager of a client sees the names, email addresses and progress of people with a seat of this client. Learners who use a code or an invitation read this first. The plugin also stores invited addresses and every movement of a seat. Invitations nobody used are deleted 30 days after they end. Export and deletion work through the Privacy API, and no data goes to outside services. The pages show a line with a link to the project on GitHub, which you can switch off in the settings.

## Pictures

The first picture is the header drawing of the README as a still PNG. The others are screenshots of a running Moodle, in this order:

1. SeatVoucher: St. Mary Hospital has 25 seats, 18 are taken. The voucher MARY-7KQ2-XW9P takes one more. A list on the side writes down each seat that is taken or comes back.
2. A pool of 400 seats for an organisation: 300 in use, 100 free, 199 people have started. Below, the learners with status and a link to take a seat back.
3. The voucher codes of the same pool in batches, with number of uses, status, and links to download or revoke them.
4. The client portal: a contact person of the organisation sees the own seat pools, how many seats are used and who has started.
5. The page where a learner redeems a voucher code, with a note about who can see the name and the progress.

## Tags

enrolment, voucher, seats, licence, b2b, corporate training, enrolment key, client portal

## Links

- Source code: https://fliega.github.io/#plugin=moodle-enrol_seatvoucher
- Issues: https://github.com/Fliega/moodle-enrol_seatvoucher/issues
- Documentation: https://github.com/Fliega/moodle-enrol_seatvoucher#readme
