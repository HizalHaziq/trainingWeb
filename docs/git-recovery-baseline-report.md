# Git recovery and local baseline

30 November 2026, Malaysia time.

`git rev-parse --show-toplevel` resolved to `/home/hizal/trainingWeb`. The master audit prompt named `/home/hizal/Applications/trainingWeb`. That directory is absent on this host. The recovery report identifies a prior installation on a mounted disk and documents the SQL-snapshot transfer. The original transfer mechanism remains unverified. [New computer recovery report](new-computer-recovery-report.md)

The historical audit correctly described the branch as unborn at that time. Git now has one working tree, branch `main`, and its initial baseline commit `73ee3abad6b424364671cdf029dfe876afda11b3`. There is no configured Git remote. Local checkpoint refs retain `37d5af0`, `741965b`, and `f60e407`; Codex also has private checkpoint refs. These are recoverable snapshots outside the ancestry of `main`. Git object inspection also found dangling trees and blobs. The existing baseline and refs were retained. The final changes are in the working tree.

`.gitignore` excludes populated environment files, runtime artifacts, database backups, application keys and dependency trees. `git check-ignore` confirmed the relevant environment and backup paths. The project's credential scanner passed over covered source, reports, scripts and environment templates. A targeted history scan searched for key-shaped strings in baseline source without printing values. This baseline also tracks historical reports and binary images. Automated text scanning leaves the privacy of image and PDF contents unverified, so this report gives no publication clearance.
