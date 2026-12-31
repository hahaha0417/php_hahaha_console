---
name: svn
description: Use PHP to work with a specified Apache Subversion repository or working copy, including checkout, inspection, update, revert, and commit.
---

# SVN with PHP

Run SVN operations through the PHP CLI wrapper at `scripts/svn.php`, using PHP 7.4 or later and the installed `svn` command-line client. The wrapper passes arguments directly to SVN without a shell. Run `php scripts/svn.php help` for usage, substituting the path to this skill's script. Do not claim success without checking the exit code and output.

Honor the user's repository URL, working-copy path, revision, and targets. For an existing working copy, use `info` to identify its repository and `status` and `diff` to inspect changes. Ask for a URL or path when necessary and not inferable. Checkout must use the requested repository and a suitable destination; do not overwrite existing files.

The wrapper accepts SVN's native arguments for `checkout`, `info`, `status`, `diff`, `log`, `list`, `cat`, `update`, `revert`, `commit`, `add`, and `delete`. For example: `php scripts/svn.php checkout https://example.com/svn/project ./working-copy` or `php scripts/svn.php status ./working-copy`. Pass `--` before paths where supported. Use `-r` for a requested revision.

Before update, inspect status and report conflicts without automatically resolving them. Revert discards local changes: inspect status and diff first, and revert only explicitly authorized targets; use `--depth infinity` only when recursive scope is authorized. Before commit, inspect status and diff, include only authorized targets, and provide a meaningful message with `-m`; report the resulting revision. Add or delete only intended files. An explicit request to commit authorizes that commit.

Use existing SVN authentication and configuration. Never pass passwords or tokens in arguments or repository URLs. If authentication or certificate acceptance needs interaction, allow the user to handle it securely; do not bypass certificate checks. Report command errors and affected targets.
