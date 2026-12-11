# Non-functional requirement checks

Checked on Nov 20, 2026 (Sprint 3) against SRS v1.4, issue #44.

Rechecked on Dec 4, 2026 for the pages added in Sprint 4, against SRS v1.7: see [Sprint 4 recheck](#sprint-4-recheck-dec-4-2026). All 7 checks pass. Rechecked again on Dec 7 for the members page, undo and the due date check: see [Final recheck](#final-recheck-dec-7-2026) at the end.

**Result: 14 of 16 pass, 1 passes in part, 1 is not checked yet.** One problem was found and fixed: the Delete buttons under comments were 32 px tall instead of at least 40 px (NFR-09). The open items need people or other computers; they are listed at the end with an owner.

How: the browser checks ran with a Playwright script against a test copy of the app (PHP's built-in server with SQLite, the demo data, and one extra project with 100 tasks), plus a review of the code, the database schema and the GitHub history. Lighthouse ran on the live site.

| NFR | Requirement (short) | How we checked | Result |
|---|---|---|---|
| NFR-01 | Board with 100 tasks loads in 2 s or less | Opened a board with 100 tasks 7 times and read the browser's page timing | **Pass**: 54 ms (median); the server answered in 6 ms. Measured on the test copy, not on XAMPP |
| NFR-02 | Moving a card is saved and shown in 1 s or less | Dragged a card to another column 5 times and checked the database | **Pass**: 143 ms (median), including the drag itself |
| NFR-03 | Passwords stored only as bcrypt hashes | Signed up a new user, then read the `users` table | **Pass**: all 13 values start with `$2y$`; the password itself appears nowhere |
| NFR-04 | Every query is a prepared statement | Typed `' OR 1=1 --` into the login and join forms; searched the code for `query()` and `exec()` | **Pass**: "Wrong email or password." and "Invite code not found."; 0 direct queries and 45 prepared statements. Two `LIMIT` values are joined into SQL, both numbers set in code |
| NFR-05 | Every form that changes data needs a CSRF token | Sent 14 data-changing requests without the token: log in, sign up, log out, forgot and reset password, create and join a project, add, edit and delete a task, move a task, send reminders, add and delete a comment | **Pass**: all 14 refused with HTTP 400 |
| NFR-06 | All user text is escaped | Put `<script>` and `<img onerror>` in a project title, a task title and a comment; opened 7 pages, including the professor dashboard | **Pass**: 0 alerts, 0 injected elements; the tags show as text |
| NFR-07 | Permissions are checked on the server | 16 requests as a leader of another team, a member, a professor and a logged-out visitor | **Pass**: the 13 that must be refused got HTTP 403; the 2 allowed reads got 200; logged-out visitors go to the login page |
| NFR-08 | A new user signs up, joins and moves a task in 3 minutes or less | Needs a timed test with 3 classmates | **Pass**: 1 min 50 s, 2 min 10 s, 2 min 40 s (Dec 11, 3 classmates) |
| NFR-09 | Buttons at least 40 px tall, every field labelled, text contrast 4.5:1 or more; Lighthouse accessibility 90+ | A script measured every button, field and text on 18 pages for all roles; Lighthouse on the live login page | **Pass after a fix**: every field has a label and all text reaches 4.5:1 (3:1 for large text). The comment Delete buttons were 32 px, now 40 px. Lighthouse accessibility: 100 |
| NFR-10 | Works in Chrome, Safari and Edge, and at 390 px phone width | Chromium 153 (the engine of Chrome and Edge): log in, board, drag-and-drop, buttons, task page. Safari on a Mac, by hand on the live site: log in, drag a card, write a comment. iPhone 13 size (390 px): 9 pages | **Pass**: Chrome/Edge engine, Safari (Nov 23) and phone width pass, with no page wider than the screen and the board columns stacked |
| NFR-11 | A project and its leader membership are saved together or not at all | Automated test "FR-06 if saving a project fails, no half-made project is left" | **Pass** |
| NFR-12 | Every change reaches `main` through a pull request | `git log --first-parent main` | **Pass since Nov 11**: 24 of the 27 changes on `main` came through pull requests. The other 3 are from Nov 8–11, before the rule: the initial commit, the starter project and SRS v1.0 |
| NFR-13 | Runs on XAMPP on Windows and macOS | XAMPP on macOS (Kabir), and the automated tests on Linux with PHP 8.2 and 8.3 | **Pass in part**: Windows is not checked yet |
| NFR-14 | Stores only what it needs; passwords never shown | Read `database/schema.sql` and searched the code for `password_hash` | **Pass**: names, emails, roles, project and task data, comments, hashed reset links and login-attempt times. No student ID or phone number. `password_hash` is only written and checked, never shown |
| NFR-15 | Reset links: 64 random characters, stored only as a SHA-256 hash, one email per 2 minutes | Automated tests under "Password reset (FR-26)" | **Pass** |
| NFR-16 | The automated tests run on every push and pull request; merge only when they pass | `.github/workflows/tests.yml` and the pull requests on GitHub | **Pass** (since Nov 20): the tests run on every push and pull request with PHP 8.2 and 8.3, and a GitHub ruleset on `main` now blocks merging until both pass. It also blocks deleting `main` and force pushes |

## Still to do

| NFR | What to do | Who |
|---|---|---|
| NFR-08 | Ask 3 classmates who have never seen Teamsync to sign up on the live site, join with an invite code and move a task, without help. Time each one; 3 minutes or less passes | Hossain Md Fahim Al (QA Lead in Sprint 5), with #14 |
| NFR-13 | Set Teamsync up from the README on a Windows laptop with XAMPP | A team member with a Windows laptop |

## Sprint 4 recheck (Dec 4, 2026)

**Result: all 7 checks pass.** Sprint 4 added the activity feed, CSV downloads, the QR code page, the live board and dark mode (FR-33 to FR-38), so the checks that touch new pages, forms or colors were run again. No problems were found.

How: the same method as on Nov 20. A Playwright script ran against a test copy of the app (PHP's built-in server with SQLite, sample data, and one project with 101 tasks), as every role.

| NFR | What we checked on the Sprint 4 pages | Result |
|---|---|---|
| NFR-01 | Opened a board with 101 tasks 7 times; the board now also loads the live-board script. Asked the live-board check (`api/board_version.php`) 7 times | **Pass**: 291 ms page load (median), the server answered in 9 ms. A live-board check takes 3 ms |
| NFR-05 | Sent the only new form, the light/dark switch (`theme.php`), without its CSRF token, then with it | **Pass**: refused with HTTP 400 without the token; with it, back to the same page (302) |
| NFR-06 | A task titled `<script>alert(1)</script><img src=x onerror=alert(2)>` with a comment of the same kind; opened the board, the activity feed, the report and the task page | **Pass**: 0 alerts, 0 injected elements; the tags show as text |
| NFR-07 | 24 requests to the activity feed, the three CSV downloads, the QR code page and the live-board check, as a leader of another team, a member, a professor and a logged-out visitor | **Pass**: the other team's leader got HTTP 403 on all 6. A member got 403 only on the all-teams download, which is for professors. A professor got 403 only on the QR code page, since professors cannot invite anyone. Logged-out visitors go to the login page; the live-board check answers 401 |
| NFR-09 | Every button and every text on the board, activity feed, report, QR code page, task page and dashboard, and the professor dashboard, in light and dark mode, at desktop and phone size: 5,522 texts | **Pass**: no button is under 40 px, and every text reaches 4.5 : 1 (3 : 1 for large text). The lowest is light text on blue buttons in dark mode: 4.68 : 1. A test in `tests/run.php` also checks the color pairs of both modes on every push |
| NFR-10 | The same pages at 390 px phone width, in light and dark mode | **Pass**: no page is wider than the screen |
| NFR-17 | Downloaded the task list with a task titled `=HYPERLINK("http://x.test","Click")` | **Pass**: the cell starts with `'`, so a spreadsheet shows it as text. The file comes as `text/csv`, as a download, with `Cache-Control: no-store` |

NFR-08 (timed test with 3 classmates) and NFR-13 (Windows) are still open, as listed above.

## Final recheck (Dec 7, 2026)

**Result: every check passes.** After the code check of Dec 5 added the members page, undo, the due date check and the guard against double tasks (FR-39 to FR-42, NFR-18, NFR-19), the security, accessibility and page checks were run once more on the code that is on `main`.

How: the same method as on Dec 4. A Playwright script ran against a test copy of the app (PHP's built-in server with SQLite and the demo data), with PHP showing every warning.

| NFR | What we checked | Result |
|---|---|---|
| All pages | Opened 44 pages and downloads as a leader, a member, a professor and a logged-out visitor | **Pass**: no PHP warning or error on any page. Every refused page answered 403 or sent the visitor to the login page, as planned |
| NFR-05 | Sent 5 changing requests without the CSRF token: remove a member, undo, delete the project, leave, and add a task with a past due date | **Pass**: all 5 refused with HTTP 400; nothing changed |
| NFR-06 | A member named `<img src=x onerror=alert(1)>`; opened the members page, removed the member and read the Undo message | **Pass**: the name shows as text in both places; nothing ran |
| NFR-07 | 7 forbidden requests: a member removing someone or deleting the project, a professor sending remove, leave, delete or undo, and a member opening another team's members page | **Pass**: all 7 got HTTP 403. The leader cannot remove himself or leave (400); a wrong title does not delete the project; undo with nothing to undo is refused (400) |
| NFR-09 | Every button and field on the members page and on the task form showing the due date question, in light and dark mode, at desktop and phone size | **Pass**: no button under 40 px, every field has a label |
| NFR-10 | The same two pages at 390 px phone width | **Pass**: no page is wider than the screen |
| NFR-18 | Clicked **Add task** twice quickly in the browser | **Pass**: one card. The automated test for #91 also checks the server side |
| NFR-19 | Covered by the automated test for #93: of two moves of one card from the same column, the second changes nothing and answers 409 | **Pass** on every push |

NFR-08 (timed test with 3 classmates) and NFR-13 (Windows) are still open, as listed above.

