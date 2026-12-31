<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Texts in English.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['acceptinvitation'] = 'Accept and start';
$string['account'] = 'Username or email address';
$string['account_help'] = 'The account of the training manager on this site. The person must already have an account.';
$string['action_archive'] = 'Archive pool';
$string['action_deleteorg'] = 'Delete organisation';
$string['action_deletepool'] = 'Delete pool';
$string['action_release'] = 'Take back seat';
$string['action_removecourse'] = 'Remove course';
$string['action_removemanager'] = 'Remove training manager';
$string['action_revokebatch'] = 'Revoke codes';
$string['action_revokecode'] = 'Revoke code';
$string['action_revokeinvite'] = 'Revoke invitation';
$string['action_unarchive'] = 'Reopen pool';
$string['addcourses'] = 'Add courses';
$string['allbatches'] = 'All batches';
$string['archived'] = 'Archived';
$string['autoclaim'] = 'Seats by email domain';
$string['autoclaim_help'] = 'Learners with an email address of this organisation get a seat when they log in, as long as seats are free. This works only for addresses that the site has verified. A seat that was taken back by hand is not given again by this rule.';
$string['autoclaim_label'] = 'Give a seat at login to learners with an email domain of the organisation';
$string['automatic'] = 'Automatic';
$string['batchname'] = 'Name of the batch';
$string['batchname_help'] = 'For your own overview, for example the date of the order or the department. Learners do not see it.';
$string['beingcreated'] = 'Codes are being created';
$string['beingremoved'] = 'Being removed';
$string['cachedef_attempts'] = 'Failed attempts to redeem a voucher code';
$string['cachedef_domains'] = 'Email domains of client organisations';
$string['cachedef_managers'] = 'Training managers of client organisations';
$string['canissue'] = 'May create codes and invitations';
$string['canrevoke'] = 'May take back seats';
$string['canrevoke_help'] = 'A seat that was taken back can be given to another person. The learner loses access to the courses of the pool.';
$string['claim_intro'] = 'Enter the code you received from your organisation. You are then enrolled in the courses that belong to it.';
$string['claim_privacy'] = 'The training managers of your organisation can see your name, your email address and your progress in these courses.';
$string['claimed'] = 'You have a seat. These are your courses.';
$string['clientportal'] = 'Client portal';
$string['closed_disabled'] = 'No new seats: the enrolment method is switched off on this site.';
$string['closed_ended'] = 'No new seats: the time is over, or the organisation or the pool is closed.';
$string['closed_notyet'] = 'No new seats before {$a}.';
$string['codelength'] = 'Length of the codes';
$string['codelength_desc'] = 'Number of random characters behind the prefix. Eight characters give more than 850 thousand million combinations, and wrong entries are limited. Existing codes stay valid.';
$string['codescreated'] = 'Codes created: {$a}';
$string['codesordered'] = 'The {$a} codes are created in the background. This takes a few minutes.';
$string['column_action'] = 'Movement';
$string['column_actor'] = 'By';
$string['column_balance'] = 'Free seats';
$string['column_claimed'] = 'Seat since';
$string['column_claimurl'] = 'Link';
$string['column_code'] = 'Voucher code';
$string['column_completed'] = 'Completed on';
$string['column_course'] = 'Course';
$string['column_delta'] = 'Change';
$string['column_email'] = 'Email address';
$string['column_expires'] = 'Valid until';
$string['column_lastaccess'] = 'Last access';
$string['column_learner'] = 'Learner';
$string['column_maxuses'] = 'Allowed uses';
$string['column_pool'] = 'Seat pool';
$string['column_source'] = 'Way to the seat';
$string['column_status'] = 'Status';
$string['column_time'] = 'Time';
$string['column_uses'] = 'Uses';
$string['confirm_archive'] = 'Archive the pool "{$a}"? Nobody can take a seat any more, and all its codes and invitations stop working. Learners with a seat keep their access.';
$string['confirm_deleteorg'] = 'Delete the organisation "{$a}" and its training managers? This cannot be undone.';
$string['confirm_deletepool'] = 'Delete the pool "{$a}" with its codes and invitations? This cannot be undone.';
$string['confirm_release'] = 'Take back the seat of these learners: {$a}? They lose access to the courses of the pool. Their work in the courses is handled as in any other unenrolment, so grades come back if they are enrolled again.';
$string['confirm_removecourse'] = 'Remove the course "{$a}" from the pool? Learners who got access to it through this pool are unenrolled from it.';
$string['confirm_removemanager'] = 'Remove {$a} as training manager? The person can no longer open the portal of this organisation. The account stays.';
$string['confirm_revokebatch'] = 'Revoke all unused codes of the batch "{$a}"? Learners who have already redeemed one keep their seat.';
$string['confirm_revokecode'] = 'Revoke the code {$a}? Learners who have already redeemed it keep their seat.';
$string['confirm_revokeinvite'] = 'Revoke the invitation "{$a}"? Learners who have already accepted it keep their seat.';
$string['confirm_unarchive'] = 'Reopen the pool "{$a}"? Codes and invitations that were not revoked work again.';
$string['contractend'] = 'End of contract';
$string['contractend_help'] = 'After this day nobody can take a new seat in the pools of this organisation. Learners with a seat keep their access until the end of the pool.';
$string['contractstart'] = 'Start of contract';
$string['createcodes'] = 'Create codes';
$string['createinvites'] = 'Invite learners';
$string['defaultrole_desc'] = 'Learners get this role in the courses of a pool. You can choose another one when you add courses to a pool.';
$string['deleteduser'] = 'Deleted account';
$string['domains'] = 'Email domains';
$string['domains_help'] = 'One domain per line, for example hospital.example. Write *.hospital.example to include all its subdomains. A domain can belong to one organisation only, and public mail providers are refused.';
$string['domainwarning'] = 'This site does not verify changed email addresses, and people can edit their address themselves. Seats by email domain are therefore only given to accounts whose address is locked. Switch on "Email change confirmation" in the site security settings to use this for everybody.';
$string['done_archive'] = 'The pool is archived.';
$string['done_deleteorg'] = 'The organisation is deleted.';
$string['done_deletepool'] = 'The pool is deleted.';
$string['done_release'] = 'The seats are free again.';
$string['done_removecourse'] = 'The course is being removed from the pool.';
$string['done_removemanager'] = 'The training manager is removed.';
$string['done_revokebatch'] = 'The codes are revoked.';
$string['done_revokecode'] = 'The code is revoked.';
$string['done_revokeinvite'] = 'The invitation is revoked.';
$string['done_unarchive'] = 'The pool is open again.';
$string['downloadcsv'] = 'Download as CSV';
$string['editmanager'] = 'Edit training manager';
$string['editorg'] = 'Edit organisation';
$string['editpool'] = 'Edit pool';
$string['email_invite'] = 'Hello,

