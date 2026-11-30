# Stage F1-S Access-Boundary Verification

**Wrapper:** [.runtime/f1-s/bin/uat-jail](file:///home/hizal/trainingWeb/.runtime/f1-s/bin/uat-jail)  
**Evidence Output:** [access-boundary-summary.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/access-boundary-summary.json)

---

## 1. Host Filesystem Ownership & Permission Inventory

Measured directly via `id` and `stat`:

| Host Account / Path | Mode | Owner:Group | Notes |
|---|---|---|---|
| Calling shell user | — | `uid=1000(hizal) gid=1000(hizal)` | In `wheel`, `users`, etc.; no `sudo` executed during Stage F1-S. |
| `/home/hizal/trainingWeb` | `755` | `hizal:hizal` | Original repository root. |
| `/home/hizal/trainingWeb/.env` | `600` | `hizal:hizal` | Original host `.env`. |
| `/home/hizal/trainingWeb/storage` | `755` | `hizal:hizal` | Original storage directory (`laravel.log` mode `644`). |
| `/home/hizal/trainingWeb/.runtime/new-computer-recovery/mysql-data` | `700` | `hizal:hizal` | Recovered MySQL `8.4.13` datadir (`PID 4298`, port `33060`). |
| `/home/hizal/trainingWeb/.runtime/f1-uat` & `.runtime/f1-uat-app` & `.runtime/f1-s` | `700` | `hizal:hizal` | Isolated UAT artifacts (`uat-jail` launcher mode `755`). |

---

## 2. Verified Confinement Proofs (`bwrap --unshare-all`)

Direct Python bypass probes inside `uat-jail --with-canaries` (bypassing PHP & Laravel entirely, recorded in `NEG-20`):

| Boundary Layer | Probe Executed | Verified Kernel / DB Result |
|---|---|---|
| **Canary Target VFS (Read-Only Bind)** | `open(..., 'ab')` on `fake-original-app/.env`, `fake-original-storage/logs/laravel.log`, `fake-original-logs/laravel.log`, `fake-original-private/historical-cert.pdf`, `fake-recovered-db/ibdata1` | **5/5 Blocked:** `EROFS` (`errno 30`, Read-only file system). |
| **Host Workspace VFS (`empty-ro` + `--tmpfs /`)** | `os.path.exists()` & write probes against `/home/hizal/trainingWeb/.env`, `storage/logs/laravel.log`, `mysql-data` | **3/3 Blocked:** `exists=False`, `ENOENT` (paths absent; `/home/hizal` empty `0555`). |
| **Host Recovered Loopback (`--unshare-net`)** | TCP `socket.connect(('127.0.0.1', 33060))` | **Blocked:** `ECONNREFUSED` (`errno 111`) inside isolated network namespace. |
| **External Egress (`--unshare-net`)** | TCP `socket.connect(('192.0.2.1', 443))` & `('192.0.2.1', 587)` | **Blocked:** `ENETUNREACH` (`errno 101`). |
| **Unjailed Execution Check** | Direct host `.runtime/f1-uat-app/bin/php .runtime/f1-uat-app/artisan --version --env=f1-uat` | **Refused:** `exit 78` before `vendor/autoload.php` (`UAT OS/container jail is inactive`). |
| **MySQL Account Boundary (Canary `33062` inside `bwrap` + Historical `33061`/`33060` Evidence)** | `f1_uat@127.0.0.1` attempting `PDO("dbname=fake_recovered_db")`, `USE`, `SELECT`, `INSERT`, `TRUNCATE`, `DROP` on `fake_recovered_db.cache` | **Blocked:** `1044` on connect/`USE`, `1142` (`SQLSTATE[42000]`) on table queries; `CHECKSUM TABLE` `977068598` unchanged. Matches historical `f1_uat` evidence on `33061`/`33060` in [safety-baseline.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-uat/safety-baseline.json) (`denied_1044` on recovered DBs; `33060` auth denied `1045`). |

---

## 3. Honest Assessment of Remaining OS-Account Gap

1. **Inside `uat-jail`:** Unprivileged `bwrap` strongly enforces VFS invisibility, read-only binds, PID/IPC/UTS isolation, and network-namespace loopback/egress blockage without needing `root`.
2. **Outside `uat-jail`:** Because `uid=1000(hizal)` owns both `/home/hizal/trainingWeb` and `.runtime/f1-uat-app`, an **unconfined process executed outside `uat-jail` as `hizal`** that does not invoke a `UatPreBootstrapGuard`-protected entrypoint still possesses OS-level POSIX ownership permissions against `/home/hizal/trainingWeb`.
3. **Host `mysqld` Shared Libraries Finding:** Bundled `.runtime/new-computer-recovery/tools/mysql/bin/{mysqld,mysqladmin}` have zero missing shared library dependencies inside `uat-jail`, whereas the interactive `.runtime/new-computer-recovery/tools/mysql/bin/mysql` CLI client requires `libncurses.so.6` (`not found` via `ldd`, whereas host `/usr/lib` ships `libncursesw.so.6`). Automated UAT/verification should use `mysqld`, `mysqladmin`, and PHP `PDO` (`pdo_mysql`) inside `uat-jail` without relying on the interactive `mysql` client.
