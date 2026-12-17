<?php

declare(strict_types=1);

// "Account & settings" — what a staff member's own settings screen says (frontend.md §3.2, B1-B4).
// The refusals are not here: those are access::errors, and the screen never writes its own wording
// for one.
return [
    'title' => 'Account & Settings',
    'subtitle' => 'Your own details, how you sign in, and what we tell you about.',

    'tab' => [
        'account' => 'Account',
        'security' => 'Security',
        'sessions' => 'Sessions',
        'notifications' => 'Notifications',
    ],

    'save' => 'Save Changes',
    'saved' => 'Changes saved',
    'cancel' => 'Cancel',

    // B1 — the picture and the profile.
    'picture' => 'Picture',
    'picture_hint' => 'So the people you work with recognise you in a list.',
    'choose_picture' => 'Choose Picture',
    'replace_picture' => 'Replace Picture',
    'remove_picture' => 'Remove Picture',
    'picture_removed' => 'It will be removed when you save.',
    'picture_chosen' => 'Chosen: :name, shown once you save.',
    'no_picture' => 'No picture yet.',

    'first_name' => 'First Name',
    'last_name' => 'Last Name',
    'job_title' => 'Job Title',
    'date_of_birth' => 'Date of Birth',
    'country' => 'Country',
    // The country picker's search (Geist's Combobox, past two hundred countries).
    'country_search' => 'Search countries',
    'country_none' => 'No countries match “:query”.',
    'address' => 'Address',
    'address_hint' => 'Optional.',

    'communication_language' => 'Language for Emails and Messages',
    'communication_language_hint' => 'Emails and sign-in codes we send you come in this language, whatever language the panel is shown in.',
    'language' => [
        'ar' => 'Arabic',
        'en' => 'English',
    ],

    // B1 — the email, which is read only for everybody but a Super Admin.
    'email' => 'Work Email',
    'email_locked' => 'Ask an admin to change it.',
    'change_email' => 'Change Work Email…',
    // Geist's Note: a one- or two-word label, then one sentence (the batch B audit).
    'email_pending_label' => 'Pending Change',
    'email_pending' => 'Your address becomes :email once the link sent there is used.',
    'email_dialog_title' => 'Change Work Email',
    'email_dialog_body' => 'A link goes to the new address. Your email changes when somebody opens that link, so a mistyped address changes nothing.',
    'new_email' => 'New Email',
    'email_change_sent' => 'Link sent to the new address',
    'email_change_not_sent' => 'The change is saved, but the link couldn\'t be sent to the new address. Enter the address again to send a new link',

    // B2 — the phone, behind the current password.
    'phone' => 'Phone',
    'phone_hint' => 'Where your sign-in codes are sent.',
    'no_phone' => 'No number on file.',
    'change_phone' => 'Change Phone Number…',
    'phone_dialog_title' => 'Change Phone Number',
    'phone_dialog_body' => 'Your sign-in codes go to this number, so we ask for your password first. The number you have now keeps working until you enter the code we send to the new one.',
    'new_phone' => 'New Number',
    'new_phone_hint' => 'With its country code, such as +966551112233.',
    'current_password' => 'Current Password',
    'send_code' => 'Send Code',
    'phone_code_sent' => 'Code sent to the new number',
    'phone_code' => 'Verification Code',
    'code_incomplete' => 'Enter all :count digits of the code.',
    'confirm_phone' => 'Confirm Phone Number',
    'phone_changed' => 'Phone number changed, and trusted browsers will ask for a code again',

    // B3 — the password. There is no two-factor switch, and §2.7 says why.
    'change_password' => 'Change Password',
    'password_rule' => 'At least :count characters.',
    'new_password' => 'New Password',
    'confirm_password' => 'Repeat New Password',
    'passwords_differ' => 'The two passwords don\'t match.',
    'password_note' => 'Changing it signs out every other session, and every browser you trusted asks for a code again.',

    // B4 — the notification switches, each saved as it is flipped.
    'notifications_hint' => 'Each switch saves the moment you flip it.',
    'by_email' => 'Email',
    'in_panel' => 'In the Panel',
    'topic' => [
        'NEW_ORDERS' => 'New Orders',
        'COMPANY_APPLICATIONS' => 'Company Applications',
        'LOW_STOCK' => 'Low Stock',
        'CAMPAIGN_EXPIRY' => 'Campaigns About to End',
        'SYNC_PROBLEMS' => 'Sync Problems',
        'PAYMENT_PROBLEMS' => 'Payment Problems',
        'RETURNS' => 'Returns',
        'PAYMENTS_TO_CHECK' => 'Payments to Check',
        'DEALERSHIP_EMAILS' => 'Dealership Emails',
    ],

    /*
    | The customer's own account in the shop (F7-F10). Its own keys, because the words differ: a
    | shopper has an email rather than a work email, their number is for a delivery rather than for
    | a sign-in code, and there is no panel and no trusted browser to speak of.
    */
    'shop_title' => 'My Account',
    'shop_subtitle' => 'Your details, how you sign in, and where we reach you.',
    'shop_tab' => [
        'profile' => 'Details',
        'security' => 'Password',
        'phone' => 'Phone',
        'addresses' => 'Addresses',
        'close' => 'Account Closure',
    ],

    'shop_email' => 'Email',
    'shop_email_locked' => 'Your email address cannot be changed.',
    'shop_communication_language_hint' => 'Emails and messages we send you come in this language, whatever language the shop is shown in.',

    'account_kind' => 'Kind of Account',
    'account_kind_locked' => 'Chosen when you registered, and it cannot be changed.',
    'home_store' => 'Your Store',
    'home_store_hint' => 'You can shop in any of our countries, whichever one you registered in.',

    'shop_phone_hint' => 'We\'ll use it to reach you about your orders and deliveries.',
    'shop_no_phone' => 'No number yet.',
    'shop_add_phone' => 'Add Phone Number',
    'shop_change_phone' => 'Change Phone Number',
    'shop_phone_dialog_body' => 'We send a code to the new number, and the one you have keeps working until it is entered.',
    'shop_phone_changed' => 'Phone number confirmed',
    // The owner's temporary switch while codes cannot be sent (access.md amendment 103).
    'save_phone' => 'Save Number',
    'shop_phone_without_code_body' => 'Codes can\'t be sent right now, so we save your number without one. You can order straight away.',
    'shop_phone_saved_not_confirmed' => 'Number saved. You can order now.',
    'shop_phone_not_confirmed' => 'Not confirmed yet',
    'shop_password_note' => 'Changing it signs out every other browser you are signed in on.',

    'before_ordering' => 'Ordering',
    'missing_email' => 'One quick step: confirm your email address to start ordering.',
    'missing_phone' => 'Add your phone number and confirm it, and you can start ordering.',
    'missing_both' => 'Two quick steps: confirm your email address and phone number to start ordering.',

    // F9 - the address book, and F10 - closing the account.
    'addresses' => 'Addresses',
    'addresses_hint' => 'We deliver to the Usual Address in each store unless you pick another.',
    'no_addresses' => 'Add one to have orders delivered in this country.',
    'no_format' => 'We are not delivering to this country yet.',
    'address_full' => 'You have as many addresses as this country allows (:count); delete one to add another.',
    'add_address' => 'Add Address',
    'edit_address' => 'Edit Address',
    'delete_address' => 'Delete Address',
    'address_label' => 'Address Name',
    'address_label_hint' => 'For you alone, such as Home or Work.',
    'recipient_name' => 'Recipient Name',
    'default_address' => 'Deliver Here by Default',
    'is_default' => 'Usual Address',
    'make_default' => 'Set as Usual Address',
    'address_incomplete' => 'This address needs some details this country now asks for. Please edit it before you order.',
    'address_saved' => 'Address saved',
    'address_default_set' => 'Usual address set',
    'address_deleted' => 'Address deleted',

    // F9 on Platform's places (frontend.md §3.6, §8.4; amendment 76).
    'places' => [
        'country' => 'Country',
        'search_country' => 'Search countries',
        'no_country' => 'No countries match “:query”',
        'served_by' => 'Served by our :store store',
        'served_note' => 'Addresses in :country are served by our :store store.',
        'served_link' => 'Add it under :store',
        'served_by_closed' => 'Served by our :store store, closed for now',
        'served_note_closed' => 'Addresses in :country are served by our :store store, which is closed for now.',
        'search' => 'Search',
        'no_match' => 'Nothing matches “:query”',
        'other' => 'Other',
        'other_hint' => 'Not in the list? Type it here.',
        'pick' => 'Choose',
        'region_first' => 'Pick the region first',
        'city_first' => 'Pick the city first',
        'no_longer_listed' => 'No longer listed',
        'you_wrote' => 'You wrote: :text',
        'loading' => 'Loading the list',
        'loading_form' => 'Loading the form',
        'form_failed' => 'We couldn\'t load the form.',
        'load_failed' => 'We couldn\'t load the list.',
        'try_again' => 'Try Again',
        'needs_places' => 'Pick this address’s region and city from the list before you order.',
    ],
    'confirm_delete_address' => 'Delete Address “:label”',
    'confirm_delete_address_body' => 'Orders already placed keep the address they were sent to. This cannot be undone.',

    'close_account' => 'Close Account',
    'close_account_body' => 'Your account is locked when you confirm and anonymized :count days later, unless you sign in before then.',
    'close_account_signs_out' => 'Confirming signs you out everywhere at once, so this is the last page you will see while signed in.',
    'close_account_confirm' => 'Close Account',
    'closed' => 'Account closed, and deleted on :date unless you sign in before then',

    // B5 — where I am signed in, and which browsers skip my code (owner, 2026-09-26).
    'sessions' => 'Where You Are Signed In',
    'sessions_hint' => 'Every browser signed in to your account now; end any you do not recognise.',
    'this_browser' => 'This Browser',
    'session_ip' => 'Address',
    'session_seen' => 'Last Used',
    'unknown_device' => 'Unknown Browser',
    'end_session' => 'Sign Out Browser',
    'end_this_session' => 'Sign Out This Browser',
    'end_this_session_warning' => 'This is the browser you are using. Ending it signs you out now.',

    'sign_out_everywhere' => 'Sign Out Everywhere',
    'sign_out_everywhere_body' => 'Ends every session, this one included, and makes every trusted browser ask for a code again.',
    'sign_out_everywhere_hint' => 'Use it if you think someone else has used your account.',

    'trusted_browsers' => 'Browsers That Skip Your Code',
    'trusted_browsers_hint' => 'These sign in with your password alone, without a WhatsApp code, until they expire.',
    'no_trusted_browsers' => 'Every browser asks for a code.',
    'trusted_until' => 'Until :date',
    'forget_browser' => 'Forget Browser',
    'forget_all_browsers' => 'Forget All Browsers',
    // What each confirmation says, the consequence first (frontend.md §1.11: a confirm dialog before
    // ending another browser's session, Forget Browser and Forget All Browsers).
    'end_session_body' => 'That browser is signed out at once.',
    'forget_browser_body' => 'It stays signed in if it is now, and asks for a code at its next sign-in.',
    'forget_all_browsers_body' => 'Each one stays signed in if it is now, and asks for a code at its next sign-in.',

    'session_ended' => 'Browser signed out',
    'signed_out_everywhere' => 'Signed out everywhere',
    'trusted_browser_forgotten' => 'Browser forgotten',
    'trusted_browsers_forgotten' => 'All browsers forgotten',

    // Asked for by the Geist screens (frontend.md 1.10): empty states' titles, disabled
    // buttons' reasons and dialogs' own words.
    'profile_title' => 'Profile',
    'saving_reason' => 'Saving your last change.',
    'no_trusted_browsers_title' => 'No Trusted Browsers',
    'no_addresses_title' => 'No Addresses Yet',
    'delete_address_open' => 'Delete Address…',
    'close_account_open' => 'Close Account…',
    'close_account_password_first' => 'Enter your password first.',

    // The authenticator app: the Security tab, its setup and the recovery codes (amendment 91).
    'authenticator_title' => 'Authenticator App',
    'authenticator_on' => 'Set up',
    'authenticator_off' => 'Not set up.',
    'authenticator_uses_app' => 'You sign in with a code from your authenticator app.',
    'authenticator_uses_sms' => 'You sign in with a code sent to your phone on WhatsApp.',
    'sign_in_method' => 'Sign-In Method',
    'sign_in_method_hint' => 'Both methods are on, so you choose yours.',
    'method_sms' => 'WhatsApp Code',
    'method_authenticator' => 'Authenticator App',
    'method_unchanged_reason' => 'Choose the other method to save it.',
    'save_method' => 'Save Method',
    'set_up_app' => 'Set Up App',
    'change_app' => 'Change App',
    'renew_codes' => 'New Recovery Codes',
    'codes_left' => ':count of 10 recovery codes left.',
    'remove_app' => 'Remove App',
    'renew_codes_body' => 'Your old recovery codes stop working. Enter your password to make 10 new ones.',
    'remove_app_body' => 'Your authenticator app and recovery codes stop working. Enter your password to remove them.',
    'remove_app_required_body' => 'The app is how everyone signs in, so you will set up a new one right away.',
    'authenticator_removed' => 'Authenticator app removed.',
    'authenticator_set_up' => 'Authenticator app set up.',
    'recovery_codes_renewed' => 'New recovery codes made.',
    'sign_in_method_saved' => 'Sign-in method saved.',
    'setup_title' => 'Set Up Your Authenticator App',
    'setup_change_title' => 'Change Your Authenticator App',
    'setup_required' => 'Your account signs in with an authenticator app. Set it up to continue.',
    'setup_password_body' => 'Enter your password to see the QR code.',
    'show_qr' => 'Show QR Code',
    'setup_scan' => 'Scan this QR code with your authenticator app.',
    'setup_manual' => 'Can\'t scan it? Enter this key in the app instead.',
    'setup_code_label' => 'Code from the App',
    'setup_confirm' => 'Confirm App',
    'setup_expires' => 'This QR code works for 15 minutes.',
    'qr_alt' => 'QR code for your authenticator app',
    'back_to_account' => 'Back to Account',
    'setup_sign_out' => 'Sign Out',
    'codes_title' => 'Save Your Recovery Codes',
    'codes_body' => 'Each code signs you in once if you lose your phone. Keep them somewhere safe: they are shown only now.',
    'copy_codes' => 'Copy Codes',
    'download_codes' => 'Download Codes',
    'codes_file_heading' => 'Recovery codes - each works once',
    'continue' => 'Continue',
    'method_sms_password' => 'Enter your password to sign in with a WhatsApp code instead of the app.',
    // The offers and news switch on a customer's Profile tab (amendment 79; ops.md §4.15 O12), new 2026-11-05, not yet approved.
    'offers' => [
        'title' => 'Offers and News',
        'label' => 'Send me offers and news',
        'hint' => 'By email. Messages about your orders and account still come.',
        'unconfirmed' => 'These can only reach you once your email is confirmed.',
        'failed' => 'Couldn\'t save just now. Try again.',
    ],
];
