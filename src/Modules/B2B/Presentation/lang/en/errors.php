<?php

declare(strict_types=1);

// B2B's error messages, by error type (b2b.{key}).
return [
    'invalid_company_attribute' => [
        'title' => 'Check the Company Details',
        'detail' => 'Couldn\'t save: the :attribute isn\'t valid. Check it and try again.',
    ],
    'application_not_editable' => [
        'title' => 'Already Sent',
        'detail' => 'Your application has been sent, so it can\'t be changed now. Please wait for our decision.',
    ],
    'missing_required_document' => [
        'title' => 'A Document Is Missing',
        'detail' => 'We couldn\'t send your application: a required document is missing. Please attach every required document.',
    ],
    'company_type_inactive' => [
        'title' => 'Choose the Company Type Again',
        'detail' => 'Couldn\'t use this company type: it is no longer offered. Choose another type.',
    ],
    'company_suspended' => [
        'title' => 'Company Suspended',
        'detail' => 'Your company is suspended, so its details can\'t be changed for now. You can change them once it\'s reinstated.',
    ],
    'invalid_company_status' => [
        'title' => 'Nothing to Change',
        'detail' => 'Couldn\'t make that change: the company\'s state doesn\'t allow it. Reload the page.',
    ],
    'flagged_item_not_replaced' => [
        'title' => 'Replace the Marked Items',
        'detail' => 'Please replace every item marked in the last decision before you send your application.',
    ],
    'request_not_answered' => [
        'title' => 'A Request Is Not Answered',
        'detail' => 'We couldn\'t send your application: a request in the last decision isn\'t answered. Please answer every request.',
    ],
    'document_no_longer_accepted' => [
        'title' => 'A Document Is No Longer Accepted',
        'detail' => 'We couldn\'t send your application: a document is no longer accepted. Please remove every document marked so.',
    ],
    'request_not_found' => [
        'title' => 'Request Not Found',
        'detail' => 'We couldn\'t find that request in the last decision. Please reload the page.',
    ],
    'answer_kind_mismatch' => [
        'title' => 'Answer as Asked',
        'detail' => 'We couldn\'t save your answer. Please answer the way the request asks: with text, or with a file.',
    ],
    'not_a_company_account' => [
        'title' => 'Company Accounts Only',
        'detail' => 'Only a company account can apply as a company. Please register a company account.',
    ],
    'company_not_found' => [
        'title' => 'No Company Yet',
        'detail' => 'Couldn\'t find the company: there is none until its first application is sent. Reload the page.',
    ],
    'application_not_found' => [
        'title' => 'No Application',
        'detail' => 'We couldn\'t find an application to change. Please start one first.',
    ],
    'application_already_open' => [
        'title' => 'Already Waiting',
        'detail' => 'You already have an application waiting for a decision. You can start another once it\'s decided.',
    ],
    'email_not_verified' => [
        'title' => 'Confirm Your Email',
        'detail' => 'We couldn\'t send your application: your email address isn\'t confirmed yet. Please confirm it, then send.',
    ],
    'phone_not_confirmed' => [
        'title' => 'Confirm Your Phone',
        'detail' => 'We couldn\'t send your application: your phone number isn\'t confirmed yet. Please confirm it on your account\'s Phone page, then send.',
    ],
    'company_terms_changed' => [
        'title' => 'Terms Updated',
        'detail' => 'The Terms were updated. Read them and tick again.',
    ],
    'company_terms_not_accepted' => [
        'title' => 'Company Terms Not Accepted',
        'detail' => 'Couldn\'t send the application: tick the box to agree to the Company Terms.',
    ],
    'document_type_inactive' => [
        'title' => 'Document Not Accepted',
        'detail' => 'We couldn\'t attach the file: this kind of document isn\'t accepted. Please choose one from the list.',
    ],
    'duplicate_document_file' => [
        'title' => 'The Same File Twice',
        'detail' => 'We couldn\'t attach the file: one with this name is already under another document. Please choose the right file for this one.',
    ],
    'application_file_not_found' => [
        'title' => 'File Not Found',
        'detail' => 'We couldn\'t find that file in your applications. Please reload the page.',
    ],
    'type_not_found' => [
        'title' => 'Type Not Found',
        'detail' => 'Couldn\'t find that type in your stores\' lists. Reload the page.',
    ],
    // Amendment 13(b), the owner's words.
    'company_type_not_set' => [
        'title' => 'Choose a Listed Type First',
        'detail' => 'Couldn\'t approve the company: it has no listed type. Correct its type first.',
    ],
    // Amendment 13(e).
    'company_account_deleted' => [
        'title' => 'Account Deleted',
        'detail' => 'Couldn\'t approve the company: its account was deleted. Reject the application instead.',
    ],
    'type_name_taken' => [
        'title' => 'Name Already Used',
        'detail' => 'Couldn\'t save the type: another one in this list has that name, in Arabic or in English. Choose another name.',
    ],
    'fields' => [
        'address' => 'address',
        'answer' => 'answer',
        'company_type' => 'company type',
        'company_type_other' => 'company type',
        'cr_number' => 'commercial registration number',
        'flags' => 'marked items',
        'label' => 'label',
        'name' => 'company name',
        'name_ar' => 'Arabic name',
        'name_en' => 'English name',
        'note' => 'note',
        'position' => 'position',
        'reason' => 'reason',
        'replacement' => 'replacement type',
        'requests' => 'requested items',
        'status' => 'status',
        'store' => 'store',
        'target' => 'type to move the companies to',
        'tax_number' => 'tax number',
    ],
];
