---
title: Installation Guide
tags: [finex, setup, guide]
status: active
---

# Installation Guide

## Automated Setup & Verification
1. Run `scripts/setup-windows.ps1` to verify/install user-level tooling (`uv`, Python 3.12, `graphifyy`, Obsidian) and initialize workspace directories.
2. Run `scripts/verify-environment.ps1` to validate all required binaries, ports, Git repository, Obsidian vault, and Graphify output.

## PowerShell Note
If Windows PowerShell blocks `.ps1` shims (such as `npm.ps1`), invoke `npm.cmd` directly or run scripts with `powershell -ExecutionPolicy Bypass -File ...` only when approved by the user.

## Related
- [[Home]]
- [[Development Environment]]
- [[Phase 0 Checklist]]
- [[Phase 0 Installation Report]]