{$a->organisation} has reserved a seat for you on {$a->site}. It includes:

{$a->courses}

Open this link to accept it:
{$a->url}

The link is meant for you only and works until {$a->expires}. If you do not have an account yet, you can create one on the way or ask your training manager.

If you did not expect this email, you can ignore it.';
$string['email_invite_subject'] = 'Your training seat from {$a->organisation}';
$string['emails'] = 'Email addresses';
$string['emails_help'] = 'One address per line, or separated by commas. Each person gets a link of their own. Addresses with an open invitation for this pool are skipped.';
$string['error_account'] = 'There is no active account with this username or email address.';
$string['error_accounts'] = 'Several accounts have this email address. Enter the username instead.';
$string['error_addresses'] = 'These are not valid email addresses: {$a}';
$string['error_codesfree'] = 'You can create codes for {$a} more seats. Seats in use and open codes are already counted. Revoke codes that nobody needs.';
$string['error_course'] = 'The course with the number {$a} does not exist, or you cannot enrol people there.';
$string['error_coursetwice'] = 'The course "{$a}" already belongs to this pool.';
$string['error_days'] = 'Enter a number of days from 0 to 3650.';
$string['error_enddate'] = 'The end must be after the start.';
$string['error_group'] = 'This group does not exist in one of the courses, and you cannot create groups there.';
$string['error_invalid'] = 'The entry is not valid: {$a}';
$string['error_invitedaily'] = 'An organisation can send up to {$a} invitations in 24 hours.';
$string['error_invitefree'] = 'You can invite {$a} more people. Seats in use and open invitations are already counted.';
$string['error_lastcourse'] = 'This is the last course of the pool. Only an administrator of all pools can remove it.';
$string['error_noaction'] = 'You cannot do this here.';
$string['error_noissue'] = 'You cannot create codes or invitations for this pool.';
$string['error_orgcode'] = 'Use up to 50 letters, digits and hyphens. The first character must be a letter or a digit.';
$string['error_orgcodetaken'] = 'Another organisation uses this short code.';
$string['error_orghaspools'] = 'This organisation has seat pools. Delete or keep them first.';
$string['error_past'] = 'This date is in the past.';
$string['error_poolused'] = 'This pool has been used and is kept for the records. Archive it instead.';
$string['error_prefix'] = 'Use up to 20 letters, digits and hyphens.';
$string['error_quantity'] = 'Enter a number from 1 to {$a}.';
$string['error_role'] = 'This role cannot be given in a course.';
$string['error_seats'] = 'Enter a number from 1 to {$a}.';
$string['error_seatsused'] = '{$a} seats are in use. The pool cannot be smaller than that.';
$string['error_toomany'] = 'Enter up to {$a} addresses at once.';
$string['error_uses'] = 'Enter a number from 0 to 1000000.';
$string['error_usesclient'] = 'Enter a number from 1 up to the number of free seats.';
$string['event_code_revoked'] = 'Voucher code revoked';
$string['event_codes_created'] = 'Voucher codes created';
$string['event_invitation_created'] = 'Invitation created';
$string['event_manager_added'] = 'Training manager added';
$string['event_manager_removed'] = 'Training manager removed';
$string['event_organisation_created'] = 'Client organisation created';
$string['event_organisation_deleted'] = 'Client organisation deleted';
$string['event_organisation_updated'] = 'Client organisation updated';
$string['event_pool_created'] = 'Seat pool created';
$string['event_pool_deleted'] = 'Seat pool deleted';
$string['event_pool_exhausted'] = 'Seat pool exhausted';
$string['event_pool_updated'] = 'Seat pool updated';
$string['event_seat_claimed'] = 'Seat claimed';
$string['event_seat_reclaimed'] = 'Seat taken back';
$string['expires'] = 'Valid until';
$string['exportlearners'] = 'Download learners';
$string['exportledger'] = 'Download movements';
$string['freeseats'] = 'Free seats';
$string['groupname'] = 'Group in the courses';
$string['groupname_help'] = 'Learners of this pool are added to a group with this name in each of the selected courses. The group is created if it does not exist. Leave it empty if no group is needed.';
$string['hiddencourse'] = 'Hidden course';
$string['invitation'] = 'Invitation';
$string['invitation_intro'] = '{$a} has reserved a seat for you. It includes:';
$string['invitedays'] = 'Days an invitation is valid';
$string['invitedays_desc'] = 'Invitations and their email addresses are deleted 30 days after they end, if nobody accepted them.';
$string['invitedperson'] = 'Invited person';
$string['inviteemailmatch'] = 'Bind invitations to the address';
$string['inviteemailmatch_desc'] = 'An invitation sent by email can only be accepted by the account with the same email address. If this is off, everybody who has the link can use it.';
$string['invitesordered'] = 'Invitations being sent: {$a->new}';
$string['invitesskipped'] = 'Invitations being sent: {$a->new}. Skipped because an invitation is already open or the person has a seat: {$a->skipped}';
$string['invitetype'] = 'Kind of invitation';
$string['invitetype_email'] = 'Personal links by email';
$string['invitetype_link'] = 'Shared link';
$string['ledger_adjusted'] = 'Number of seats changed';
$string['ledger_claimed'] = 'Seat claimed';
$string['ledger_failed'] = 'Seat returned, enrolment failed';
$string['ledger_inactive'] = 'Seat taken back, course never opened';
$string['ledger_opened'] = 'Pool opened';
$string['ledger_revoked'] = 'Seat taken back';
$string['ledger_userdeleted'] = 'Seat returned, account deleted';
$string['linkcreated'] = 'The link is ready. Copy it now.';
$string['linkonce'] = 'For security the link is shown only once. If you lose it, revoke it and create a new one.';
$string['linkuses'] = 'People who can use the link';
$string['managers'] = 'Training managers';
$string['managers_text'] = 'They see the seats and the progress of the learners of this organisation in the client portal. They get no rights in courses or in the administration of the site.';
$string['maxuses'] = 'Uses per code';
$string['maxuses_help'] = 'How many people can redeem the same code. 0 means as many as the pool has free seats.';
$string['maxusesclient'] = 'Uses per code';
$string['maxusesclient_help'] = 'How many people can redeem the same code. Codes and uses together cannot be more than the free seats.';
$string['message_claimed'] = 'You have a seat in "{$a->pool}" from {$a->organisation}. The courses are now in your list of courses.

