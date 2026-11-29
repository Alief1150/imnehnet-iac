<div align="center">

<img src="docs/logo_imnehnet_banner_1.png" alt="IMNEHNET — Lab as a Service" width="540" />

# IMNEHNET — Infrastructure & Lab as a Service

**Micro-Segmented Cybersecurity Training Infrastructure**  
*Infrastructure as Code · Isolated Student Labs · Guided CTF*

[![Laravel](https://img.shields.io/badge/Laravel-Filament-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![OpenTofu](https://img.shields.io/badge/OpenTofu-Infrastructure_as_Code-FFDA18?logo=opentofu&logoColor=111827)](https://opentofu.org/)
[![Incus](https://img.shields.io/badge/Incus-System_Containers-2563EB)](https://linuxcontainers.org/incus/)
[![Ansible](https://img.shields.io/badge/Ansible-Automation-EE0000?logo=ansible&logoColor=white)](https://www.ansible.com/)
[![Btrfs](https://img.shields.io/badge/Btrfs-Copy--on--Write-0F766E)](https://btrfs.readthedocs.io/)
[![Tailscale](https://img.shields.io/badge/Tailscale-Private_Management-242424?logo=tailscale&logoColor=white)](https://tailscale.com/)

[![Project](https://img.shields.io/badge/Project-Semester_5_PBL-4158D0)](#project-background)
[![Deployment](https://img.shields.io/badge/Deployment-Operator--Verified_Stages-2E8B57)](#implementation-status)
[![Access](https://img.shields.io/badge/Access-Private_Repository-6B7280)](#security--access-policy)

**Private PBL Infrastructure Repository · Academic Research & Engineering Documentation**

[Overview](#overview) · [Architecture](#system-architecture) · [Features](#core-capabilities) · [Quick Start](#quick-start) · [Documentation](#documentation) · [Roadmap](#roadmap)

</div>

---

## Overview

**IMNEHNET** is a cybersecurity **Lab-as-a-Service (LaaS)** platform designed to deliver isolated, repeatable practical environments for students. It combines an authenticated student portal, automated container lifecycle management, and a micro-segmented attacker–victim topology.

Each guided lab consists of **two dedicated Incus containers**:

- **LAB-ATK — Attacker:** the student's controlled security-testing environment.
- **LAB-ENV — Victim:** the corresponding exercise target, reachable only through the permitted lab network path.

The management plane coordinates provisioning and teardown through **Laravel, OpenTofu, and Incus**, while Ansible handles guest configuration. The implementation targets resource-conscious deployment on a constrained physical host.

> [!IMPORTANT]
> **Documentation versus runtime state:** This repository contains infrastructure code, architecture references, runbooks, evidence, and project history. It is **not** a complete snapshot of the live Laravel production tree. Consult [verified status](docs/status.md) and the [dated handoff records](docs/chat-archive/) before assuming a feature is deployed.

## Project Background

**Official PBL research title**

> **Rancang Bangun Model IaaS Berbasis Micro-segmentation untuk Meningkatkan Keamanan dan Skalabilitas Praktikum Keamanan Siber.**

**Research focus:** making cybersecurity practicum environments more repeatable, accessible, manageable, and isolated using a lightweight IaaS/LaaS model.

The project evaluates infrastructure automation, network isolation, lifecycle reliability, and scalability. A successful functional test does not by itself establish high-concurrency capacity or comprehensive security assurance.

## Core Capabilities

| Capability | Description | Implementation context |
| :--- | :--- | :--- |
| Student Lab Portal | Authenticated lab creation, lifecycle controls, and embedded terminals | Laravel + Filament |
| Guided Web Server Breach | Six-step practical cybersecurity exercise with progress validation | Guided CTF |
| Paired Lab Provisioning | Dedicated attacker and victim environments per student | OpenTofu + Incus |
| Micro-segmentation | Permit each attacker–victim pair while restricting cross-lab traffic | Lab-specific network policy |
| Lab Lifecycle | Create, provision, stop, resume, and delete | Database-backed Laravel jobs |
| Golden Image Deployment | Reusable prepared attacker/victim images | Incus images |
| Copy-on-Write Storage | Container root disks on production Btrfs pools for new deployments | Btrfs P3 |
| Operations & Audit | Tracked architecture, decisions, changes, and operational procedures | GitHub + runbooks |
| AI-assisted Operations | Shared repository context for Hermes Agent and ChatGPT-assisted reviews | `AGENTS.md` + controlled tooling |

### Guided CTF Workflow

```text
Create Lab
    |
    v
Provision Victim + Attacker Containers
    |
    v
Configure Network Policy and Exercise
    |
    v
Open Web Terminals
    |
    v
Host Discovery -> Port Recon -> Web Recon
    |
    v
Hidden Directories -> Vulnerability Discovery -> Capture Flag
    |
    v
Complete / Stop / Resume / Delete
```

## Technology Stack

| Layer | Technology | Purpose |
| :--- | :--- | :--- |
| Physical Host | Linux Mint | Underlying server platform |
| Virtualization | KVM/QEMU, libvirt | Management and compute VM boundaries |
| Application | PHP, Laravel, Filament | Student portal, administrative workflows |
| Database & Jobs | MySQL, Laravel database queue | Persistent infrastructure records and asynchronous operations |
| IaC | OpenTofu + Incus provider | Declarative container provisioning |
| Container Runtime | Incus | System containers and remote compute planes |
| Guest Configuration | Ansible | Post-provisioning configuration |
| Storage | Btrfs | Copy-on-write root storage and reusable image deployment |
| Private Management | Tailscale | Administrative connectivity |
| Monitoring / SIEM | Prometheus, Grafana, Wazuh | Architecture components; verify deployment status separately |
| Project Coordination | GitHub, Hermes Agent | Controlled documentation and technical handoff |

## System Architecture

```text
                    IMNEHNET STUDENT PORTAL
                         Laravel / Filament
                                 |
                       Authenticated Lab API
                                 |
                     IAAS-MGMT (Control Plane)
                     +-----------------------+
                     | MySQL + Laravel Queue |
                     | OpenTofu + Ansible    |
                     | Lifecycle / Logs      |
                     +-----------------------+
                         /             \
                        /               \
            LAB-ATK (Incus)          LAB-ENV (Incus)
             Attacker Plane          Victim Plane
                   |                       |
          attacker-user-XX           victim-user-XX
                   |                       |
                   +---- Paired Policy ----+
                       Micro-segmentation

              Golden Images + Btrfs Storage Pools
```

**Security boundary:** students interact with their assigned environments through the portal and approved terminal paths. The Incus management API and infrastructure administration interfaces are not intended for direct student access.

For the architecture's exact assumptions and historical changes, read [Architecture](docs/architecture.md), [Networking](docs/networking.md), and [Decisions](docs/decisions.md).

## Repository Structure

```text
imnehnet-iac/
├── AGENTS.md               # Project rules and AI-agent context
├── README.md               # Repository overview
├── docs/                   # Architecture, status, runbooks and history
│   ├── architecture.md
│   ├── networking.md
│   ├── status.md
│   ├── decisions.md
│   ├── runbook.md
│   ├── chat-archive/       # Dated project checkpoints
│   └── logo_imnehnet_banner_1.png
├── documents/              # Curated project documents and evidence
├── tofu/                   # OpenTofu configuration
├── scripts/                # Operational and synchronization scripts
└── ...                     # Additional project tooling and configuration
```

This diagram is an overview, not a complete directory listing.

## Quick Start

> [!CAUTION]
> This is a **private infrastructure project**, not a turnkey public deployment template. Do not execute provisioning, firewall changes, or destructive IaC commands without a reviewed plan and the operator's approval.

On an already authorized IMNEHNET host with the repository checked out:

```bash
cd ~/imnehnet-iac
```

Read the governing project rules and current documentation:

```bash
cat AGENTS.md
cat docs/status.md
cat docs/runbook.md
```

For a configured Hermes environment, the repository documents the existing operator workflow:

```bash
./scripts/bootstrap-hermes.sh
hermes
```

When an authorized, reviewed repository change is ready to synchronize, follow the repository's [runbook](docs/runbook.md) and `scripts/safe-sync.sh` workflow. **Do not blindly pull or overwrite the dirty live application tree.**

## Implementation Status

The following is a **dated operator-reported acceptance snapshot**, not live telemetry. It records testing completed on **28 November 2026**.

| Milestone / Test | Reported outcome |
| :--- | :--- |
| Legacy Student Portal E2E | Provisioning, terminals, Guided CTF 6/6, Stop/Resume/Delete tested |
| Pilot Golden Image + Btrfs P3 | Student 29: READY, physical Btrfs root disks, lifecycle and cleanup tested |
| Global Btrfs P3 Selection | Enabled for new lab sessions |
| Non-pilot Global Smoke Test | Student 68, Session 122: both environments READY on Btrfs P3 |
| Global Attacker ICMP Configuration | 16 attacker instances synchronized in operator audit |
| Parallel Lab Provisioning | **Not yet implemented / accepted**; current observed worker configuration was serial |
| Scale and Full Tenant-Isolation Audit | **Further measurement and review required** |

See the [Btrfs global-rollout checkpoint](https://github.com/Alief1150/imnehnet-iac/blob/feature/ctf-btrfs-p3-staged-rollout/docs/chat-archive/2026-11-28-btrfs-p3-global-rollout-complete.md) on the feature branch, and consult the live deployment before making operational changes. The `main` branch may lag behind production-specific patches.

## Documentation

| Document | What it contains |
| :--- | :--- |
| [Project Rules](AGENTS.md) | Authority, safety constraints, and agent operating rules |
| [System Architecture](docs/architecture.md) | Topology, design intent, and layer responsibilities |
| [Networking](docs/networking.md) | Network segments and security boundaries |
| [Verified Status](docs/status.md) | Dated observations rather than deployment assumptions |
| [Operational Runbook](docs/runbook.md) | Approved health checks, synchronization, recovery |
| [Decision Log](docs/decisions.md) | Architectural decisions and changes |
| [Project Handoffs](docs/chat-archive/) | Milestones, test outcomes, known gaps and rollback notes |
| [Project Documents](documents/) | Project materials and curated evidence |

## Development & Change Management

All changes should follow the project's documented approval and verification gates:

```text
Inspect Current State
        |
        v
Review Scope / Plan / Diff
        |
        v
Isolated Development + Tests
        |
        v
Operator Approval for Live Changes
        |
        v
Controlled Deployment + Verification
        |
        v
Checkpoint / Runbook / Git Commit
```

GitHub Actions provide **validation only**. They must not silently run `tofu apply`, `tofu destroy`, deploy to the physical host, or modify production routing/firewalls.

## Roadmap

- [x] Establish infrastructure repository, project rules and runbooks.
- [x] Implement the Student Portal and paired attacker/victim lab workflow.
- [x] Complete operator-reported Guided CTF and legacy lifecycle acceptance.
- [x] Validate Golden Image/Btrfs P3 pilot and non-pilot rollout.
- [ ] Complete production acceptance of the English-only lab interface and usage counters.
- [ ] Add a durable provisioning waiting room with queue position.
- [ ] Safely enable **two concurrently provisioned labs** with isolated OpenTofu working state.
- [ ] Benchmark simultaneous students, storage pressure, and queue recovery.
- [ ] Extend independent micro-segmentation and security assessments.
- [ ] Reconcile protected production changes with reviewed source-control history.

## Security & Access Policy

> [!WARNING]
> **PRIVATE PROJECT — AUTHORIZED ACCESS ONLY**
>
> This repository is an academic engineering knowledge base for the IMNEHNET project. Access does not grant permission to administer, deploy, redistribute, or modify its infrastructure.

Never commit or share:

- API keys, passwords, authentication tokens, or private SSH keys.
- `.env` files or configuration containing secrets.
- OpenTofu state and lock files containing sensitive infrastructure information.
- Private student data, raw credentials, or unredacted logs and screenshots.

Use least privilege, explicit approvals, and verified backups for production operations. Source-control documentation is **not a substitute for an off-host backup**.

---

<div align="center">

**IMNEHNET — Learn. Explore. Secure.**

*Micro-segmented labs for practical cybersecurity education*

**Copyright © 2026 IMNEHNET Project Team.**

</div>
