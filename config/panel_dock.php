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
];
