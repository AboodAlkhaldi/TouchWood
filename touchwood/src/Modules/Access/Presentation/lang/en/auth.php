<?php

declare(strict_types=1);

// What the sign-in and account pages say after each step, in the admin panel and on the storefront.
// The screens themselves (stage 2b step 1) read the same file: there are no separate frontend
// translation files, so one line is written once and used on both sides (frontend.md §1.5).
return [
    'registered' => 'Welcome! Your account is ready. Confirm your email from the message we sent you; if it doesn\'t arrive, press Confirm Your Email for a new link',
    'registered_email_not_sent' => 'Account created, but we couldn\'t send the confirmation email right now. Press Confirm Your Email later for a new link',
    'verification_sent' => 'Confirmation link sent',
    'email_verified' => 'Email address confirmed',
    'code_sent' => 'Code sent to your phone',
    'reset_link_sent' => 'If this email belongs to an account, a reset link is on its way',
    'password_reset' => 'Your password is changed. Sign in with your new one',
    'password_changed' => 'Password changed, and every other session was signed out',
    'email_changed' => 'Your email is changed. Please sign in with the new one',
    'invitation_accepted' => 'Account created',
    'signed_out' => 'Signed out',

    // The screens (A1-A9).
    'sign_in' => 'Sign In',
    'sign_in_subtitle' => 'The admin panel.',
    'sign_out' => 'Sign Out',
    // The shopper's menu in the shop's header (owner's #4, 2026-10-02).
    'my_account' => 'My Account',
    // The button that unfolds the account's list on a phone (owner, 2026-10-29).
    'account_menu' => 'Account Menu',
    'email' => 'Work Email',
    'password' => 'Password',
    'forgot_password' => 'Reset Password',
    'back_to_sign_in' => 'Back to Sign In',

    'phone_title' => 'Your Phone Number',
    'phone_subtitle' => 'We will send a code to it to finish signing in.',
    'phone' => 'Phone Number',
    'phone_hint' => 'With its country code, for example +966551112233.',
    'send_code' => 'Send Code',

    'code_title' => 'Enter the Code',
    'code_sent_to' => 'We sent the code to :phone.',
    // The code field's one label: shadcn's InputOTP is one input, not a box per digit.
    'code_label' => 'Verification Code',
    'code_incomplete' => 'Enter all :count digits of the code.',
    'trust_browser' => 'Trust This Browser for :hours Hours',
    'confirm' => 'Verify Code',
    'resend' => 'Resend Code',
    'resend_in' => 'Resend Code in :seconds Seconds',

    'forgot_title' => 'Choose a New Password',
    'forgot_subtitle' => 'No worries. We\'ll email you a link to choose a new one.',
    'send_link' => 'Send Link',

    'reset_title' => 'Your New Password',
    'new_password' => 'New Password',
    'confirm_password' => 'Repeat Password',
    'password_rule' => 'At least :count characters.',
    'save_password' => 'Save Password',

    'invitation_title' => 'Set Up Your Account',
    'invitation_subtitle' => 'Welcome, :name.',
    'accept_invitation' => 'Create Account',

    'email_change_title' => 'Confirm Your New Email',
    'email_change_subtitle' => 'Nothing changes until you press the button.',

    /*
    | The shop's own screens (F3-F6). Separate keys from the panel's, because the words differ:
    | a shopper has an email, not a work email, and signs in to their own account rather than to
    | an admin panel.
    */
    'shop_sign_in_subtitle' => 'Welcome back! Your account, addresses and orders are waiting.',
    'customer_email' => 'Email',
    'first_name' => 'First Name',
    'last_name' => 'Last Name',
    'remember_me' => 'Keep Me Signed In for :days Days',
    'no_account' => 'No account yet?',
    'create_account' => 'Create Account',
    'have_account' => 'Already have an account?',

    'register_title' => 'Create Account',
    'register_subtitle' => 'One account for every country we sell in.',
    'account_type' => 'Kind of Account',
    'account_type_individual' => 'Myself',
    'account_type_individual_hint' => 'Shopping for yourself.',
    'account_type_company' => 'My Company',
    'account_type_company_hint' => 'Your company details and documents come next.',
    'account_type_permanent' => 'Choose carefully: this can\'t be changed later.',
    'account_type_required' => 'Choose a kind of account.',
    // The store's published policies by their names, each a link opening its page (flags-2026-11.md S3.4); a policy
    // the store has not published is its plain name.
    'terms_accept' => 'I accept the :terms and the :privacy.',
    // Why Create Account is grayed until the box is ticked (owner, 2026-11-27).
    'terms_needed' => 'Tick the box to agree to the terms.',
    'terms_name' => 'Terms and Conditions',
    'privacy_name' => 'Privacy Policy',
    // The offers box (amendment 79; ops.md §4.15 O12), new 2026-11-05, not yet approved.
    'marketing_consent' => 'Send me offers and news',

    'verify_title' => 'Confirm Your Email',
    'verify_subtitle' => 'The link goes to this address:',
    'verify_link_hours' => 'The link is good for :count hours.',
    'verify_what_next' => 'Until you confirm it, feel free to look around and fill your cart; you can order once it\'s confirmed.',
    'verify_resend' => 'Resend Link',
    'verify_pending' => 'Confirm Your Email',
    'passwords_differ' => 'The two passwords don\'t match.',

    // Asked for by the Geist screens (frontend.md 1.10): empty states' titles, disabled
    // buttons' reasons and dialogs' own words.
    'confirm_new_email' => 'Confirm New Email',
    'resend_wait_reason' => 'You can ask for a new code once the wait is over.',

    // The authenticator app at sign-in (amendment 91).
    'app_title' => 'Enter the Code from Your App',
    'app_subtitle' => 'Open your authenticator app and enter the 6-digit code it shows.',
    'app_code_label' => 'Code from the App',
    'use_recovery_code' => 'Use a Recovery Code Instead',
    'use_app_code' => 'Use the App Code Instead',
    'recovery_title' => 'Enter a Recovery Code',
    'recovery_subtitle' => 'Each recovery code works once. Enter one of the codes you saved when you set up the app.',
    'recovery_code_label' => 'Recovery Code',
    'recovery_code_incomplete' => 'Enter the recovery code.',
    'set_up_app_first' => 'Set up your authenticator app first.',
];
