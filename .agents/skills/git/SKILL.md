---
name: git
description: Use PHP to inspect and operate a specified Git repository, including history, clone, checkout, revert, commit, pull, push, fetch, branch, and merge.
---

# Git with PHP

Use the PHP CLI wrapper at `scripts/git.php` with PHP 7.4 or later and a Git executable available on PATH. Run `php <skill-path>/scripts/git.php help` for usage. It passes arguments directly to Git, without a shell, and returns Git's exit status. Check the output and exit status before reporting success.

Specify the local repository with `--repo PATH` before the command. Verify the target with `status` and `rev-parse --show-toplevel`; inspect `remote -v` when a remote matters. For a new repository, use `clone URL DESTINATION` without `--repo`. Honor the user's selected repository, branch, remote, and paths; ask when a necessary target is ambiguous.

The wrapper supports `clone`, `status`, `diff`, `log`, `show`, `rev-parse`, `remote`, `fetch`, `pull`, `push`, `branch`, `checkout`, `switch`, `restore`, `add`, `commit`, `revert`, and `merge`, with native Git arguments. `history` is an alias for `log` and accepts the same arguments, for example `history --oneline -10` or `history -- path/to/file`. Pass `--` before file paths when supported. Use Git's existing credentials and configuration. Never place tokens or passwords in command arguments or repository URLs.

Before changing files or branches, inspect the working tree and preserve unrelated changes. Checkout and restore can discard edits; restrict destructive effects to explicitly authorized paths. Git `revert` creates a new commit that reverses existing commits; do not confuse it with discarding working-tree changes. Before committing, inspect staged and unstaged changes and stage only authorized files; use a meaningful message. Do not push, merge, or revert unless requested or otherwise authorized. Avoid force pushes, reset, overwriting changes, or automatic conflict resolution unless explicitly authorized. On conflicts, stop and report the affected paths and repository state. Report commit IDs and remote/branch results as applicable.
