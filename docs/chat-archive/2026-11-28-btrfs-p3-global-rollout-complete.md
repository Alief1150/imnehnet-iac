# IMNEHNET — Btrfs P3 global rollout checkpoint (operator-verified, 2026-11-28)

## Scope and status

- **Milestone 6**: production Laravel selective patch and additive `storage_pool` migration completed. Targeted regression: **13 tests / 65 assertions PASS**. This is **not** a claim that the entire Laravel test suite passed.
- **Milestone 7**: legacy Student Portal end-to-end flow passed on Kaneki (UID 29), session **120**: create -> provisioning READY -> web terminals -> own-victim HTTP/ICMP -> guided CTF **6/6 objectives completed** -> Stop -> Resume -> Delete. Session 120 ended **DELETED**, environment IDs 259/260 absent, both containers absent, queue empty.
- **Milestone 8 pilot**: UID 29 session **121**, environment IDs **261 (victim)** and **262 (attacker)**: Btrfs P3 provisioning to READY, both web terminals/ICMP functional, physical Incus root disks on `imnehnet-btrfs-prod`, Stop/Resume and Delete succeeded. Session 121 ended **DELETED**, both containers absent, queue empty.
- **Milestone 8 global**: `IMNEHNET_CTF_BTRFS_ROLLOUT_ENABLED=true`, Laravel config cached and verified ON. **Non-pilot UID 68** session **122**, environment IDs **263 (victim)** and **264 (attacker)**: both READY, both containers RUNNING, image and storage selections correct, physical root disk Btrfs on both remotes, queue pending/reserved 0/0. This is affirmative proof of global routing for a non-pilot account.
- No claim yet of high-concurrency/load validation, exhaustive cross-tenant firewall audit, or web terminal/CTF completion on session 122. **Session 122 was left RUNNING** at last observation; preserve it, do not delete it from automation.

## Infrastructure / selected images

- LAB-ATK pool `imnehnet-btrfs-prod` (driver `btrfs`), attacker image alias `imnehnet-gi-attacker-p3` (fingerprint starts `62c78b24fd0d`).
- LAB-ENV pool `imnehnet-btrfs-prod` (driver `btrfs`), victim image alias `imnehnet-gi-victim-v1` (fingerprint starts `8b12db08acbe`).
- Each Btrfs pool was reported as 64 GiB, with ~667.70 MiB LAB-ATK and ~680.23 MiB LAB-ENV used **during** the pilot, not an upper bound on concurrency or a present-day capacity measurement.
- Production source: `/home/iaas/projects/webportal-iaas`; production IaC: `/home/iaas/imnehnet-iac`. Two remotes `lab-atk:` and `lab-env:`. Laravel worker `queue:work --queue=default --tries=1`; globally active at last observation.

## Production changes (not source snapshot)

- Initial deployment: selective 5-file Laravel patch, additive migration `2026_11_26_000001_add_storage_pool_to_lab_environments`; private DB backups under `/home/iaas/imnehnet-backups/p3-20261128T142923Z`.
- Initial deployment triggered `Permission denied` for several PHP files. Operator repaired ordinary Laravel PHP file modes to `644`; Student Portal HTTP 500 disappeared. **Check `www-data` read access after future deployments.**
- Legacy stuck session 119 (UID 65) was verified `DELETED` following recovery; prior stale `PROVISIONING` state and empty queue had been observed. Never retry all failed jobs indiscriminately.
- Pilot gating patch added `ctf_btrfs_pilot_user_ids` configuration and user-ID allowlist for UID 29 while global flag remained OFF. Backup: `/home/iaas/imnehnet-backups/p3-pilot-20261128T164922Z`. Patch was applied **directly to dirty production Laravel tree**, not wholesale synchronized from this GitHub repository. Do not treat this repository as a complete production source backup.
- Global activation only changed the rollout flag and refreshed Laravel config cache. Backup: `/home/iaas/imnehnet-backups/btrfs-global-20261128T170528Z`. Verified: global ON, pool `imnehnet-btrfs-prod`, attacker image `imnehnet-gi-attacker-p3`, victim image `imnehnet-gi-victim-v1`.
- Selection is persisted on the environment record **at session creation**. Existing legacy sessions do not migrate their storage pool automatically.

## ICMP web-terminal fix

- Web terminal had `NoNewPrivs=1` and seccomp; user `student` (GID 1000) could not run `ping` despite binary file capability. The same `ping` worked via `incus exec` due to different execution context.
- `net.ipv4.ping_group_range=1000 1000` allows GID 1000 to send ICMP Echo without lifting `NoNewPrivs` or seccomp.
- Applied `linux.sysctl.net.ipv4.ping_group_range=1000 1000` to LAB-ATK `default` profile and **all 16 extant `attacker-user-*`** instances (16 PASS / 0 FAIL), including live runtime adjustment for RUNNING instances and persistent instance configuration for STOPPED instances. The audit Golden Image instance was excluded.
- New attacker containers using LAB-ATK default profile inherit the setting. Kaneki pilot proved web-terminal ping success, including after Stop/Resume.

## Acceptance details / caveats

- UID 29 own victim `10.20.0.104` returned HTTP 200. Cross-tenant attempt to `10.20.0.108` timed out; **consistent with DENY but not a full proof of firewall policy**. Firewall rules, target-service reachability, and broader tenant isolation still deserve separate audit.
- Legacy session 120 completion `started_at=2026-11-28 14:58:55`, `completed_at=2026-11-28 15:40:53`, duration 2518 seconds (41:58). It measures session elapsed time from creation including provisioning, **not necessarily active CTF time**.
- Session 121 Btrfs pre-delete physical pools on both containers were confirmed using `incus config show --expanded`; later both containers were absent, session DELETED, queue drained. A custom-volume name grep was empty; it is not a complete state-backend audit.
- Session 122 non-pilot result: `SESSION=122 USER=68 STATUS=READY`; `ENV=263 NAME=victim-user-68 POOL=imnehnet-btrfs-prod IMAGE=imnehnet-gi-victim-v1 STATUS=READY`; `ENV=264 NAME=attacker-user-68 POOL=imnehnet-btrfs-prod IMAGE=imnehnet-gi-attacker-p3 STATUS=READY`; both physical Incus root disks on `imnehnet-btrfs-prod`; queue pending/delayed/reserved 0.
- Existing server I/O pressure was noted during deployment. Monitor storage growth, concurrency, and worker/job health before assuming production-scale capacity.

## Operational precautions and remaining work

1. Preserve production's dirty Laravel (~72 tracked modifications at prior snapshot) and IaC changes. Avoid `git reset`, wholesale merging, unreviewed `tofu apply/destroy`, and modifications to active student labs.
2. Verify no persistent OpenTofu resources remain for deleted pilot sessions using actual per-environment workspace mapping; never remove state files on the basis of name grep alone.
3. For further rollout monitoring, check new non-pilot READY sessions, failed jobs, queue backlog, Btrfs free space on both remotes, and absence of HTTP 500/permission regressions.
4. Keep private backups and `.env` **off GitHub**. To roll back selection for **future** sessions, change `IMNEHNET_CTF_BTRFS_ROLLOUT_ENABLED=false` and refresh Laravel config cache using approved maintenance procedure; already-created Btrfs sessions retain persisted pool/image selection.
5. The feature branch is a documentation/development checkpoint; **do not equate a committed checkpoint with a complete Git sync of live Laravel production**.
