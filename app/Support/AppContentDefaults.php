<?php

namespace App\Support;

/** Built-in text of the app content pages, sent until the admin saves their own (see AppSettingsSchema). */
class AppContentDefaults
{
    public const ABOUT_DESCRIPTION = 'At Libraro, we are dedicated to transforming how libraries operate by providing an intuitive, all-in-one solution for library management. Our goal is to make library operations efficient and effortless for everyone, helping them save time and resources while focusing on what truly matters - their learners.';

    public const ABOUT_STATS = [
        ['label' => 'Library Registered', 'value' => '270+'],
        ['label' => 'Learners Enrolled', 'value' => '4000+'],
        ['label' => 'City Covered', 'value' => '50+'],
    ];

    public const LIBRARY_FAQ = [
        ['question' => 'How do I book a seat?', 'answer' => 'Go to learner section, choose plan and seat, then complete booking.'],
        ['question' => 'How can I renew a learner?', 'answer' => 'Open learner details and select renew operation with plan and payment details.'],
        ['question' => 'How to change branch?', 'answer' => 'Use library branch switch API from profile/dashboard section.'],
        ['question' => 'How to contact support?', 'answer' => 'Use call, email or WhatsApp options in support section.'],
    ];

    public const LEARNER_FAQ = [
        ['question' => 'How do I check my seat details and plan duration?', 'answer' => 'View your assigned seat number, plan name, shift details, and subscription end date directly on your Learner App dashboard home screen.', 'category' => 'General'],
        ['question' => 'How can I renew my subscription plan?', 'answer' => 'Tap on the Renew button on your dashboard or navigate to the Subscriptions tab to choose your plan and complete your renewal.', 'category' => 'Subscription & Billing'],
        ['question' => 'How do I mark daily attendance?', 'answer' => 'Go to the Attendance section in the app and scan the QR code displayed at your library branch entrance to mark your attendance.', 'category' => 'Attendance'],
        ['question' => 'How do I update my profile or password?', 'answer' => 'Navigate to Profile Settings from the app menu where you can update your contact information, upload a profile picture, or change your password.', 'category' => 'Account'],
        ['question' => 'How can I view my payment history and receipts?', 'answer' => 'Go to the Transactions tab in the app to view all your previous payments, pending dues, and download payment receipts.', 'category' => 'Subscription & Billing'],
        ['question' => 'Who do I contact if I face an issue at the library?', 'answer' => 'You can reach out directly to your library administration or branch manager using the support details provided in your profile.', 'category' => 'Support'],
    ];
}
