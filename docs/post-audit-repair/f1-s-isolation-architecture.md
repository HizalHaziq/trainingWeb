# Stage F1-S Isolation Architecture — OS / Namespace Confinement & Multi-Layer Boundary

**Wrapper:** [.runtime/f1-s/bin/uat-jail](file:///home/hizal/trainingWeb/.runtime/f1-s/bin/uat-jail)  
**Host Runtime Verified:** Arch Linux x86_64 kernel namespaces (`bubblewrap 0.13.1`, unprivileged user/mount/pid/ipc/uts/cgroup/network namespaces; `podman`/`docker`/`firejail` absent).

---

## 1. Multi-Layer Isolation Design

Stage F1-S replaces single-layer in-Laravel provider checks with four independent boundaries arranged in defense-in-depth order:

1. **Layer 1 — Unprivileged Linux Namespace & VFS Sandbox (`uat-jail`):**  
   Executes all UAT PHP, Composer, PHPUnit, Artisan, and UAT `mysqld` processes inside `bwrap` with:
   - **`--tmpfs /` + `--remount-ro /`**: A minimal ephemeral root filesystem rather than exposing host `/`. Host `/root`, `/.snapshots`, `/boot`, `/mnt`, `/srv`, `/var`, host `/tmp`, and host `/run` do not exist inside the container.
   - **Selective Read-Only OS Bindings**: `--ro-bind /usr /usr`, `--ro-bind /etc /etc`, `--ro-bind-try /opt /opt`, plus standard symlinks (`bin`, `lib`, `lib64`, `sbin`), `--dev /dev`, `--proc /proc`, `--tmpfs /tmp`, `--tmpfs /run`, `--ro-bind .runtime/new-computer-recovery/tools/mysql /uat/mysql-tools`.
   - **Host Home / Workspace Masking**: `--dir /home` with `--ro-bind .runtime/f1-s/empty-ro /home/hizal` (`0555`). Every host path under `/home/hizal/trainingWeb` (`.env*`, `app/`, `storage/`, `laravel.log`, certificate PDFs, `mysql-data/`) resolves as `ENOENT` and `/home/hizal` itself is `EROFS`.
   - **Explicit UAT Bind Mounts Only**: `--bind .runtime/f1-uat-app /uat/app`, `--bind .runtime/f1-uat /uat/runtime`, `--bind .runtime/f1-s/uat-home /uat/home`, `--chdir /uat/app`.
   - **Namespace & Environment Scrubbing**: `--unshare-all` (isolates network, PID, IPC, UTS, cgroup, user namespaces), `--die-with-parent`, `--new-session`, `--clearenv`, setting explicit UAT `PATH` (`/usr/local/bin:/usr/bin:/bin:/uat/mysql-tools/bin`, preventing `bin/php` recursive PATH loop), `PHP_CLI_BINARY=/usr/bin/php`, `HOME=/uat/home`, and `UAT_JAIL_ACTIVE=1`.
   - **Kernel Loopback & Egress Isolation**: Inside `--unshare-net`, host loopback `127.0.0.1:33060` (recovered MySQL `8.4.13`) returns `ECONNREFUSED` (`Errno 111`) and external IPs/SMTP/HTTPS return `ENETUNREACH` (`Errno 101`).
   - *(Note: When F1 UAT is formally resumed later, disposable UAT `mysqld` `33061` must be started inside the **same** `uat-jail` invocation/netns as UAT Artisan/PHPUnit/Playwright or bound over a dedicated UAT namespace socket so UAT reaches only `33061` and never host `33060`.)*

2. **Layer 2 — Disabled Host DB / Recovery Scripts Inside `.runtime/f1-uat-app/bin/`:**  
   [recovery-db](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/bin/recovery-db), [local-db](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/bin/local-db), [configure-local.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/bin/configure-local.php), [run-pitr-drill.sh](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/bin/run-pitr-drill.sh), and [ship-mysql-binlogs.sh](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/bin/ship-mysql-binlogs.sh) immediately write refusal notices to stderr and `exit 78`.

3. **Layer 3 — Pre-Laravel-Bootstrap Fail-Closed PHP Guard (`UatPreBootstrapGuard`):**  
   Pure PHP with zero Composer/Laravel dependencies executing before `vendor/autoload.php`, `Dotenv`, `LoadConfiguration`, and `HandleExceptions` on every SAPI (`public/index.php`, `artisan`, `bootstrap/uat_phpunit_bootstrap.php`, `bootstrap/app.php`), refusing any misconfiguration or unjailed execution (`exit 78` / HTTP `503`) with `0` bytes logged to `laravel.log`.

4. **Layer 4 — Post-Config Runtime & MySQL Privilege Isolation:**  
   - [UatIsolationServiceProvider](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Providers/UatIsolationServiceProvider.php) re-enforces `UatPreBootstrapGuard::enforce('provider')`, validates resolved Laravel config values (`database`, `storage`, `logging`, `cache`, `session`, `filesystems`, `mail`, `queue`, `payment`), and installs `Http::preventStrayRequests()` + Stripe SDK fail-closed client stub.
   - MySQL privilege isolation on UAT `33061` restricts `f1_uat@127.0.0.1` strictly to `company_training_f1_uat.*` and `company_training_testing.*` (`1044`/`1142` access denied on any other schema).

---

## 2. Architecture Verification & Documented Host-Privilege Boundary

- **Verified Inside Sandbox:** `uat-jail /uat/app/bin/php /uat/app/artisan --version` (`Laravel Framework 13.39.0`), jailed PHPUnit bootstrap (`PHPUnit 12.5.42`), jailed HTTP `php -S` `/up` (`200 OK`, `1,837` bytes), jailed `server.php` `/up` (`200 OK`, `1,837` bytes), and all `20/20` negative bypass/fault probes pass cleanly.
- **Residual Boundary Limitation Outside Sandbox:** Host account `uid=1000(hizal)` owns both `/home/hizal/trainingWeb` and `.runtime/f1-uat-app`. While unjailed invocations of `.runtime/f1-uat-app` immediately abort at `UatPreBootstrapGuard` (`exit 78`, `UAT OS/container jail is inactive`), a process launched **outside** `uat-jail` as `uid=1000(hizal)` bypassing UAT entrypoints retains OS-level POSIX ownership on host files until an administrator creates a separate unprivileged UAT service UID (`sudo useradd`). See [f1-s-access-boundary-verification.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-s-access-boundary-verification.md) and [f1-s-remaining-approvals.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-s-remaining-approvals.md).
