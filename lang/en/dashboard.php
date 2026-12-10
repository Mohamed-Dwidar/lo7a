<?php

// admin home (DashboardModule)
return [
    'title' => 'Dashboard',
    'welcome' => 'Welcome to the Lo7a dashboard',
    'period' => 'Period',
    'now' => 'Now',
    'view_all' => 'View all',
    'more' => '+ :count more',
    'orders_count' => ':count order|:count orders',
    'periods' => [
        'today' => 'Today',
        'week' => 'Last 7 days',
        'days30' => 'Last 30 days',
        'month' => 'This month',
    ],
    'cards' => [
        'placed' => 'Orders placed',
        'collected' => 'Collected',
        'students' => 'New students',
        'active' => 'Active orders',
        'late' => 'Late orders',
        'next12h' => 'Next 12 hours',
        'expected' => 'Expected',
        'due' => 'Due',
        'refund' => 'To refund',
        'referrals' => 'Referral balances',
    ],
    'charts' => [
        'orders' => 'Orders per day',
        'collected' => 'Collected per day (EGP)',
        'table' => 'Show as a table',
        'day' => 'Day',
    ],
    'lists' => [
        'late' => 'Late orders',
        'next12h' => 'Next 12 hours',
        'review' => 'Needs page review',
        'latest' => 'Latest orders',
    ],
    'empty' => [
        'late' => 'No late orders.',
        'next12h' => 'No deliveries in the next 12 hours.',
        'review' => 'No pages to check.',
        'latest' => 'No orders yet.',
    ],
    'groups' => [
        'operations' => 'Operations',
        'money' => 'Money',
    ],
    // the info icon of a card
    'hints' => [
        'next12h' => 'Delivery time within the next 12 hours, order not finished yet.',
        'late' => 'The delivery time has passed and the order is not finished.',
        'expected' => 'Total of active orders without any payment.',
        'due' => 'What is left to pay: delivered orders not fully paid, and active orders paid in part.',
        'refund' => 'Paid more than the order costs, or paid and then cancelled.',
        'referrals' => 'Balances of code owners, waiting to be paid out.',
        'collected' => 'Payments minus refunds made in this period.',
    ],
];
