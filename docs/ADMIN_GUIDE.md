# Administrator and super-admin guide
## Administrator
Use the Admin menu after signing in with an Administrator or Super-admin account.

| Page | Purpose |
|---|---|
| Dashboard | Review scholarship statistics and usage information. |
| Manage Scholarships | Search, view, create, edit, archive and verify records. |
| Providers | Edit providers; merge duplicates into a retained provider; delete unused providers. Merge is irreversible from this page. |
| Upload Scholarships | Upload CSV/XLSX class files and stage records for validation. |
| Import History | Review batches and available rollback actions. |
| Data Quality | Review missing, expired, stale and duplicate information. |
| Coverage Report | Review geographic and theme coverage. |
| Export Scholarships | Download the scholarship dataset as CSV. |

## Import workflow
Back up the database. Upload the class file using the provided template. Review validation results and correct errors, investigate warnings and resolve duplicates before committing eligible rows. Verify the committed records and batch counts. Use rollback only after reviewing its impact. Repeat for remaining files.

## Master dataset
Use Export Scholarships without filters (includes archived records). Compare CSV row count with `SELECT COUNT(*) FROM scholarships;`. Review duplicates and missing fields. Save the CSV in Excel as `master_scholarships.xlsx`. The current export does not explicitly include national theme or status columns; confirm the Data Science class requirements before submission and extend the export if needed.

## Super-admin
In addition to administrator functions, use User Management to create accounts, assign roles, activate/deactivate users and reset passwords. Use Reference Data to maintain lookup values and Audit Logs to review administrative activity. Do not deactivate or demote the last active super-admin. Use individual accounts and avoid sharing passwords.
