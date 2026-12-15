<?php

/*
 * Library panel bottom dock (partials/library-bottom-nav on desktop, partials/footer on phones).
 */
return [

    /*
     * Learner operation pages: opened for one learner from the Learners list (booking info, edit, renew,
     * upgrade, change plan, swap, payments, transactions, attendance …). On these the dock's last icon is
     * "Back to Learners" instead of "More".
     */
    'learner_operation_routes' => [
        'learners.show',
        'learners.edit',
        'learners.edit.plan',
        'learner.change.plan',
        'learners.upgrade',
        'learners.swap',
        'learners.reactive',
        'learner.renew.plan',
        'learner.payment',
        'learner.other.payment',
        'learner.pending.payment',
        'learners.settlement.page',
        'learners.booking.done',
        'learners.transactions',
        'learners.transactions.edit',
        'attendance.summary',
        'attendance.logs.page',
        'extendDay.create',
        'dpdp.consent',
    ],

    /*
     * Reports: the sidebar has one "Reports" link (the hub), so on a report page the dock's "More" lists every report
     * instead: [route, permission ('' = none), English name]. Same reports, order and permissions as the cards on the
     * hub (resources/views/report/hub.blade.php); keep the two in step.
     */
    'reports' => [
        ['reports.hub', 'Manage Report', 'Overview'],
        ['payment.collection.report', 'Payment Collection Report', 'Collections'],
        ['monthly.payment.collection.report', '', 'Cash book'],
        ['report.monthly', 'Monthly Revenue Report', 'Profit & loss'],
        ['reports.branches', 'Monthly Revenue Report', 'All branches P&L'],
        ['partial.payment.collection.report', 'Partial Payment Report', 'Dues to collect'],
        ['upcoming.payment.report', 'Upcoming Payment Report', 'Renewals'],
        ['learner.report', 'Learner Report', 'Members'],
        ['reports.growth', 'Manage Report', 'Growth & retention'],
        ['reports.occupancy', 'Manage Report', 'Seat occupancy'],
        ['attendance.report', 'Attendance Report', 'Attendance'],
        ['activities.all', '', 'Activity log'],
    ],

    /* Other pages that belong to Reports (tabs and drill-downs), so "More" lists the reports there too. */
    'report_pages' => [
        'pending.payment.report', 'expired.learner.report', 'activity.report', 'report.expense',
    ],
];
