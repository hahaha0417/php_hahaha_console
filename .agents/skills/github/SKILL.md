---
name: github
description: Use PHP and GitHub CLI to inspect and manage GitHub repositories, issues, pull requests, releases, and workflow runs.
---

# GitHub with PHP

Use PHP 7.4+ to run `scripts/github.php` from this skill, with GitHub CLI (`gh`) installed and authenticated. Run `php <skill-path>/scripts/github.php help` to see the supported commands. The wrapper passes arguments directly to `gh` without a shell and returns its exit status. Check command output and exit status before reporting success.

Identify the intended GitHub repository from the user's request or the local Git remote. For commands that support it, select a repository explicitly with `--repo OWNER/REPO` or `--repo HOST/OWNER/REPO`. If the target is ambiguous, ask. `repo view OWNER/REPO` and `repo clone OWNER/REPO DESTINATION` accept a repository argument instead. Use `gh auth status` through the wrapper to check login without exposing credentials. If login is needed, let the user authenticate securely through `gh auth login`; never ask for tokens in chat or put them in command arguments or repository URLs.

Supported read operations include repository view/list, issue list/view, pull request list/view/diff/checks, release list/view, workflow list/view and run list/view. Arguments after the command are passed to GitHub CLI as-is, including `--json`, filters and `--repo` where supported.

For requested changes the wrapper also supports repository clone, issue create/close/reopen, pull request create/checkout/merge/close/reopen, and workflow run/rerun. Inspect the target and existing state first; only modify or send content within the user's authorization. A request to create or merge a pull request authorizes that action; do not merge or trigger workflows merely because they are available. Confirm target, branch and merge method from context, preserve unrelated changes, and report the resulting URL or outcome. Stop on conflicts or permission failures and explain what is needed. Do not bypass protection rules or expose credentials.