The training managers of {$a->organisation} can see your name, your email address and your progress in these courses.';
$string['message_claimed_subject'] = 'Your seat in {$a->pool}';
$string['message_exhausted'] = 'All {$a->total} seats of the pool "{$a->pool}" ({$a->organisation}) are in use. Nobody can claim a seat until one is taken back or the pool gets more seats.';
$string['message_exhausted_subject'] = 'No free seats: {$a->pool}';
$string['message_expiring'] = 'The pool "{$a->pool}" ({$a->organisation}) ends on {$a->validuntil}. Learners then lose access to its courses.';
$string['message_expiring_subject'] = 'Seat pool ends soon: {$a->pool}';
$string['message_inactive'] = 'You did not open a course of "{$a->pool}" within {$a->days} days, so your seat went back to {$a->organisation}. If you still need it, ask your training manager.';
$string['message_inactive_subject'] = 'Your seat in {$a->pool} has been returned';
$string['message_released'] = 'Your seat in "{$a->pool}" from {$a->organisation} has been taken back. You no longer have access to its courses through this seat. If this is a mistake, ask your training manager.';
$string['message_released_subject'] = 'Your seat in {$a->pool} has ended';
$string['messageprovider:poolnotice'] = 'Seat pools that are full or end soon';
$string['messageprovider:seatclaimed'] = 'Confirmation of a training seat';
$string['messageprovider:seatreleased'] = 'Training seat taken back';
$string['newmanager'] = 'Add training manager';
$string['neworg'] = 'Add organisation';
$string['newpool'] = 'Add pool';
$string['nocodes'] = 'There are no codes yet.';
$string['nocourses'] = 'This pool has no course yet. Seats can be claimed as soon as it has one.';
$string['noend'] = 'No end';
$string['noinvites'] = 'There are no invitations yet.';
$string['nomatch'] = 'No learner matches your search.';
$string['noorgs'] = 'There are no organisations yet.';
$string['nopools'] = 'There are no seat pools here.';
$string['noseats'] = 'Nobody has a seat yet.';
$string['noselection'] = 'Select at least one learner.';
$string['notes'] = 'Notes';
$string['notes_help'] = 'Only people who manage organisations see this, for example the number of the contract.';
$string['notice_admin'] = 'Need a custom SIS/CRM integration, custom export format, or new feature? Submit a feature request or sponsorship inquiry on our GitHub repository.';
$string['notice_link'] = 'Open the form on GitHub';
$string['notice_portal'] = 'Need automated seat provisioning from Stripe, WooCommerce, Shopify, or corporate PO/invoicing workflows? Submit a custom integration request on GitHub.';
$string['noticedays'] = 'Notice before a pool ends';
$string['noticedays_desc'] = 'Days before the end of a pool on which its managers get a message, separated by commas. Leave it empty for no messages.';
$string['openpool'] = 'Open the pool';
$string['organisation'] = 'Organisation';
$string['organisations'] = 'Client organisations';
$string['orgcode'] = 'Short code';
$string['orgcode_help'] = 'A short unique name such as ACME. It is the suggested beginning of voucher codes.';
$string['orgstatus'] = 'Status';
$string['orgstatus_help'] = 'While an organisation is suspended, nobody can claim its seats and its training managers cannot create codes or invitations. Learners with a seat keep their access.';
$string['plugindisabled'] = 'Voucher and seat enrolment is switched off, so nobody can claim a seat.';
$string['pluginname'] = 'Vouchers and seat licences';
$string['pluginname_desc'] = 'Client organisations buy a number of seats in courses. Learners claim a seat with a voucher code, an invitation or the email domain of their organisation.';
$string['poolcohort'] = 'Cohort';
$string['poolcohort_help'] = 'Learners with a seat in this pool are also added to this cohort, and removed when they lose the seat. Only cohorts of the site without a component are listed.';
$string['poolcourses'] = 'Courses';
$string['poolcourses_help'] = 'One seat gives access to all courses of the pool. Learners who already have a seat are enrolled in new courses shortly afterwards.';
$string['poolname'] = 'Name of the pool';
$string['poolname_help'] = 'Learners and training managers see this name.';
$string['prefix'] = 'Prefix';
$string['prefix_help'] = 'Beginning of each code, for example ACME-2026. The random part follows behind a hyphen.';
$string['privacy:metadata:action'] = 'The kind of movement';
$string['privacy:metadata:actorid'] = 'The person who caused the movement';
$string['privacy:metadata:batches'] = 'Batches of voucher codes with the person who created them.';
$string['privacy:metadata:can_issue_codes'] = 'Whether the training manager may create codes and invitations';
$string['privacy:metadata:can_revoke_seats'] = 'Whether the training manager may take back seats';
$string['privacy:metadata:client'] = 'Training managers of a client organisation see the learners who hold a seat of this organisation, on the site and in a download.';
$string['privacy:metadata:client:email'] = 'The email address of the learner';
$string['privacy:metadata:client:fullname'] = 'The name of the learner';
$string['privacy:metadata:client:progress'] = 'Last access to and completion of the courses of the pool';
$string['privacy:metadata:code'] = 'The voucher code';
$string['privacy:metadata:codeid'] = 'The voucher code that was used';
$string['privacy:metadata:codes'] = 'Voucher codes with the person who created them.';
$string['privacy:metadata:core_group'] = 'Learners can be added to groups in the courses of a pool.';
$string['privacy:metadata:core_message'] = 'Learners and managers get messages about seats and pools.';
$string['privacy:metadata:createdby'] = 'The person who created it';
$string['privacy:metadata:email'] = 'The invited email address';
$string['privacy:metadata:expires_at'] = 'The end of validity';
$string['privacy:metadata:inviteid'] = 'The invitation that was used';
$string['privacy:metadata:invites'] = 'Invitations to seats.';
$string['privacy:metadata:ledger'] = 'All movements of seats of a pool.';
$string['privacy:metadata:managers'] = 'Training managers of client organisations.';
$string['privacy:metadata:name'] = 'The name';
$string['privacy:metadata:orgid'] = 'The client organisation';
$string['privacy:metadata:poolid'] = 'The seat pool';
$string['privacy:metadata:reason'] = 'The reason or the way to the seat';
$string['privacy:metadata:seats'] = 'Who holds or held a seat of a pool.';
$string['privacy:metadata:source'] = 'The way to the seat';
$string['privacy:metadata:status'] = 'Whether the seat is in use';
$string['privacy:metadata:timeclaimed'] = 'The time the seat was claimed';
$string['privacy:metadata:timecreated'] = 'The time of creation';
$string['privacy:metadata:timereleased'] = 'The time the seat was taken back';
$string['privacy:metadata:times_used'] = 'How often it was used';
$string['privacy:metadata:timesent'] = 'The time the email was sent';
$string['privacy:metadata:timestarted'] = 'The time the learner first opened a course';
$string['privacy:metadata:userid'] = 'The person';
$string['privacy:path:batches'] = 'Batches of codes';
$string['privacy:path:invites'] = 'Invitations';
$string['privacy:path:ledger'] = 'Movements';
$string['privacy:path:managers'] = 'Training manager';
$string['privacy:path:seats'] = 'Seats';
$string['quantity'] = 'Number of codes';
$string['reclaim_text'] = 'If no course is opened within {$a} days';
$string['reclaim_title'] = 'Seats are taken back';
$string['reclaimdays'] = 'Take back unused seats after';
$string['reclaimdays_help'] = 'A learner who has not opened any course of the pool within this number of days loses the seat, and another person can use it. 0 switches this off. Whoever has opened a course once keeps the seat.';
$string['redeem'] = 'Redeem';
$string['redeemcode'] = 'Redeem voucher code';
$string['refused_already'] = 'You already have a seat for these courses.';
$string['refused_attempts'] = 'Too many wrong codes. Please try again in 15 minutes.';
$string['refused_busy'] = 'Many people are claiming a seat right now. Please try again in a moment.';
$string['refused_disabled'] = 'Seats cannot be claimed at the moment.';
$string['refused_domaininvalid'] = '"{$a}" is not a valid domain. Enter it like hospital.example.';
$string['refused_domainpublic'] = '"{$a}" is a public mail provider. Everybody could claim a seat with such an address.';
$string['refused_domaintaken'] = '"{$a}" already belongs to another organisation.';
$string['refused_ended'] = 'The time to claim this seat is over. Please ask your training manager.';
$string['refused_expiredcode'] = 'This code is no longer valid. Please ask your training manager for a new one.';
$string['refused_expiredinvite'] = 'This invitation is no longer valid. Please ask your training manager for a new one.';
$string['refused_full'] = 'All seats are in use. Please ask your training manager.';
$string['refused_guest'] = 'Please log in with your own account.';
$string['refused_invalid'] = 'This is not possible.';
$string['refused_invalidcode'] = 'This code is not valid. Please check the characters.';
$string['refused_invalidinvite'] = 'This invitation is not valid. Please check that the link is complete, or ask for a new one.';
$string['refused_nocourses'] = 'There is no course for this seat yet. Please ask your training manager.';
$string['refused_notallowed'] = 'Your account cannot claim a seat for these courses.';
$string['refused_notyet'] = 'Seats can be claimed from {$a}.';
$string['refused_otheraddress'] = 'This invitation was sent to another email address. Log in with the account that has this address, or ask for an invitation to your own.';
$string['refused_usedcode'] = 'This code has already been used.';
$string['refused_usedinvite'] = 'This invitation has already been used.';
$string['releaseselected'] = 'Take back selected seats';
$string['searchlearner'] = 'Search by name or email address';
$string['seatpools'] = 'Seat pools';
$string['seatvoucher:claim'] = 'Claim a seat with a code, an invitation or an email domain';
$string['seatvoucher:clientportal'] = 'Use the client portal as training manager of an organisation';
$string['seatvoucher:config'] = 'Configure voucher and seat enrolment';
$string['seatvoucher:manageorgs'] = 'Manage client organisations and their training managers';
$string['seatvoucher:managepools'] = 'Manage seat pools, codes and invitations';
$string['settings_intro'] = 'Seats are managed on pages of their own. The settings below apply to all pools.';
$string['showarchived'] = 'Show archived pools';
$string['shownotices'] = 'Show notices about further development';
$string['shownotices_desc'] = 'Shows a line below configuration and download pages with a link to the form for feature requests on GitHub. Nothing is sent from this site unless somebody opens the form.';
$string['showopen'] = 'Show open pools';
$string['source_code'] = 'Voucher code';
$string['source_domain'] = 'Email domain';
$string['source_invite'] = 'Invitation';
$string['source_manual'] = 'Web service';
$string['start_text'] = 'An organisation is a client that buys seats, for example a hospital or a company. Create one, give it a pool of seats with courses, and hand out codes or invitations.';
$string['start_title'] = 'Start with a client organisation';
$string['startedseats'] = 'Learners who started';
$string['status_active'] = 'Active';
$string['status_completed'] = 'Completed';
$string['status_expired'] = 'Expired';
$string['status_failed'] = 'Not sent';
$string['status_inprogress'] = 'In progress';
$string['status_notstarted'] = 'Not started';
$string['status_revoked'] = 'Revoked';
$string['status_used'] = 'Used';
$string['status_waiting'] = 'Being sent';
$string['support_docs'] = 'Documentation';
$string['support_feature'] = 'Request a feature';
$string['support_feature_link'] = 'Request a feature on GitHub';
$string['support_feature_text'] = 'The form opens with the versions of this plugin and of Moodle filled in. The list of open requests is also the roadmap.';
$string['support_help'] = 'Get help';
$string['support_help_text'] = 'Read the guide, look through known problems or report a new one.';
$string['support_integration'] = 'Custom integrations';
$string['support_integration_link'] = 'Request an integration on GitHub';
$string['support_integration_text'] = 'Describe the system that should work with your seats, such as a student information system, a CRM, a shop or an invoicing workflow. Paid work can be discussed there too.';
$string['support_issues'] = 'Known problems';
$string['support_privacy'] = 'The links open GitHub in a new tab. They contain the version of the plugin and of Moodle, but no address, name or number of this site. What is written there is public.';
$string['support_sponsor'] = 'Sponsor the development';
$string['support_sponsor_link'] = 'Open the profile on GitHub';
$string['support_sponsor_text'] = 'If the plugin saves your organisation time, you can support its maintenance.';
$string['tab_codes'] = 'Codes';
$string['tab_courses'] = 'Courses';
$string['tab_invites'] = 'Invitations';
$string['tab_ledger'] = 'Movements';
$string['tab_organisations'] = 'Client organisations';
$string['tab_pools'] = 'Seat pools';
$string['tab_seats'] = 'Learners';
$string['tab_support'] = 'Support, Roadmap & Custom Integrations';
$string['task_notice'] = 'Send notices about seat pools that end soon';
$string['task_reclaim'] = 'Take back seats that were never used';
$string['totalseats'] = 'Seats';
$string['usage'] = '{$a->used} of {$a->total} seats in use ({$a->percent}%)';
$string['usedseats'] = 'Seats in use';
$string['validfrom'] = 'Valid from';
$string['validuntil'] = 'Valid until';
$string['validuntil_help'] = 'On this day the access to the courses of the pool ends for its learners. Without a date it does not end.';
