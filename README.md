# blossom-php-modernization-training-set

Benchmark corpus: a late-2000s PHP content framework used to evaluate and improve Blossom’s ability to modernize legacy code.

This repository is **not** a live application Blossom maintains. It is a fixed training/eval fixture. Use it to score modernization attempts, compare runs, and tune Blossom — then iterate on the model/prompts elsewhere.

## What’s in here

A hand-rolled PHP CMS/community stack from roughly 2009–2011, including:

- Blog, gallery/media, content submissions, user accounts, and RSS
- Procedural page scripts with shared includes
- The extinct `mysql_*` database API
- Era-typical auth and sanitization patterns (e.g. salted `sha1`, string-built SQL)

## Why it exists

Modernization of this codebase is a realistic hard task:

1. **Dead APIs** — `mysql_*` must be replaced (`mysqli` / PDO)
2. **Security debt** — password hashing, input handling, session hygiene
3. **Structure** — mixed HTML/SQL/auth with little separation of concerns
4. **Feature surface** — enough real product behavior that “rewrite the login page” is not enough

## Intended use

1. Keep this tree as a stable baseline (or tag known baseline commits).
2. Point Blossom (or another agent) at a modernization prompt against a copy/worktree.
3. Score the result (runs on modern PHP, tests/checklist, security diffs, feature parity).
4. Feed failures back into training, eval harnesses, or prompt/tooling changes.

## Notes

- Credentials and local paths in `includes/constants.php` are historical fixture data, not production secrets to preserve.
- `.old` files and dated comments are part of the corpus; do not “clean them up” in the baseline unless you intentionally change the benchmark.
- Expect this code **not** to run on modern PHP without substantial changes — that is the point.

## License

Add a license if you plan to share this corpus publicly.
