# End-to-end test plan

Use a staging copy with disposable accounts and records. Back up before destructive tests. Record browser, device, URL, tester, date and dataset count. Run each test and record evidence in TEST_RESULTS.md.

| ID | Role | Test case | Steps | Expected result |
|---|---|---|---|---|
| TC-01 | Visitor | Navigation | Open Home, About, FAQ, Facts and Contact | Pages load and links work |
| TC-02 | Visitor | Search | Search for a known scholarship | Matching records appear |
| TC-03 | Visitor | Filters | Apply state, grade, category, field and theme filters separately and together | Results satisfy selected filters |
| TC-04 | Visitor | Sort/pagination | Change sort and move between pages | Order and page results update |
| TC-05 | Visitor | Details | Open a result and official link | Correct details and provider link appear |
| TC-06 | Visitor | Contact | Submit valid and invalid contact forms | Valid message accepted; invalid input rejected |
| TC-07 | Visitor | Registration | Register student and parent test accounts | Accounts created with correct roles |
| TC-08 | Visitor | Access | Open admin URL while logged out | Protected content is not displayed |
| TC-09 | Student | Login | Try incorrect then correct password | Incorrect rejected; correct accepted |
| TC-10 | Student | Profile | Set grade, state and interests; reload | Values persist |
| TC-11 | Student | Matches | Open My Matches | Results reflect profile |
| TC-12 | Student | Save | Save then unsave a scholarship | Saved list updates |
| TC-13 | Student | Status | Save and change application status | Status persists |
| TC-14 | Student | Deadlines | Save a scholarship with a near deadline | Deadline appears appropriately |
| TC-15 | Student | Password | Change password; log in again | New password works; old fails |
| TC-16 | Student | Isolation | Attempt another profile ID and admin URL | Access denied |
| TC-17 | Student | Logout | Log out and revisit protected page | Authentication required |
| TC-18 | Parent | Profiles | Create two child profiles and edit one | Both persist independently |
| TC-19 | Parent | Matches | Switch between child profiles | Matches reflect selected child |
| TC-20 | Parent | Save/status | Save and update a scholarship for one child | Other child remains unchanged |
| TC-21 | Parent | Dashboard | Open Parent Dashboard | Family information appears |
| TC-22 | Parent | Isolation | Attempt another parent profile ID | Access denied |
| TC-23 | Administrator | Scholarship CRUD | Create, view, edit and archive a test record | Changes persist; archived record excluded from public search |
| TC-24 | Administrator | Bulk actions | Select test records and verify/archive | Selected records updated |
| TC-25 | Administrator | CSV import | Upload clean fixture | Rows staged and validated |
| TC-26 | Administrator | XLSX import | Upload valid template workbook | Rows staged and validated |
| TC-27 | Administrator | Invalid/duplicate import | Upload duplicate and missing URL fixture | Rows flagged appropriately |
| TC-28 | Administrator | Commit | Commit eligible test rows | Records and batch counts update |
| TC-29 | Administrator | Rollback | Roll back disposable test batch | Eligible imported records removed or reverted as designed |
| TC-30 | Administrator | History | Open Import History | Batch details appear |
| TC-31 | Administrator | Provider edit | Edit test provider | Name/type persist |
| TC-32 | Administrator | Provider merge | Merge two disposable providers | Scholarships reassigned; duplicate removed |
| TC-33 | Administrator | Provider delete | Delete unused provider; attempt used provider deletion | Unused removed; used protected |
| TC-34 | Administrator | Reports | Open Data Quality, Coverage and Dashboard | Reports load with consistent counts |
| TC-35 | Administrator | Export | Export full dataset and filtered dataset | CSV rows match intended scope |
| TC-36 | Administrator | Restrictions | Open super-admin user management URL | Access denied |
| TC-37 | Super-admin | User creation | Create a test user | Account has selected role |
| TC-38 | Super-admin | Role change | Change test user role and sign in | Permissions reflect new role |
| TC-39 | Super-admin | Activation | Deactivate then reactivate test user | Inactive login denied; active login works |
| TC-40 | Super-admin | Reset password | Reset test user password | New password works |
| TC-41 | Super-admin | Last super-admin | Attempt to remove last active super-admin privilege | Operation rejected |
| TC-42 | Super-admin | Reference data | Create/edit disposable lookup value | Lookup updates |
| TC-43 | Super-admin | Audit logs | Perform administrative action and open logs | Action recorded |
| TC-44 | All roles | Responsive | Test on phone and desktop at production URL | Navigation and forms usable |
| TC-45 | All roles | Keyboard | Navigate forms and menus by keyboard | Controls reachable and focus visible |
| TC-46 | All roles | CSRF | Submit protected test action with missing token | Request rejected |
| TC-47 | All roles | Production protection | Request config and SQL paths on authorized deployment | Sensitive files not exposed |
| TC-48 | All roles | Performance | Search and filter final dataset; record response times | Results load without errors; compare against course NFR targets |
