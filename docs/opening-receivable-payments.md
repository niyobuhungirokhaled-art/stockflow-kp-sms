# Receiving an opening receivable payment

Open **Accounting & Finance → Journal Entries → Add Journal** and select the branch. Selecting **1140 — Accounts Receivable**, or the configured receivable account, reveals a payment panel.

The panel shows the branch's remaining opening receivable. Enter the amount actually received, select the Cash & Bank account that received it, and choose **Prepare payment entry**. Review the date, branch, reference, description and preview, then choose **Post journal entry**. The preview debits the receiving account and credits Accounts Receivable. **Return to manual entry** restores the original journal lines.

Receiving accounts must be active and configured in Cash & Bank for the selected branch. A staff member also needs `manage_journal_entries` and access to that branch. Company/consolidated selection must be changed to a branch before using this helper.

The helper collects opening receivables only. Sales invoice payments continue through Sales so invoice balances and customer payment histories stay aligned. Opening receivables are currently tracked as an aggregate ledger balance, rather than a separate debt per customer.

## Posting controls

- The balance uses posted opening entries less receipts created by this helper, capped by the total receivable ledger balance and the balance as of the selected date.
- Later-dated receipts reduce the collectible amount, preventing a backdated second collection.
- Partial receipts update the remaining balance; overpayments, zero/negative amounts, and amounts with more than two decimal places are rejected.
- The server derives the two journal lines and rechecks the balance and receiving account while holding the business posting lock. Submitted manual lines cannot change a helper receipt.
- Each form has a receipt UUID. Retrying the same receipt returns its existing journal; changing its amount, accounts, branch or date requires a new form.
- Closed accounting periods and normal branch/Enterprise permission checks apply.

The helper uses the existing journal tables and requires no database migration. Selecting an account or preparing the preview does not post a receipt.
