---
name: gitlab
description: Use PHP and GitLab CLI to inspect and manage GitLab projects, issues, merge requests, releases, and CI pipelines.
---

# GitLab with PHP

Use PHP 7.4+ to run `scripts/gitlab.php` from this skill, with GitLab CLI (`glab`) installed and authenticated. Run `php <skill-path>/scripts/gitlab.php help` for supported commands. The wrapper passes arguments directly to `glab` without a shell and returns its exit status. Check output and exit status before reporting success.

Identify the intended GitLab instance and project from the user's request or local Git remote. Many commands accept `--repo GROUP/PROJECT`, `--repo GROUP/SUBGROUP/PROJECT`, or a full project URL; `repo view` and `repo clone` take a project argument. Verify command-specific options when needed. If the target or instance is ambiguous, ask. Check authentication with `auth status`; for login, let the user use `glab auth login` securely, including the hostname for a self-managed instance. Never ask for tokens in chat or place credentials in command arguments or URLs.

Use repo view/list, issue list/view, merge request list/view/diff, release list/view and CI list/status/get for inspection. The wrapper passes native `glab` options through. `ci view` is interactive and can run, retry, or cancel jobs; treat its controls accordingly.

For authorized changes the wrapper supports clone, issue create/close/reopen, merge request create/checkout/merge/close/reopen, and CI run/retry. Inspect the target and existing state first and only perform actions the user authorized. Before merge or pipeline execution, verify project, branch and intended action. Preserve unrelated local changes and stop on conflicts or permission failures. Report the resulting URL or outcome. Do not bypass protection rules or disclose credentials.
