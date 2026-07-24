# Scripts

Utility scripts for deployment, ops, and local development.

| Folder / file | Purpose |
|---------------|---------|
| `cron/` | Server cron jobs (e.g. WhatJobs import) |
| `git/` | Git hooks and environment checks |
| `deploy-*.cmd` | Windows deploy helpers for specific features |
| `*.sh` / `*.php` | VPS setup, Cloudflare, n8n, AI stack |

**Cron example (production):** copy `cron/whatjobs-cron.sh` to the server private directory and schedule hourly.

**Environment check:**

```bash
# Windows
scripts\git\check-environment.bat

# Linux/Mac
./scripts/git/check-environment.sh
```
