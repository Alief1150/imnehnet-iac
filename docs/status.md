# Current Verified Status

Last update: 2026-12-08 (Student Dashboard V4.3.4)

This file records only facts that have been observed or explicitly confirmed. Planned architecture belongs in `architecture.md` or `networking.md`.



## 2026-12-08 - Student Dashboard V4.3.4

- Realtime local ticker and 3-second visible polling deployed; PHP and Blade validation passed.
- Browser QA PASS according to operator.
- Source: [f6c960e](https://github.com/Alief1150/imnehnet-iac/commit/f6c960e6bc718d2e99be36a896952aee16945aaf); reconstructed from successful deployment patch, live byte parity not independently checked.
- No additional migration or worker restart. Screenshot evidence remains pending.

## 2026-12-08 - Student Dashboard V4.3.3

- Separate post-completion active timer deployed; original CTF duration preserved.
- Migration and PHP syntax passed; 10/10 model regression passed (operator terminal evidence).
- Worker replacement 3473878 -> 3492394 confirmed; supervisor unchanged.
- Admin Stop/Start browser QA passed according to operator; screenshot shows 53m 10s, Active lab time after CTF, 6/6 objectives.
- Source [bfecf26](https://github.com/Alief1150/imnehnet-iac/commit/bfecf260530a4a83c0f3caa082fd57cdeb55124d) reconstructed from exact successful patch against synchronized V4.3.2; byte parity with live server not independently rechecked.
- Screenshot collection remains pending; no full portal regression claim.

## 2026-12-08 - Admin and Student timer integration

- Existing production Admin runtime job already updates LabSession after verified pair power operations.
- Admin and Student share the lifecycle lock.
- No additional production patch was required.
- Lifecycle source: [dcc3a37](https://github.com/Alief1150/imnehnet-iac/commit/dcc3a370fa1e865a9dfe0d8f73457ddf2b99dd5f).
- Source inspection and PHP syntax validation completed.
- Dedicated Admin browser lifecycle QA remains unverified.

## 2026-12-08 - Student Dashboard V4.3.2

- Persistent active lab timer deployed.
- Migration batch 23 passed.
- Initial regression 10/10 and automated QA 29/29 passed.
- Queue worker replacement and stability verified.
- Browser QA passed according to operator.
- Source snapshot: [72de1f3](https://github.com/Alief1150/imnehnet-iac/commit/72de1f391f070ee47c0e2535c44b5b1b8d32e927).
- Dashboard documentation updated; screenshots pending recapture.
- Historical timer duration may be partial or legacy.
- No OpenTofu changes included.


## 2026-12-07 — CTF/History V41.1 and production source synchronization (operator evidence)

- V40.1 migration for independent Admin/Student visibility succeeded. Backend tests: current 16, history 48, Completed+Deleted 17, Incomplete+Deleted 29, Completed+Ready 1, all four page sizes passed. No destructive test executed.
- Initial authenticated page HTTP 500 traced to compiled Blade mode 700; V40.2 ACL repair verified www-data access. V40.3, V41 Lite and V41.1 compiled affected views as www-data; syntax and health HTTP 200 passed.
- Admin context-aware Lab Status, ordinary Delete/Restore and archived-only Permanent Delete use distinct lifecycle/CTF semantics. Operator confirmed Admin UI correct; screenshot showed History 45 / Archived 3 and Completed 21. Student V41.1 dynamic filter deployed; final browser and destructive/cross-role mutation tests remain unverified.
- [Production commit 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281): all 11 exported source blobs match snapshot (9 changed, 2 already identical). 443-path inventory: 296 identical, 17 differing tracked, 130 untracked entries (129 backups/experiments and one storage-pool migration). The remaining source bytes were not exported; no blanket sync or deletion.
- [Latest handoff](chat-archive/2026-12-07-ctf-history-production-handoff.md) records details and limitations. No live container operations, database export, or server checkout mutation during GitHub synchronization.

## 2026-12-05 — Runtime inventory and environment recovery (operator evidence, WIB)

- Original inventory: 20 Running / 15 Stopped, 35 total; database still reported 14 victim members Stopped. Unconditional boot.autostart=true observed; actual daemon restart event not established.
- Recovery 14/14 student pairs: set autostart false on 28 validated members and gracefully stop unexpected running victims. Recovery script did not reset, destroy or write session/objective records.
- Timer active/enabled, Result=success, ExecMainStatus=0. Timer delay 10 seconds after completion, stale limit 45 seconds, chart poll 5 seconds, Environments table poll 4/5 seconds. PHP lint, Blade cache and /up HTTP 200 passed.
- At 01:19 WIB: 4 Running/31 Stopped. Around 01:26 WIB: 6 Running/29 Stopped/0 Other, 35 total, both planes available; DB vs Incus 34/34 matched, 0 mismatch. One unmanaged audit instance retained.
- Effective OpenTofu directory /home/iaas/imnehnet-iac/tofu, version 1.12.6, source autostart false. No global apply. Six existing instances outside recovery still true at audit, including a stopped pair; reboot untested.
- Scoped runtime source and systemd units committed to main in [750b317](https://github.com/Alief1150/imnehnet-iac/commit/750b3174b3b37f09ea7416f2e953d63fb73d4a94). Server V4.1 parity check had aborted on unrelated EnvironmentsTable differences; full byte parity not certified. No BTRFS or unrelated source changes included.
- Browser, reboot, outage, race and full suite tests remain pending. [Handoff](chat-archive/2026-12-05-runtime-inventory-handoff.md).

Earlier observations below are historical and have not all been rechecked.

## Physical host

- Hostname observed: `imnehnet`; chassis is reported as desktop.
- Mainboard/platform reported as Gigabyte Technology Co., Ltd. B85M-DS3H-A, firmware F1.
- CPU verified as Intel Core i5-4460 at 3.20 GHz: 1 socket, 4 cores, 4 threads, with a reported maximum of 3.40 GHz.
- Intel VT-x is exposed. The `kvm` and `kvm_intel` modules are loaded, and `/dev/kvm` exists.
- Installed memory is reported as 15 GiB usable RAM with 2 GiB swap.
- System storage is a 240 GB-class Crucial BX500 SSD (`223.6G` visible) with the ext4 root filesystem. At verification time, `/` had 186 GiB available.
- Two 1 TB-class HDDs (`931.5G` visible each) are mounted as ext4 at `/hdd1` and `/hdd2`; they had 854 GiB and 870 GiB available respectively at verification time.
- The wired interface uses a Realtek RTL8111/8168-family controller. Its current link was observed at 100 Mb/s full duplex, so gigabit operation has not yet been verified.
- Host OS verified as Linux Mint 22.2 x86-64 with kernel 6.14.0-29-generic.

## Connectivity

- Cloudflare WARP has successfully reported `warp=on`.
- Host was able to reach previously blocked Internet destinations after WARP was enabled.
- Tailscale is used for remote connectivity.
- Tailscale MagicDNS is planned/being configured so the host can be addressed as `imnehnet` from the tailnet.

## DBX Web on IAAS-MGMT

Verified on 2026-10-11:

- DBX Web `v0.6.40` is installed user-locally on `IAAS-MGMT` under `/home/iaas/.local/opt/dbx/v0.6.40`; the release archive matched its published SHA-256 `e8012adf12dd7766fbb9893ef08d1e146dc4adc613a15a43c4f7ae2c8a96ac57` before installation.
- The user service `dbx-web.service` is enabled and active. Its backend binary SHA-256 is `06889b53a09d7fb509a4e2df1927dc2a0ccb2330e589eb363dd186973b04c82e`.
- The service is explicitly configured with `DBX_BIND_ADDR=127.0.0.1` and listens only on `127.0.0.1:4224`. HTTP over loopback returned `200`; connection attempts to port `4224` through both `192.168.100.10` and Tailscale address `100.77.79.18` failed as intended.
- Initial password setup remains pending: `/api/auth/check` reported `setup_required=true`, and an unauthenticated connection-list request returned HTTP `401`. No MySQL credential or connection profile has been entered.
- Tailscale Serve has no active configuration, and no firewall, routing, Funnel, student-network policy, or MySQL listener was changed for this installation.
- The service data directory is `/home/iaas/.local/share/dbx` with owner-only permissions. The user systemd manager reports `Linger=no`, so automatic startup immediately after a VM reboot is not yet guaranteed until the `iaas` user logs in or lingering is explicitly approved and enabled.

## Guided CTF end-to-end smoke test

Operator-supplied portal evidence recorded on 2026-10-20 shows that the
`IMNEHNET Web Server Breach` Guided CTF completed successfully on Monday,
2026-10-19:

- The running view showed `LAB READY`, an embedded CTF terminal, and progress
  at `2/6` objectives.
- The completion view showed `6/6`, `COURSE COMPLETED`, and status
  `COMPLETED`.
- The portal displayed a start time of 2026-10-18 22:38, completion time of
  2026-10-19 14:03, and duration `15:25:03`.
- The six displayed objectives covered host discovery, port and service
  reconnaissance, web reconnaissance, hidden-directory discovery,
  vulnerability discovery, and exploit/capture flag.
- Sanitized screenshot evidence and the bounded milestone record are stored in
  `documents/evidence/guided-ctf/` and
  `docs/history/2026-10-19-guided-ctf-end-to-end-smoke-test.md`.
- This evidence verifies the documented Guided CTF flow only. It does not by
  itself verify every portal lifecycle action, micro-segmentation policy,
  Wazuh integration, multi-user behavior, performance, or scalability.
- A separate chat screenshot containing plaintext test credentials was
  intentionally excluded from the repository.

## Remote desktop

- `x11vnc` observed running against display `:0`.
- x11vnc observed listening on TCP 5901 over IPv4.
- TCP 5900 on loopback was already occupied by a QEMU process at the time of observation.
- UFW was observed inactive at that time; therefore UFW rules were not enforcing access restrictions.

## Virtualization target

Target stack is Incus management over KVM/QEMU, with OpenTofu and Ansible automation.

### PBL Kelompok 3 isolated guest

Verified on the physical host and inside the guest on 2026-10-14:

- A separate persistent libvirt VM named `PBL-KELOMPOK3` is running outside the three core VMs. It uses Ubuntu Server 24.04, 512 MiB configured RAM, one vCPU limited by a `100000` period and `50000` quota (at most 50% of one core), a 10 GiB sparse QCOW2 disk on `/hdd2`, and a 512 MiB guest swap file.
- The guest disk is `/hdd2/vm/pbl-kelompok3.qcow2`; its initial physical allocation was approximately 647 MiB. The root filesystem reported 8.7 GiB usable, 2.2 GiB used, and 6.6 GiB available after cloud initialization.
- The VM is attached only to the existing libvirt `default` NAT network. DHCP assigned `192.168.122.223/24` to MAC `52:54:00:97:40:e4`; this is an observed lease, not a static reservation.
- Cloud-init completed without reported errors. Public-key-only SSH was verified as the `pbl3` account after the scanned ED25519 host-key fingerprint matched the fingerprint emitted through the trusted libvirt console. Password SSH and root SSH are disabled. On 2026-10-14, `pbl3` was added to the standard `sudo` group through a one-time cloud-init run; no `NOPASSWD` rule was added. A local sudo password was subsequently set through the protected interactive helper and `passwd -S` reported status `P`; `sudo -n` remains rejected with `a password is required`, confirming that interactive password entry is required.
- Only the operator public key is installed; no Kelompok 3 client key has been added. No application, database, MQTT broker, public tunnel, port-forward, firewall rule, Tailscale identity, or external endpoint has been configured.
- VM autostart is disabled to preserve host headroom. With all four guests running, the physical host reported approximately 1.09 GiB `MemAvailable`; the 2 GiB host swap was fully allocated, while memory PSI remained low at the observation point. This VM should remain limited to the agreed lightweight Smart Flood workload and monitored for sustained memory pressure or swap churn.
- The seed ISO remains attached for reproducibility and contains cloud-init metadata, public-key material, and a salted local-password hash generated through the protected helper. No plaintext password or private key was placed in the guest definition or repository.

Observed on the physical host on 2026-09-19:

- QEMU 8.2.2 and libvirt/`virsh` 10.0.0 are installed.
- `libvirtd.service` is enabled and active.
- The existing libvirt VM `IAAS-MGMT` was observed running. It is not evidence of an Incus deployment and must not be placed under two management systems.
- Incus, OpenTofu and Ansible commands were not found on the physical host.
- `nftables`, OpenSSH Server, Tailscale 1.102.4, Cloudflare WARP 2026.7.1377.0 and x11vnc 0.9.16 are installed on the host. At the latest check, `tailscaled` and `warp-svc` were active while the system-level `x11vnc` unit was inactive; this does not invalidate the earlier process-level x11vnc observation above.
- `smartmontools`, `qemu-guest-agent` and `virt-manager` packages were not installed on the physical host at the latest check.
- The absence of Ansible on the physical host does not determine the state of a separate approved Ansible controller.
- Zabbix Server and Wazuh control commands were not found on the physical host; these workloads belong in the management VM in the target architecture.

The statement above reflects the 2026-09-19 host-only check. The following prototype deployment was verified directly on 2026-09-22 and supersedes the earlier unverified Incus/OpenTofu note without changing the separate target architecture:

- The libvirt VMs `IAAS-MGMT` and `LAB-ENV` were both running.
- `IAAS-MGMT` was reachable at `192.168.100.10/24`; its Ansible inventory defines `iaas-mgmt` and `lab-env`, and `ansible.builtin.ping` returned `SUCCESS` with `changed: false` for both hosts.
- `IAAS-MGMT` has Ansible Core 2.16.3, OpenTofu 1.12.6 and the Incus 6.0.0 client.
- The trusted Incus remote `lab-env` points to `https://192.168.100.20:8443`; the authenticated API reported server name `lab-env` and Incus server version 6.0.0.
- The managed bridge `incusbr0` exists on `LAB-ENV` with `10.20.0.1/24`, IPv4 NAT enabled and IPv6 disabled.
- Containers `lab-test` (`10.20.0.31`) and `lab-tofu-test` (`10.20.0.202`) were both `RUNNING` on `incusbr0`.
- The OpenTofu configuration and state both require `registry.opentofu.org/lxc/incus`; the configuration pins the provider to `~> 1.2`. State contents and credentials were not inspected or recorded.
- The observed running `lab-tofu-test` instance and provider binding corroborate the operator-confirmed OpenTofu provisioning test. Microsegmentation enforcement, portal/MySQL integration, monitoring deployment and end-to-end lifecycle behavior remain pending verification.

## Backend automation breakpoint

Verified read-only on 2026-09-25:

- On `IAAS-MGMT`, OpenTofu workspace `default` contains `incus_instance.student_lab`; non-sensitive outputs report `container_name=lab-tofu-test`, `container_ipv4=10.20.0.202`, and `container_status=Running`.
- Ansible from `IAAS-MGMT` reached `lab-env` with `SUCCESS`, `changed: false`, and `ping: pong` after the noninteractive locale was normalized to `C.UTF-8`.
- The constrained `/usr/local/sbin/imnehnet-incus` wrapper ran through `sudo -n` on `LAB-ENV` without a password prompt and listed `lab-test` (`10.20.0.31`) and `lab-tofu-test` (`10.20.0.202`) as `RUNNING`.
- `/home/iaas/projects/webportal-iaas` exists but is empty. There is no `artisan`, `composer.json`, `package.json`, `.env`, Laravel/Filament source, or deployed `/admin` application.
- PHP 8.3, PHP-FPM, Apache, MySQL and Git are available on `IAAS-MGMT`. Composer and Node.js/npm were not available in `PATH`. Apache port 80 still served the Ubuntu default page; port 3000 was Grafana.
- MySQL correctly refused an unauthenticated query as user `iaas`. No credential or MySQL option file was read to force documentation verification.

The operator-provided breakpoint evidence for 2026-09-25 records the most recent successful `student-bootstrap.yml` run as `ok=7 changed=0 unreachable=0 failed=0`, and records `imnehnet.lab_environments` row `lab-tofu-test` as `status=READY`, `runtime_status=Running`, workspace `default`, and internal IP `10.20.0.202`. Those two facts were not recreated with a mutating playbook or an unauthorized database query during this documentation pass.

The 2026-09-25 application-directory observation above was superseded by direct verification on 2026-09-26:

- `/home/iaas/projects/webportal-iaas` now contains a Laravel 13.33.0 / Filament 5.8.4 Milestone 1 control-plane implementation with role-aware pages, ownership-scoped lab reads, append-only activity behavior, versioned same-origin API routes, read-only infrastructure health providers, and a mutation adapter that returns `not_configured` without invoking OpenTofu, Incus, Ansible, or network changes.
- The remote test suite passed `42` tests with `154` assertions after Pint formatting. The Users table has a regression test for enum-cast roles after its Filament callbacks were corrected to consume `UserRole` rather than `string`. Lifecycle availability now follows actual infrastructure state, invalid actions are hidden in Filament, and stale/racing UI or API requests return a safe notification or HTTP 409 instead of an internal-server-error page. Vite 8.3.1 produced the production assets under a verified user-local Node.js 22.23.3 runtime; the system Node.js remains 18.19.1 and is incompatible with Vite 8.
- The development listener was restored on `0.0.0.0:8000`; `/` and `/admin/login` returned HTTP 200 from the physical host path. This is still a development server, not a production web-server deployment.
- Before live schema activation, a mode-`0600` compressed MySQL backup was created at `/home/iaas/projects/webportal-iaas/storage/app/backups/iaas_portal-pre-migrate-20260926-051515.sql.gz`; gzip validation passed and its SHA-256 is `1e2ff3f0be2f230dbadf0beee87e116364ffee4679f650b7f2d7b094ab50a2fa`.
- The three pending control-plane migrations completed in batch 2. A post-migration check reported zero pending migrations, 2 users, 0 labs, 0 lab operations, 0 activity logs, 0 queued jobs, and 0 failed jobs. Unique database constraints now enforce one lab per user plus unique container and external identifiers.
- The legacy `imnehnet.lab_environments` row for `lab-tofu-test` has `user_id=NULL`; it was not copied into the ownership-scoped portal `labs` table because no owner can be proven. Both `lab-test` and `lab-tofu-test` remain observed as running through the read-only Incus provider.
- An unprivileged database-queue worker was started alongside the existing development server. This is not a persistent production service, and the mutation provider remains intentionally fail-closed with `not_configured`, so queued lifecycle requests cannot mutate Incus, OpenTofu, Ansible, or networking.
- The Prometheus health validator was corrected under a RED-GREEN regression test to accept the observed standard response `Prometheus Server is Healthy.`. Fresh portal health results were Incus, MySQL, Prometheus, Grafana, and Blackbox `healthy`; automation `degraded` because its tools are available while live mutation remains disabled; and Wazuh `not_connected`.

Verified again on 2026-10-01 after an `IAAS-MGMT` reboot:

- The Laravel source tree, application key, compiled frontend assets, database migrations, and queue worker were present and healthy, but the manually started development web process had not returned after boot.
- The unprivileged `php artisan serve --host=0.0.0.0 --port=8000` process was restored from the canonical `/home/iaas/projects/webportal-iaas` tree. `/` and `/up` returned HTTP 200 through both `192.168.100.10:8000` and the VM's Tailscale address `100.77.79.18:8000`.
- The development listener remains nonpersistent. Apache port 80 still serves the Ubuntu default page; no Apache, firewall, routing, or Tailscale configuration was changed.

Verified again on 2026-10-21 during a full host and guest health check:

- All four libvirt guests (`IAAS-MGMT`, `LAB-ENV`, `LAB-ATK`, and `PBL-KELOMPOK3`) were running. Their expected LAN addresses responded to ICMP and TCP/22, all three libvirt networks were active with autostart enabled, and `virsh domblkerror` reported no block errors for every guest.
- Host SSH, Tailscale, WARP, and libvirt were active. Internet connectivity returned HTTP 204. The root filesystem had 178 GiB available, but host swap was effectively full and current I/O PSI was elevated. The current boot log records six QEMU OOM kills between 2026-10-15 and 2026-10-18, so the host remains capacity-constrained even though all guests were operational at verification time.
- `LAB-ENV` was healthy through the approved Ansible path with no failed systemd units. All 12 listed Incus containers were `RUNNING`; a harmless `incus exec` succeeded in every container and confirmed its expected `eth0` IPv4 address.
- `PBL-KELOMPOK3` was reachable with its pinned host key and expected `pbl3` identity, had no failed systemd units, and retained approximately 5.5 GiB free on `/`. `LAB-ATK` was reachable on its LAN address and online in Tailscale, but guest-internal health remained unverified because no documented SSH account/key tuple was available from the physical host.
- The nonpersistent Laravel development listener on `IAAS-MGMT` had not returned after the VM reboot. It was restored as the unprivileged `iaas` user. A separate HTTP 500 on `/up` was traced to `storage/framework/views` being owned by `www-data:www-data` with mode `0755`; the directory was preserved as `storage/framework/views.pre-repair-20261021-115906` and recreated as `iaas:www-data` mode `2775` (setgid inherited from its parent). Fresh checks returned HTTP 200 for `/`, `/up`, and `/admin/login`; Grafana, Prometheus, and Blackbox health endpoints also returned HTTP 200. No firewall, routing, Tailscale, Apache, VM definition, or database change was made.

This remains a single-environment proof of concept. Multi-user OpenTofu state strategy, Wazuh integration, web terminal, persistent production web/queue serving, live lifecycle mutation, and end-to-end micro-segmentation enforcement remain pending.

## Distributed infrastructure audit

Verified on 2026-09-23/24 WIB:

- `auditd`, a node-local SSH session hook, JSON-capable reporter, audit rules, and a narrow reporter-only sudoers rule are deployed on `IAAS-MGMT` and `LAB-ENV`; SSH remained active and was reloaded rather than restarted.
- Fresh physical-host logins were attributed by key fingerprint as `Hermes / server-imnehnet` on both VMs. A fresh controller login to `LAB-ENV` was attributed as `Ansible / iaas-mgmt`.
- The observed management paths use LAN sources `192.168.100.1` and `192.168.100.10`; therefore their Tailscale machine and tailnet-user fields correctly remain unknown rather than being inferred.
- The physical-host reporter retains its original compact output and now also supports `--json` with node, actor, source IP, fingerprint, Tailscale identity, Linux user, action, and target fields.
- User-level aggregator `~/.local/bin/imnehnet-audit-report-all` pulls all three reporters in parallel using a dedicated verified `known_hosts` file, applies a default 12-second end-to-end timeout per node, normalizes timestamps to `Asia/Jakarta`, emits `NOACTIVITY` for a reachable node with no event, and emits `ERROR` rather than waiting indefinitely for an unresponsive node.
- End-to-end aggregation returned all three nodes with zero transport/report errors and zero missing required fields. The actor map and private collector identity remain outside version control; only the public-key fingerprints are used on target nodes.
- `LAB-ENV` had an empty Tailscale APT keyring that blocked package installation. It was backed up and replaced with the official 2288-byte keyring, SHA-256 `3e03dacf222698c60b8e2f990b809ca1b3e104de127767864284e6c228f1fb39`, fingerprint `2596A99EAAB33821893C0A79458CA832957F5868`; signed APT metadata refresh then succeeded.
- Tailscale on `LAB-ENV` is installed through Snap and remained online at `100.111.217.109`; absence of a `tailscaled.service` system unit is expected for this installation method.

## Hermes integration

Verified on 2026-09-19:

- User plugin `imnehnet-welcome` version `1.1.0` is installed and enabled in the active default Hermes profile.
- Plugin doctor passed runtime discovery, manifest parsing, import, and registration with zero tools and two observer hooks: `pre_llm_call` and `post_llm_call`.
- The Telegram welcome policy is once per authorized user for each daily period beginning at 05:00 WIB.
- Every greeting includes up to five latest Git commits; shared repository updates are visible to every authorized user without exposing private session content.
- Update content is bounded to Git commit metadata; it is not presented as live infrastructure status.
- Cron job `IMNEHNET daily welcome 05:00 WIB` is scheduled at `0 5 * * *` for all registered Telegram DM routes; four existing DM routes were synchronized on 2026-09-20.
- No-agent job `Sync IMNEHNET Telegram DM targets` runs at `55 4 * * *` to refresh the target list from the Hermes routing database before each briefing. Groups and topics are excluded.
- The gateway remained active after a non-disruptive systemd reload.

Verified on 2026-09-21:

- Third-party plugin `obra/superpowers` version `6.4.1` is installed and enabled in the active default Hermes profile, pinned to upstream commit `5bf4e78011075bcfc0dc295f0724994cd123ee71`.
- Upstream Hermes tests passed `19/19`; Hermes manifest validation and plugin doctor passed with zero tools and one `pre_llm_call` hook. A fresh one-shot Hermes session successfully loaded `superpowers:verification-before-completion` through `skill_view`.
- Local hardening prevents the systematic-debugging example from printing the value of `IDENTITY` and disables optional visual-companion telemetry. These local changes must be reviewed and reapplied after any upstream update.
- The plugin was not granted built-in tool override capability. Project `AGENTS.md`, explicit operator approval gates, credential rules, and live-infrastructure safety policy remain authoritative over plugin workflows.

Also verified on 2026-09-21:

- Nineteen core security-review skills from `google/mantis` are installed under `~/.hermes/skills/security/` in the active default Hermes profile. The audited source is upstream commit `6f523a39ccb535b4f5411310f31e872fab954e07`; the repository had no release or tag at verification time.
- The installed set excludes `mantis-configure`, `mantis-launch`, and the Python ADK/reference harness. No Mantis installer, cloud setup, container, reproducer, patcher, or generated code was executed during installation.
- Hash comparison against the audited checkout found 19/19 expected skill directories with zero missing, mismatched, or extra files. Hermes security scanning returned `SAFE` for all 19 installed skills.
- A fresh one-shot Hermes session successfully loaded `mantis-threat-model` through `skill_view` and returned `MANTIS_RUNTIME_OK`.
- Mantis is a defensive source-code security-review workflow. Its reproduction and patch stages can execute untrusted code or modify a repository when explicitly invoked; they require isolation, review, and the normal IMNEHNET approval and credential safeguards.

Also verified on 2026-09-21:

- Third-party static skill `Agents365-ai/drawio-skill` version `3.4.0` is installed and enabled under `~/.hermes/skills/creative/drawio-skill/`, based on release commit `7aa92f73819766eb914fffac66762cf2adb5d828`.
- The upstream test suite passed `218` tests with `7` optional tests skipped. The installed package's 79 tracked files match the audited release checkout.
- Hermes scanning reports `CAUTION`, not `SAFE`, because the skill contains reviewed subprocess wrappers, optional dependency guidance, live-infrastructure import recipes, a large compressed shape index, and an optional MCP server. The operator explicitly approved installation after disclosure.
- No MCP server was registered, no system dependency was installed, no live infrastructure was queried, and no icon CDN was contacted during installation. Python-only Diagram IR generation is available; native export and automatic Graphviz layout remain unavailable because `drawio` and `dot` are not installed.
- A smoke test built a two-node `.drawio` artifact and validation returned zero errors and zero warnings. A fresh Hermes session loaded `drawio-skill` and returned `DRAWIO_SKILL_RUNTIME_OK`.

Also verified on 2026-09-21:

- Static skill `delegate-setup` version `0.5.0` from `amElnagdy/delegate-skills` is installed and enabled under `~/.hermes/skills/autonomous-ai-agents/delegate-setup/`, based on upstream commit `6826b363085dcc80875372315fe7d208c4bf733f`.
- Hermes scanning returned `SAFE`; all four upstream CI-equivalent gates completed successfully, including the full relay smoke suite. The installed package's 7 tracked files match the audited checkout with zero missing, mismatched, or extra files.
- Discovery found zero installed implementer CLIs and 17 missing CLIs. Therefore none of the 17 `*-delegate` relay skills were installed; this avoids inactive triggers and write-capable or unsandboxed relay modes that currently cannot execute.
- No global or project delegation config exists, no lane was written, and no coding task was dispatched. A fresh Hermes session loaded the skill and returned `DELEGATE_SETUP_RUNTIME_OK`.
- Hermes's native `delegate_task` and the existing dedicated coding-agent skills remain the active delegation mechanisms. Installing a future relay requires its implementer CLI, separate source/runtime review, authentication outside chat, and explicit approval for its write/sandbox posture.

Also verified on 2026-09-21:

- Third-party static skill `conorbronsdon/avoid-ai-writing` version `3.35.0` is installed and enabled under `~/.hermes/skills/creative/avoid-ai-writing/`, pinned to release commit `fc979c6489ec0ac81a77236782ba496da81b24cb` under the MIT license.
- Only the 12-file standalone skill package was installed. No MCP server, npm package, Git hook, external model, credential, telemetry, or network-enabled corpus/evaluation utility was installed or configured.
- All 20 upstream test groups passed. Recursive SHA-256 comparison found all 12 installed files identical to the reviewed release package, with zero missing, extra, or mismatched files.
- A detector smoke test returned score `36`, label `Moderate AI signals`, and 9 findings across five categories. The preservation validator correctly rejected removal of protected inline code, and a fresh Hermes session completed detect mode with `AVOID_AI_WRITING_RUNTIME_OK`.
- Hermes's deep-audit command cannot assign a scanner verdict to manually installed local skills because they are not hub-managed. Manual static review found no credential access, network call, subprocess invocation, installer, telemetry, symlink, or executable file in the installed package.
- The skill is a writing-quality aid, not proof of AI authorship. It overlaps with the built-in `humanizer`; prefer `avoid-ai-writing` when source fidelity, detect-only operation, protected-content handling, or deterministic preservation checks are required.

## Project document database

Verified on 2026-09-21:

- Proposal PDF `documents/proposals/2026-kelompok-5-proposal-pbl-imnehnet.pdf` is stored locally and catalogued in `documents/index.json`.
- The PDF has 20 pages, size 825395 bytes, and SHA-256 `8922074ca418d818b0493d60ad33f11a8d5283961884fb0974d6be37ca9d6e27`.
- The proposal is classified as a reference document, not as proof of deployment or an automatic replacement for the authoritative architecture and decision records.
- Final source archive `documents/proposals/2026-09-21-kelompok-5-proposal-final.zip` is stored intact and catalogued; it contains one PDF and one DOCX, with no encrypted entries, path traversal, or symlinks detected.
- Sanitized audit setup reference `documents/audit/2026-imnehnet-hermes-audit-log-final-setup.pdf` is stored locally and catalogued. It contains placeholders rather than actual identity mappings and is not a raw audit log.

Verified on 2026-09-22:

- Editable presentation `documents/presentations/2026-kelompok-5-pbl-imnehnet-implementasi-terkini.pptx` is stored and catalogued as the current PBL deliverable. It contains 14 slides, has SHA-256 `7413b73e4ce0be856695fd27d4baf9035214eb3ea382d2baf5a84d4c99eb345e`, and distinguishes the verified prototype status from pending implementation work.

Verified on 2026-09-25:

- The backend automation breakpoint is archived in Markdown and PDF under `documents/handoffs/`, with a separate compact Hermes context note.
- The handoff is a sanitized implementation snapshot. It does not contain passwords, private keys, `.env`, OpenTofu state contents, raw audit logs, or runtime identity mappings.

Verified on 2026-10-12:

- The signed approval sheet and PBL activity logbook are archived intact at `documents/administrative/2026-10-12-lembar-pengesahan-dan-logbook-imnehnet-kelompok-5.pdf` and catalogued in `documents/index.json`.
- The PDF has 6 A4 pages, size 13178091 bytes, and SHA-256 `d9076a43f126ad1260863bf1c358d99d953d89b3a51f9675d92f8ff45cb7e5fc`. It is an administrative/activity record, not evidence of runtime deployment, and the repository must remain private because the signed source contains personal and signature-audit metadata.

Verified on 2026-11-11:

- The 14-page November testing plan is archived intact at `documents/testing/2026-11-11-kelompok-5-rencana-pengujian-imnehnet-november-2026.pdf` and catalogued in `documents/index.json`.
- The PDF is 122588 bytes with SHA-256 `e86dc459b1d05cb775eca089315ef3ae438d057f632924dd36b4f76205b79a4d`. It defines planned P1–P7 and UAT procedures, sequencing, safety gates, evidence handling, and target metrics; none of those targets or PASS/FAIL outcomes are recorded as runtime results merely by archiving the plan.

Verified on 2026-11-18:

- A byte-distinct 14-page revision of the November testing plan is archived at `documents/testing/2026-11-18-kelompok-5-rencana-pengujian-imnehnet-november-2026-byte-revision.pdf`. It is 96735 bytes with SHA-256 `b2ab7d502a40764bf371a63b691058298f4db8f4f98bd392f5973eaf5e26623d`; normalized extracted text is identical to the 11 November archive, so both byte versions are preserved without presenting either as new runtime evidence.
- The operator-supplied 1280x853 calendar infographic is archived at `documents/testing/2026-11-18-imnehnet-kalender-pengujian-november-2026.jpg`, size 212565 bytes, SHA-256 `71726b519e34f934461f33d614029ae2986d22b9bff67cca618340666ad8e6f2`. It records the planned November schedule, PIC assignments, UAT target, and reporting period; these remain planning targets rather than execution results.
