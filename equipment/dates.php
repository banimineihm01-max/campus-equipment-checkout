<?php

const APP_TIMEZONE = 'America/Chicago';
const DEFAULT_LOAN_DAYS = 7;
const MAX_LOAN_DAYS = 30;

function app_timezone(): DateTimeZone
{
    return new DateTimeZone(APP_TIMEZONE);
}

function app_now(): DateTimeImmutable
{
    return new DateTimeImmutable('now', app_timezone());
}

function now_for_db(): string
{
    return app_now()->format('Y-m-d H:i:s');
}

function format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return '-';
    }
    try {
        $date = new DateTimeImmutable($value, app_timezone());
    } catch (Exception $e) {
        return 'Invalid date';
    }
    return $date->format('M j, Y g:i A');
}

function default_due_input(int $days = DEFAULT_LOAN_DAYS): string
{
    return app_now()->modify('+' . $days . ' days')->format('Y-m-d\TH:i');
}

function parse_due_input(string $input, ?DateTimeImmutable $checkedOutAt = null): array
{
    $input = trim($input);
    if ($input === '' || str_contains($input, "\0")) {
        return ['value' => null, 'error' => 'Enter a due date.'];
    }

    $due = null;
    foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $format) {
        $candidate = DateTimeImmutable::createFromFormat('!' . $format, $input, app_timezone());
        $errors = DateTimeImmutable::getLastErrors();
        $hasProblems = $errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0);
        if ($candidate !== false && !$hasProblems && $candidate->format($format) === $input) {
            $due = $candidate;
            break;
        }
    }

    if ($due === null) {
        return ['value' => null, 'error' => 'Enter a valid due date and time.'];
    }

    $start = $checkedOutAt ?? app_now();
    if ($due <= $start) {
        return ['value' => null, 'error' => 'The due date must be after the checkout time.'];
    }
    if ($due > $start->modify('+' . MAX_LOAN_DAYS . ' days')) {
        return ['value' => null, 'error' => 'Loans cannot be longer than ' . MAX_LOAN_DAYS . ' days.'];
    }

    return ['value' => $due->format('Y-m-d H:i:s'), 'error' => ''];
}

function is_overdue(?string $dueAt, ?string $returnedAt = null): bool
{
    if ($returnedAt !== null || $dueAt === null) {
        return false;
    }
    try {
        $due = new DateTimeImmutable($dueAt, app_timezone());
    } catch (Exception $e) {
        return false;
    }
    return app_now() > $due;
}

function days_overdue(?string $dueAt, ?string $returnedAt = null): int
{
    if (!is_overdue($dueAt, $returnedAt)) {
        return 0;
    }
    $due = new DateTimeImmutable($dueAt, app_timezone());
    return (int) $due->diff(app_now())->days;
}

function loan_status(?string $dueAt, ?string $returnedAt = null): string
{
    if ($returnedAt !== null) {
        return 'Returned';
    }
    return is_overdue($dueAt, $returnedAt) ? 'Overdue' : 'Checked out';
}
