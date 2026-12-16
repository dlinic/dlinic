<?php

// The platform's own privacy policy, terms and refund policy (public pages /privacy-policy, /terms and /refund-policy).
// The super admin can replace any text from "App texts"; {email} becomes the contact email.
// A line starting with "## " is a heading.
return [
    'privacy_title' => 'Privacy policy',
    'terms_title' => 'Terms and conditions',
    'refund_title' => 'Refund policy',
    'back_home' => 'Back to home',

    'privacy_body' => <<<'TXT'
This policy explains how the Dlinic platform handles your data when you use clinic apps and our website. Dlinic is a technology platform that gives each clinic its own app for bookings and medical follow-up.

## Who is responsible for your data
The clinic you deal with is responsible for your medical data and for how it is used in your care. Dlinic hosts and processes this data on the clinic's behalf and on its instructions, and uses it for nothing else.

## What we collect
- Account details: name, phone number, email, date of birth, gender, and your national ID when your file is linked at the clinic.
- Medical data you or the clinic add: bookings, visits, prescriptions, lab results, medical notes, diet instructions and the family members you manage.
- Chats, attachments and video calls with the clinic (calls are not recorded).
- Payment data: only the status and amount of a payment; card details are entered directly with the payment provider and we do not keep them.
- Technical data: device type, operating system, notification token and crash logs, to improve the service.

## Why we use it
To create your account and manage your bookings, let the clinic follow your care, send reminders and notifications, process payments, protect accounts from misuse, and comply with the law.

## Who we share it with
- The clinic you book with, and only its authorised staff according to their permissions.
- Service providers working for us: hosting and storage, text messages, notifications and the online payment provider; they use your data only to provide the service.
- Public authorities when the law requires it.
We do not sell your data or use it for advertising.

## Security and retention
Data is encrypted in transit, and each staff member sees only what their permissions allow. We keep your data while you use the service, and medical and financial records for as long as the applicable laws require.

## Your rights
You can view and correct your data in the app, and ask to delete your account from the settings at any time. The clinic may keep some medical and financial records for as long as the law requires.

## Children
Children's accounts are managed by their guardian from the guardian's account; the guardian is responsible for the data they add.

## Contact us
For any privacy question, write to us at: {email}
TXT,

    'terms_body' => <<<'TXT'
By using clinic apps built on the Dlinic platform, or our website, you agree to these terms.

## The service
Dlinic is a technology platform that lets clinics manage bookings, the queue, chats, video calls and medical files. Consultation, diagnosis and treatment are the sole responsibility of the doctor and the clinic; Dlinic is not a healthcare provider.

## Emergencies
The app is not for emergencies. In an emergency go to the nearest hospital or call an ambulance straight away.

## Your account
You are responsible for the accuracy of your details and for keeping your password and verification codes secret. We may suspend any account that is misused or breaks these terms.

## Booking, payment and cancellation
Each clinic sets its appointment times, fees and cancellation and refund policy, which you see before you confirm a booking. Online payments go through an approved payment provider.

## Acceptable use
Do not use the app for anything unlawful, to impersonate someone else, to send offensive content, or to try to reach other people's data.

## Content
Health content published in the apps is general information only and does not replace a doctor's advice.

## Limitation of liability
We work to keep the service available and secure, but it may stop at times for maintenance or for reasons beyond our control, and we are not responsible for medical decisions made by the clinic.

## Changes
We may update these terms and will announce important changes in the app. Continuing to use the app after an update means you accept it.

## Governing law
These terms are governed by the laws of the Arab Republic of Egypt.

## Contact us
Write to us at: {email}
TXT,

    'refund_body' => <<<'TXT'
This policy explains how cancellations and refunds work on the Dlinic platform, covering both clinic subscriptions to Dlinic and patient appointment payments made through clinic apps.

## Clinic platform subscriptions
- Clinics may request a billing review or refund under the terms of their plan when a charge was made in error or before the paid period is used.
- Once approved, refunds for online payments are returned to the original payment method within 5 to 14 business days, depending on the card issuer or payment provider.
- When a subscription or add-on invoice is fully refunded, the subscription period is adjusted and any features enabled solely by that invoice are deactivated.

## Patient bookings and clinic payments
- Each clinic sets its own cancellation notice window and refund terms, which are shown to the patient before confirming a booking.
- Approved online payment refunds go back to the same card or e-wallet through the payment provider within 5 to 14 business days.
- Cash payments made at the clinic are refunded directly at the clinic reception with the payment receipt or booking reference.
- If a clinic cancels an appointment or closes for an emergency, the patient is entitled to a full refund of the online payment or an alternative slot at no extra fee.

## Non-refundable cases
- Completed consultations or cancellations submitted after the clinic's stated notice period, unless the clinic approves an exception.

## Contact us
For any refund question or request, write to us at: {email}
TXT,
];
