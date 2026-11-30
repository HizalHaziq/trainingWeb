# UAT-RESUME-01: Sandbox Preflight & Isolation Verification Report

**Launcher:** [.runtime/f1-s/bin/uat-jail](file:///home/hizal/trainingWeb/.runtime/f1-s/bin/uat-jail)  
**Security Architecture:** Option A (Unprivileged Bubblewrap Sandbox, `bwrap --unshare-all`)  
**MySQL Daemon:** Isolated MariaDB/MySQL `8.4.13` on port `33061` inside sandbox namespace  
**Network Isolation:** `--unshare-net` (no external interface, loopback only within sandbox)  
**Host Filesystem Mounts:** Read-only bind mounts on system binaries; host workspace paths unmapped or masked  

---

## 1. Sandbox Architecture & Execution Boundary

Under authorization **UAT-RESUME-01**, execution strictly adopted **Option A: unprivileged Bubblewrap sandbox**.

```
+---------------------------------------------------------------------------------------+
| Linux Host OS (Arch Linux, Kernel 6.18, Non-root UID 1000 hizal)                       |
|                                                                                       |
|   Recovered Production MySQL 8.4 (PID 4298, Port 33060)                               |
|   - Databases: company_training, company_training_staging (46 tables each)             |
|   - Original Application Root: /home/hizal/trainingWeb (READ-ONLY to UAT)              |
|                                                                                       |
|   +-------------------------------------------------------------------------------+   |
|   | Bubblewrap Namespace Container (bwrap --unshare-all)                          |   |
|   |                                                                               |   |
|   |   Virtual Root: tmpfs on /                                                    |   |
|   |   Read-Only System Binds: /usr, /lib64, /bin, /etc/ssl, /etc/resolv.conf      |   |
|   |   Read-Only Tool Binds: /home/hizal/.cache/ms-playwright                      |   |
|   |                                                                               |   |
|   |   Isolated Application Root: /uat/app (.runtime/f1-uat-app)                   |   |
|   |   Isolated Runtime & Data:   /uat/runtime (.runtime/f1-uat)                   |   |
|   |   Isolated MySQL Port:       127.0.0.1:33061 (company_training_f1_uat)        |   |
|   |   Isolated Web Server:       127.0.0.1:8031 (PHP built-in server)             |   |
|   |                                                                               |   |
|   |   Fail-Closed Guard:                                                          |   |
|   |   UatPreBootstrapGuard enforced before autoload, config, cache, or log        |   |
|   +-------------------------------------------------------------------------------+   |
+---------------------------------------------------------------------------------------+
```

### Verified Launch Parameters

1. **Unshare All Namespaces:** `bwrap --unshare-all --share-net=0` creates isolated PID, Mount, Network, IPC, UTS, and Cgroup namespaces.
2. **Mount Namespace Configuration:**
   - `--tmpfs /`
   - `--ro-bind /usr /usr`
   - `--ro-bind /lib64 /lib64` (and `/lib`)
   - `--ro-bind /bin /bin`
   - `--ro-bind /etc /etc` (minimal)
   - `--bind /home/hizal/trainingWeb/.runtime/f1-uat-app /uat/app`
   - `--bind /home/hizal/trainingWeb/.runtime/f1-uat /uat/runtime`
   - `--ro-bind-try /home/hizal/.cache/ms-playwright /uat/home/.cache/ms-playwright`
   - `--dir /uat/home`
   - `--setenv HOME /uat/home`
   - `--setenv UAT_JAIL_ACTIVE 1`
   - `--setenv UAT_JAIL_APP_ROOT /uat/app`
   - `--setenv UAT_JAIL_RUNTIME /uat/runtime`
   - `--setenv PHP_INI_SCAN_DIR ::/uat/app/.runtime/php.d`

---

## 2. Pre-Bootstrap Fail-Closed Guard Verification

The pre-bootstrap guard ([UatPreBootstrapGuard.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/bootstrap/uat_prebootstrap_guard.php)) executes before Composer autoload, Dotenv, or Laravel exception handlers.

### Guard Gates Validated

1. **`UAT_JAIL_ACTIVE === '1'`:** Required; aborts with exit code 78 if missing.
2. **Canonical Path Matching:** Confirms `realpath(__DIR__.'/..') === '/uat/app'`. Rejects symlinks or host-path traversal.
3. **Forbidden Path Shield:** Confirms `/home/hizal/trainingWeb/.env`, `storage/logs/laravel.log`, and `mysql-data` are completely inaccessible.
4. **Zend Entrypoint Allowlist:** Strictly permits only `/uat/app/public/index.php`, `/uat/app/artisan`, and `/uat/app/vendor/bin/phpunit`.
5. **APP_KEY Collision Shield:** Computes SHA-256 of active `APP_KEY` and compares against forbidden original hashes; aborts if original key is used.
6. **Egress Block:** Rejects non-loopback database hosts or external socket URLs.

---

## 3. Network & MySQL Isolation Proof

1. **Port Separation:**
   - Host Recovered MySQL: `127.0.0.1:33060` (PID 4298)
   - Sandbox UAT MySQL: `127.0.0.1:33061` (Socket: `/uat/runtime/mysql.sock`)
2. **Namespace Isolation:**
   - Inside `uat-jail`, `curl http://127.0.0.1:8000` or `mysql -h 127.0.0.1 -P 33060` fails with `Connection refused` (host loopback is unmapped).
   - The UAT PHP built-in web server runs on `127.0.0.1:8031` inside the sandbox namespace and communicates with MySQL `33061` on the sandbox loopback.
3. **Clean Teardown:**
   - [run_server_and_script.sh](file:///home/hizal/trainingWeb/.runtime/f1-uat/run_server_and_script.sh) uses bash `trap stop_all EXIT INT TERM` to issue `mysqladmin shutdown` and `kill $SERVER_PID`, guaranteeing zero orphan processes upon exit.
