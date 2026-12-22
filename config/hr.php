<?php

/**
 * Phase 15 — HR Department configuration (labels, pills, attendance statuses).
 * Tables: departments, designations, employees, attendance, leave_types, leave_requests,
 *         salary_components, employee_salary_components, payrolls, payroll_items.
 */
return [

    // employment_type => label
    'employment_types' => [
        'full_time' => 'Full Time',
        'part_time' => 'Part Time',
        'contract' => 'Contract',
    ],

    // employee status => [label, pill class]
    'statuses' => [
        'active' => ['label' => 'Active', 'class' => 'success'],
        'inactive' => ['label' => 'Inactive', 'class' => 'muted'],
        'resigned' => ['label' => 'Resigned', 'class' => 'danger'],
    ],

    // attendance status => [label, short (matrix cell), pill class, tone (matrix cell css)]
    'attendance' => [
        'present' => ['label' => 'Present', 'short' => 'P', 'class' => 'success', 'tone' => 'present'],
        'absent' => ['label' => 'Absent', 'short' => 'A', 'class' => 'danger', 'tone' => 'absent'],
        'late' => ['label' => 'Late', 'short' => 'Lt', 'class' => 'pending', 'tone' => 'late'],
        'half_day' => ['label' => 'Half Day', 'short' => 'H', 'class' => 'info', 'tone' => 'half'],
        'leave' => ['label' => 'Leave', 'short' => 'L', 'class' => 'pending', 'tone' => 'leave'],
        'holiday' => ['label' => 'Holiday', 'short' => 'Ho', 'class' => 'muted', 'tone' => 'holiday'],
        'weekend' => ['label' => 'Weekend', 'short' => 'W', 'class' => 'muted', 'tone' => 'weekend'],
    ],

    // attendance statuses that count in the daily register form
    'attendance_register' => ['present', 'absent', 'late', 'half_day', 'leave', 'holiday', 'weekend'],

    // leave request status => [label, pill class]
    'leave_statuses' => [
        'pending' => ['label' => 'Pending', 'class' => 'pending'],
        'approved' => ['label' => 'Approved', 'class' => 'success'],
        'rejected' => ['label' => 'Rejected', 'class' => 'danger'],
        'cancelled' => ['label' => 'Cancelled', 'class' => 'muted'],
    ],

    // salary component types
    'component_types' => [
        'allowance' => ['label' => 'Allowance', 'class' => 'success'],
        'deduction' => ['label' => 'Deduction', 'class' => 'danger'],
    ],
    'amount_types' => [
        'fixed' => 'Fixed amount',
        'percent_basic' => '% of basic',
    ],

    // payroll status => [label, pill class]
    'payroll_statuses' => [
        'draft' => ['label' => 'Draft', 'class' => 'muted'],
        'finalized' => ['label' => 'Finalized', 'class' => 'info'],
        'paid' => ['label' => 'Paid', 'class' => 'success'],
    ],

    // payroll payment methods
    'payment_methods' => [
        'cash' => 'Cash',
        'bank' => 'Bank Transfer',
        'bkash' => 'bKash',
    ],

    // default holiday / weekend helpers for the matrix header (Bangladesh week: Fri + Sat)
    'weekend_days' => [5, 6],
];
