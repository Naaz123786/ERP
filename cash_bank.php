<?php
// Cash & Bank is now a dropdown (Bank Accounts / Cash In Hand / Cheques /
// Loan Accounts) rather than a single page. Anything still linking to
// this file (e.g. the dashboard's "Cash & Bank Balance" card) lands here
// and gets sent to the most relevant default view.
header("Location: bank_accounts_list.php");
exit();
