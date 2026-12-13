# IMNEHNET — Student Portal serial waiting room and Btrfs verification (2026-11-29)

## Status
Operator-confirmed production acceptance: waiting room for one queued student was displayed and both consecutive student lab sessions became READY. All four associated containers RUNNING and physical Btrfs P3 root disks confirmed. Parallel provisioning with two workers is NOT deployed.

## Delivered production UI changes
- Targeted English UI and statistics patch, followed by compact Web Server Breach course-card metadata (~15 min manual duration estimate, allocated, online, objectives, Beginner difficulty dots). UI screenshot confirmed rendered.
- Serial FIFO waiting room: queued session status CREATING and provisioning status PROVISIONING, 5-second view polling. --check and --apply PASS. PHP syntax and Blade compilation PASS. Target source files readable to www-data.
- Private backups remain on IAAS-MGMT: waiting-room-serial-20261129T054621Z and course-meta-v3-20261129T061758Z. Do not commit private backup content.
- HTTP 500 from BladeCompiler.php touch(): Utime failed: Operation not permitted after running view:cache as iaas. Cleared compiled views and rebuilt as www-data with www-data owned writable compiled-view directory. Operator confirmed portal restored. Compile cached views using web-service identity on subsequent deployments.

## Serial FIFO E2E
- Initial queue: pending 0, reserved 0, no CREATING/PROVISIONING/CONFIGURING sessions; exactly one php artisan queue:work process.
- Kaneki user 29, session 123: READY, attacker-user-29 and victim-user-29 RUNNING; manual stopwatch 1:39.14.
- ALIEF-INT1 user 68, session 124: screenshot of Provisioning Queue Position #1 with 1 Labs Provisioning and 0 Requests Ahead of You; subsequently READY, attacker-user-68 and victim-user-68 RUNNING; manual stopwatch 2:24.16.
- Both session records READY, attacker/victim environment images imnehnet-gi-attacker-p3 and imnehnet-gi-victim-v1 respectively, DB pool imnehnet-btrfs-prod, DB runtime Running.
- Physical incus config show --expanded on all four container instances confirmed root disk path /, pool imnehnet-btrfs-prod, type disk.
- The stopwatch measurements are elapsed user-observed time and include unknown queue wait, so cannot isolate OpenTofu or storage speed.
- Refresh-persistence and failure recovery of the waiting room were not separately demonstrated in this run.

## Caveats / next work
- UI previously showed 19 allocated / 0 online; online count based on database snapshot is not yet independently reconciled with actual Incus RUNNING state. Investigate before claiming precise online occupancy.
- OpenTofu still uses shared working directory and single exclusive lock with 300-second wait. One queue worker remains active. DO NOT start a second worker or claim two simultaneous provisioning labs are supported.
- Two parallel lab slots need isolated OpenTofu state and working directories, atomic admission and lifecycle protection, and race/rollback testing.
- Preserve existing student labs, do not destroy session 123 or 124 automatically. Keep production environment variables and database dumps off GitHub.
- This is a documentation checkpoint only. Live Laravel production contains local modifications and was not wholesale synchronized to GitHub.