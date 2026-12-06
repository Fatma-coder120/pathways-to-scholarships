# Known limitations and release verification
- The application directs users to external scholarship providers; it does not submit applications or guarantee awards.
- Scholarship accuracy depends on imported research and verification. Provider deadlines and eligibility may change.
- The current export is CSV, not native XLSX. It does not explicitly export national theme or status; ranged awards are represented in notes. Review against the final class data specification.
- The official project name is Pathways to Scholarships; check the application for any remaining inconsistent branding.
- The source ZIP includes a local configuration file. Exclude it from release packages and verify sensitive paths cannot be served publicly.
- Final populated database, production URL, live role testing and UAT evidence were not supplied. These remain verification tasks, not confirmed defects.
- The ERD reflects checked-in SQL definitions; compare with the final live database for schema drift.
- Confirm NFR-06 through NFR-08 against the original course specification before release; their exact definitions were not supplied.
