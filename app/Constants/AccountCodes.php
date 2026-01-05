<?php

namespace App\Constants;

class AccountCodes
{
    // ASSET (Loans Given)
    public const LOAN_GIVEN_PRINCIPAL = '2002';

    // LIABILITY (Loans Taken)
    public const SHORT_TERM_PAYABLE = '2001';
    public const LONG_TERM_PAYABLE = '2003';

    // INCOME/EXPENSE (Interest)
    public const INTEREST_INCOME = '4004';
    public const INTEREST_EXPENSE = '7007';

    // CASH/BANK ACCOUNTS (for transaction source/destination)
    public const CASH = '1001';
}