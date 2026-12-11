# Teamsync

**Student Team Project & Task Tracker**
Software Engineering team project · Dong-eui University · Fall 2026

[![Tests](https://github.com/kabirfahim19/Teamsync/actions/workflows/tests.yml/badge.svg)](https://github.com/kabirfahim19/Teamsync/actions/workflows/tests.yml)

Teamsync is a web application where a student team can plan, assign and track its tasks in one place, and where the professor can follow each team's progress.

**Live demo:** https://teamsync-du.fwh.is (sample data; log in as `alex@demo.test`, `minji@demo.test` or `prof@demo.test`, password `demo1234`)

**How to use it:** [`docs/user-guide.md`](docs/user-guide.md), for team leaders, team members and professors.

**Project documentation:** [`docs/Teamsync-Project-Documentation.pdf`](docs/Teamsync-Project-Documentation.pdf), the course's documentation template filled in for Teamsync: vision, process, requirements, models, architecture, design and reuse, testing, and maintenance.

**Final presentation:** [`docs/Teamsync-Final-Presentation.pdf`](docs/Teamsync-Final-Presentation.pdf), the 17 slides for December 14: vision, how it works, process, requirements, models, architecture, tools, testing, results and future plans. Each slide names its presenter.

**Status:** All 42 functional requirements and all 21 user stories are merged into `main` (SRS v1.8). Sprint 4 (Dec 1 – 7) added joining by QR code, a live board, a burndown chart, an activity feed, dark mode and CSV export, then a members page with undo and a check for mistyped due dates. The final presentation is on Dec 14.

![Kanban board with the To Do, In Progress, Review and Done columns](docs/screenshots/board.png)

## Team

| Name | Student ID | Role in Sprints 0 – 4 (Nov 3 – Dec 7) | Role in Sprint 5 (Dec 8 – 14) |
|---|---|---|---|
| Kabir Md Fahim | 20244154 | Team Leader, Product Owner and Scrum Master, developer | Scrum Master and developer |
| Fahim Iftekhar Zaman | 20244229 | Test cases and testing | Product Owner and analyst: release backlog, acceptance checks |
| Miraj Md | 20244166 | Diagram checks; presents the diagrams | Lead Architect: diagrams checked against the code, presents the architecture |
| Hossain Md Fahim Al | 20244220 | Presentation slides and user guide | QA Lead: timed usability test, smoke test after the last deployment |

In the last sprint each member took one role, so every role has its own owner ([`docs/sprint-reviews.md`](docs/sprint-reviews.md)).

## Features

| Feature | Who uses it | Issue |
|---|---|---|
| Sign up, log in and log out with three roles: Team Leader, Team Member, Professor | Everyone | Starter |
| Create a project and get a unique invite code (`TS-XXXX`) | Team Leader | #1 |
| Join a project with the invite code | Team Leader, Team Member | #2 |
| Kanban board with To Do, In Progress, Review and Done, overdue marking and a progress bar | Team members | #3 |
| Add, edit and delete tasks with assignee, priority and due date | Team Leader | #4 |
| Contribution report: tasks done, in progress and to do per member, as a bar chart and a table | Team members, Professor | #9 |
| Professor dashboard: every team's progress and overdue tasks, read-only | Professor | #10 |
| "Due soon" list: your own tasks that are overdue or due within 2 days | Team members | #11 |
| Drag-and-drop cards between columns, saved without a reload | Team members | #12 |
| Email reminder to the assignee the day before a task is due | Team members | #28 |
| Signing up as Professor needs a secret professor code | Professor | #25 |
| Forgot password: a reset link by email that works once, for one hour | Everyone | #31 |
| Login protection: 5 wrong passwords block that email for 15 minutes | Everyone | #33 |
| Task comments: each task has its own page where the team discusses it; professors can read along | Team members, Professor | #37 |
| Task history: the task page shows who added the task and who moved it to which column, and when | Team members, Professor | #58 |
| Leader approval: a member moves a finished task to Review; only the leader approves it to Done, and the leader's dashboard lists what is waiting | Team Leader, Team members | #59 |
| Hand-in with a link: moving a task to Review asks for a link to the work (pull request, Drive file); it is posted as a comment and shown in the leader's approval list. Links in comments are clickable | Team members, Team Leader | #62 |
| Install as an app: add Teamsync to a phone's home screen or a computer, open it without the browser bar, and see an offline page when there is no connection | Everyone | #68 |
| Invite with a QR code: the board's "Show QR code" page shows the join link as a big QR code; scanning it opens the join page with the code filled in, and after logging in or signing up the visitor comes back to it | Team Leader, Team Member | #75 |
| Live board: an open board updates itself every few seconds when someone else adds, moves, edits or comments on a task, without a reload; the changed cards flash once | Everyone | #77 |
| Burndown chart: the contribution report shows the open tasks at the end of each day, from the task history, against an ideal line that reaches 0 on the last due date, with one sentence saying how far ahead or behind the team is | Everyone | #80 |
| Activity feed: a timeline of who added, moved, handed in, approved and commented on which task, grouped by day, with the counts of the last 7 days and a filter per person; the professor dashboard shows when each team was last active and marks teams quiet for over a week | Everyone | #82 |
| Dark mode: follows the phone's or computer's setting; the moon / sun button in the top bar switches at once and remembers the choice for a year. A test checks that all text keeps a contrast of at least 4.5 : 1 in both modes (NFR-09) | Everyone | #84 |
| CSV export for Excel: the contribution report (with each member's hand-ins, approvals, comments and last activity) and the task list, and all teams for the professor. UTF-8, so Korean names show correctly; a value that looks like a formula stays text | Everyone | #86 |
| Members page: the leader removes a member (their tasks become unassigned) or deletes the project after typing its title; a member can leave | Team Leader, Team Member | #93 |
| Undo a removed member for 10 minutes: they are back in the project and their tasks are theirs again | Team Leader | #95 |
| Due date in words under the date field; a new due date in the past asks first and suggests the date with day and month swapped (06/12 typed for 6 December) | Team Leader | #93 |


## Screenshots

The screenshots show the sample teams from `database/demo_data.sql`, the same as on the live demo (log in as `alex@demo.test`).

| Leader dashboard: waiting for approval and due soon | Burndown chart on the contribution report |
|---|---|
| ![Leader dashboard](docs/screenshots/dashboard.png) | ![Burndown chart: open tasks per day against the ideal line](docs/screenshots/report.png) |

| Activity feed: who did what, by day | Dark mode |
|---|---|
| ![Activity feed](docs/screenshots/activity.png) | ![The board in dark mode](docs/screenshots/board-dark.png) |

| Professor dashboard: every team, last activity, CSV download | Invite with a QR code |
|---|---|
| ![Professor dashboard](docs/screenshots/professor.png) | ![QR code that opens the join page](docs/screenshots/invite.png) |

| Members page: remove a member, with Undo for 10 minutes | A due date in the past must be confirmed |
|---|---|
| ![Members page right after a removal, with the Undo button](docs/screenshots/members.png) | ![The task form asking "Did you mean Tuesday, Dec 8, 2026?"](docs/screenshots/due-date-check.png) |

## Tech stack

| Layer | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript (no framework) |
| Backend | PHP 8 with PDO |
| Database | MySQL / MariaDB |
| Local server | XAMPP |

## Run it on your computer

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL** from the XAMPP control panel.
2. Clone this repository into XAMPP's `htdocs` folder.

   macOS:
   ```
   cd /Applications/XAMPP/xamppfiles/htdocs
   git clone https://github.com/kabirfahim19/Teamsync.git
   ```
   Windows:
   ```
   cd C:\xampp\htdocs
   git clone https://github.com/kabirfahim19/Teamsync.git
   ```
3. Open `http://localhost/phpmyadmin` → **Import** → choose `database/schema.sql` → **Import**.
   This creates the `Teamsync` database and all its tables.
4. Copy `config/db.example.php` and rename the copy to `config/db.php`.
   The XAMPP defaults (user `root`, empty password) already work. `config/db.php` is in `.gitignore`, so passwords never go to GitHub.
5. Open `http://localhost/Teamsync`.
6. Optional, email (reminders and password reset): in `config/db.php` fill in `$MAIL_USER` (a Gmail address) and `$MAIL_PASS` (its App Password).

**Updating an older copy:** a database made with an older `schema.sql` needs the newer tables. Run each of these once, in phpMyAdmin's SQL tab, if your database does not have it yet: `database/add_reminders.sql`, `add_password_resets.sql`, `add_login_attempts.sql`, `add_task_comments.sql`.

## Try it

**Quick demo:** import `database/demo_data.sql` the same way as `schema.sql`. It adds 3 sample teams. Log in as `alex@demo.test` (Team Leader), `minji@demo.test` (Team Member) or `prof@demo.test` (Professor), password `demo1234`.

**Or step by step:**

1. **Sign up** as a Team Leader and **create a project**. Note its invite code.
2. In a private window, sign up as a Team Member and **join** with the invite code. Or open **Show QR code** on the board and scan it with a phone.
3. As the leader, **add tasks** and assign them to members.
   Optional: `database/sample_tasks.sql` adds 6 sample tasks to the newest project.
4. **Drag** a card to another column, or use its buttons.
5. Click a task's title to open it and **write a comment**. The card on the board shows how many comments it has.
6. Open the **Contribution report** from the board.
7. Sign up as a Professor to see **All teams**, then open any board, task or report (read-only).
8. **Install it as an app** (needs https, so the live site, or `localhost` on XAMPP). Android or a computer with Chrome or Edge: the dashboard's **Install the app** button, or the browser menu → *Install app*. iPhone (Safari): **Share** → *Add to Home Screen*. Teamsync then opens from its own icon, without the browser bar.

## Put it online

The live demo runs on [InfinityFree](https://www.infinityfree.com) (free: PHP 8.3 and MySQL). Any host with PHP 8 and MySQL works the same way.

1. **Account and address.** Sign up, create a hosting account and pick a free subdomain (ours: `teamsync-du.fwh.is`).
2. **Database.** Control panel → **MySQL Databases** → create one. The control panel shows its host name, database name, user and password.
3. **Tables and demo data.** Open **phpMyAdmin** next to the database, select the database, then **Import** → `database/online.sql` → **Import**.
4. **Files.** In the Teamsync folder, run `sh tools/online-zip.sh`. It makes `teamsync-online.zip` in your Downloads folder with every file the site needs, and without `config/db.php`. Open the **File Manager** from the control panel, go *inside* `htdocs` first, then **Upload** → **Zip & Extract** the zip (extracting works only inside `htdocs`).
5. **Settings.** In `htdocs/config`, copy `db.example.php` to `db.php` and fill in:
   - `$DB_HOST`, `$DB_NAME`, `$DB_USER`, `$DB_PASS` from step 2
   - `$PROFESSOR_CODE`: a secret code only the professor gets
   - `$MAIL_USER` and `$MAIL_PASS`: a Gmail address and its App Password, for reminders and password reset
   - `$SITE_URL`: the site's address, for the links in emails
6. Open the address. If the host's welcome page still shows, open `/index.php` once or hard refresh (Cmd + Shift + R).

**What free hosting does differently**

| On free hosting | What Teamsync does |
|---|---|
| PHP `mail()` does not work | Sends email through Gmail SMTP (PHPMailer) with an App Password |
| No scheduled jobs (cron) | Opening the dashboard sends the due reminders in the background |
| The database clock is in another time zone | Every date comes from PHP in Korean time, never from the database. The demo data uses the Korean date too, so `online.sql` can be imported at any time of day |
| A security check can answer with a web page instead of JSON | Drag-and-drop shows a clear message instead of failing silently |
| That check also answers requests that come without the host's cookie | The app manifest is fetched with the cookie (`crossorigin="use-credentials"`), so phones can install the app |

**Updating the live site** after a pull request is merged:

1. **Database first**, only if the change touched the database. A new table or the new Review status: import `database/online.sql` again; it adds what is missing and keeps your data (only the demo data is replaced). A new column: run its `database/add_*.sql` file in phpMyAdmin (**SQL** tab). Done the other way round, the new code would look for a table that does not exist yet.
2. **Files.** `git checkout main && git pull`, then `sh tools/online-zip.sh`. In the File Manager, open `htdocs` → **Upload** → **Zip & Extract** → `teamsync-online.zip`, and allow it to overwrite.
3. **Check.** Open `https://teamsync-du.fwh.is/version.txt`. It names the commit that is online; it should be the latest commit on GitHub.

Always upload the whole zip, never single files. One missing file (for example a new file in `includes/`) makes every page fail with HTTP 500.

**Fresh demo data** before a presentation: import `database/online.sql` again in phpMyAdmin, at any time of day. Real accounts and projects stay as they are.

## Testing

**Automated tests** check the app's rules without a browser: invite codes, task checks, who may move a task, overdue and due-soon dates, email reminders, the contribution report, password reset links, the login block, the security headers, the installable app and the invite link with its QR code. Each test names its requirement or test case from the SRS, for example `TC-07` or `FR-27`.

Run them from the Teamsync folder:

```bash
php tests/run.php
# Mac XAMPP:     /Applications/XAMPP/xamppfiles/bin/php tests/run.php
# Windows XAMPP: C:\xampp\php\php.exe tests\run.php
```

The tests build a new SQLite database in memory, so they never touch your MySQL data and XAMPP does not need to be running. GitHub runs them on every push and pull request: see the **Actions** tab or the badge at the top of this page. A pull request with a red cross is not merged.

When you add a table or a column to `database/schema.sql`, add it to `tests/sqlite_schema.sql` too. A test checks that the two files match.

**Manual tests:** the pages themselves (forms, HTTP 403 answers, drag-and-drop) are tested by hand with test cases TC-01 to TC-42 in the SRS. The final run on the live site, on Dec 10 in Sprint 5, passed all 42: see [`docs/test-runs.md`](docs/test-runs.md) and issue #107.

**Non-functional checks:** speed, security, permissions, accessibility and browser support (NFR-01 to NFR-16) were checked on Nov 20, 2026. NFR-08, the timed test with 3 new users, passed on Dec 11 in Sprint 5 (1 min 50 s, 2 min 10 s and 2 min 40 s; limit 3 minutes). The results are in [`docs/nfr-checks.md`](docs/nfr-checks.md).

## Folder structure

```
Teamsync/
├── index.php             Log in
├── register.php          Sign up
├── forgot_password.php   Ask for a password reset link
├── reset_password.php    Choose a new password with the link
├── logout.php            Log out (POST only)
├── dashboard.php         My projects and "Due soon"
├── create_project.php    New project with invite code
├── join_project.php      Join with an invite code (an invite link fills it in)
├── invite.php            Big QR code of the project's invite link (#75)
├── board.php             Kanban board of one project (To Do, In Progress, Review, Done)
├── task.php              One task and its comments
├── task_form.php         Add, edit or delete a task (leader only)
├── report.php            Contribution report
├── activity.php          Activity feed of one project (#82)
├── theme.php             Saves light or dark mode when the browser runs no scripts (#84)
├── export.php            CSV downloads: members, tasks, all teams (#86)
├── members.php           Members: remove, leave, delete the project (#93)
├── professor.php         All teams and when each was last active (professor only)
├── favicon.ico           The Teamsync logo in the browser tab
├── manifest.json         Name, colours and icons for installing Teamsync as an app
├── sw.js                 Service worker: shows offline.html when there is no connection, never keeps team data
├── offline.html          The page shown without a connection
├── api/
│   ├── update_task.php   Moves a task; used by the buttons and by drag-and-drop
│   ├── board_version.php The board's version, so an open board updates itself (#77)
│   └── send_reminders.php  Sends due email reminders; the dashboard calls it in the background
├── config/
│   └── db.example.php    Database settings (copy to db.php)
├── includes/
│   ├── auth.php          Session, login and role checks, CSRF, escaping
│   ├── session.php       Session cookie settings (HttpOnly, Secure, SameSite)
│   ├── security_headers.php  What the browser may load; no framing by other sites
│   ├── projects.php      Projects, members, invite codes
│   ├── invite.php        Invite link and its QR code as SVG
│   ├── tasks.php         Tasks, board columns, due-soon list
│   ├── mail.php          Sending email over SMTP
│   ├── reminders.php     Email reminders (FR-19)
│   ├── password_resets.php  Password reset links (FR-26)
│   ├── login_guard.php   Blocks password guessing (FR-27)
│   ├── comments.php      Task comments (FR-28), clickable links
│   ├── history.php       Task history: who moved a task, and when (FR-29)
│   ├── handins.php       Handing a task in to Review with a link to the work (FR-31)
│   ├── burndown.php      Burndown chart: open tasks per day, drawn as SVG (#80)
│   ├── activity.php      Activity feed from the task history, comments and hand-ins (#82)
│   ├── theme.php         Light or dark mode: the choice in a cookie (#84)
│   ├── export.php        The CSV files, safe to open in Excel (#86)
│   ├── reports.php       Contribution numbers
│   ├── header.php
│   └── footer.php
├── assets/
│   ├── css/style.css
│   ├── icons/            App icons for phones and computers (192, 512, maskable, iPhone)
│   └── js/app.js         Delete confirmation, drag-and-drop, hand-in box, sign-up form, reminder call, install button, live board
├── lib/
│   ├── PHPMailer/        Sends email over SMTP (LGPL 2.1, unchanged)
│   └── qrcode/           Makes QR codes (MIT, Kazuhiko Arase, unchanged)
├── database/
│   ├── schema.sql        Tables: users, projects, project_members, tasks, password_resets, login_attempts, task_comments, task_events, task_handins
│   ├── sample_tasks.sql  Optional sample tasks
│   ├── demo_data.sql     Optional demo teams for presentations and testing
│   ├── online.sql        Every table plus the demo data, for web hosting (no CREATE DATABASE)
│   ├── add_reminders.sql Adds the reminder column to an older database
│   ├── add_password_resets.sql  Adds the password reset table to an older database
│   ├── add_login_attempts.sql   Adds the login protection table to an older database
│   ├── add_task_comments.sql    Adds the task comments table to an older database
│   ├── add_task_history.sql     Adds the task history table to an older database
│   ├── add_review_status.sql    Adds the Review status to an older database
│   └── add_handins.sql          Adds the hand-in table to an older database
├── docs/
│   ├── Teamsync-Requirements-v1.8.pdf   Software Requirements Specification
│   ├── Teamsync-Project-Documentation.pdf  Project documentation (course template, sections 1 – 8, appendices A – E)
│   ├── Teamsync-Final-Presentation.pdf     Slides of the final presentation
│   ├── sprint-reviews.md                Sprint reviews and retrospectives
│   ├── demo-script.md                   The 3-minute live demo for the final presentation, and what to show for questions
│   ├── user-guide.md                    How to use Teamsync, for leaders, members and professors
│   ├── nfr-checks.md                    Results of the non-functional requirement checks
│   ├── test-runs.md                     Results of the manual test runs (TC-01 to TC-42)
│   ├── diagrams/                        Use case, class, sequence and ER diagrams
│   └── screenshots/
├── tests/
│   ├── run.php           Automated tests: php tests/run.php
│   └── sqlite_schema.sql The tables, for the tests' in-memory database
├── tools/
│   └── online-zip.sh     Makes the zip for the live site: sh tools/online-zip.sh
└── .github/workflows/
    └── tests.yml         Runs the tests on GitHub at every push
```

## Database

| Table | Purpose |
|---|---|
| `users` | Everyone who can log in, with a role |
| `projects` | One row per team project, with its invite code and leader |
| `project_members` | Which user is in which project |
| `tasks` | Tasks on the Kanban board: assignee, status (To Do, In Progress, Review, Done), priority, due date, when the reminder was sent |
| `password_resets` | Open password reset links (only a hash of each link) |
| `login_attempts` | Wrong-password tries of the last day, for the login block |
| `task_comments` | Comments on tasks: who wrote what, and when |
| `task_events` | Task history: who added each task and who moved it, from which column to which, and when |
| `task_handins` | The link to the work given when a task was moved to Review, who gave it and when |

## How we work

We use **Scrum** with one-week sprints. Requirements, user stories, use cases and the traceability table are in [`docs/Teamsync-Requirements-v1.8.pdf`](docs/Teamsync-Requirements-v1.8.pdf). The use case, class, sequence and ER diagrams are in [`docs/diagrams/`](docs/diagrams/). What we learned after each sprint is in [`docs/sprint-reviews.md`](docs/sprint-reviews.md).

Every user story is a GitHub **Issue** on the *Teamsync Sprint Board*. For each issue:

1. Get the latest code: `git checkout main` and `git pull`
2. Make a branch: `git checkout -b feature/<task-name>`
3. Run the tests: `php tests/run.php` (everything must pass)
4. Commit: `git add .` then `git commit -m "Add login form (closes #n)"`
5. Push: `git push -u origin feature/<task-name>`
6. Open a **Pull Request**. Wait for the green tick from the tests, review it and merge it into `main`. `closes #n` closes the issue.

**Definition of Done:** every acceptance criterion passes, the automated tests pass, the change is merged into `main` through a pull request, and the issue is closed.

## How we used AI

We used Claude, an AI assistant made by Anthropic, during the whole project. Every commit it helped write ends with a `Co-Authored-By: Claude` line, and those pull requests end with "Generated with Claude Code", so GitHub shows which work it took part in.

- **What Claude did:** wrote much of the PHP, JavaScript and CSS, the automated tests, the diagrams, the SRS text and these documents, checked the code for bugs (for example the three problems fixed in #93), and drafted the user guide and the presentation slides.
- **What we did:** As Product Owner, Kabir Md Fahim chose what to build in each sprint and in what order, gave the requirements and the feedback, ran the tests before every commit, and committed, merged and deployed every change from his own account. Fahim Iftekhar Zaman tested the app on the live site, Miraj Md checked the diagrams, and Hossain Md Fahim Al checked the slides and the user guide. All four of us present the project.
- **How we kept it honest:** every change went through a pull request with the automated tests, and the SRS, the sprint notes and this README describe what the app really does, checked against the code.

## Security

- Passwords are stored with `password_hash()` and checked with `password_verify()`
- All database queries use PDO prepared statements (no SQL injection)
- Every form and every task move carries a CSRF token
- Every page checks the user's role and project membership; professors cannot change anything
- All output is escaped with `htmlspecialchars()` (no XSS)
- The session ID is renewed at login. The session cookie is `HttpOnly` (JavaScript cannot read it), `SameSite=Lax`, and `Secure` on https, and PHP refuses session IDs it did not create. If an account is deleted or its role changes, a browser still logged in to it is logged out at its next click
- Every page sends security headers. The Content-Security-Policy lets scripts run only from our own files, so a script typed into a title or a comment cannot run even if escaping were missed. No other site may show Teamsync inside a frame (clickjacking), and links to other sites never get our page addresses
- After 5 wrong passwords for one email within 15 minutes, logging in to it is blocked for 15 minutes
- Signing up as Professor needs a secret code set in `config/db.php`
- Password reset links are random, stored only as a hash, work once and expire after one hour; the page never tells whether an email has an account
- Mail and database passwords stay in `config/db.php`, which is never uploaded to GitHub
- The installed app's service worker keeps only the offline page and its style sheet. Pages, boards and API answers always come from the server, so no team data is stored on a phone

## Known limitations

- **One professor code.** Anyone who has the code can make a professor account, and every professor account sees every team. Changing the code stops new sign-ups, but old professor accounts can still see all teams in the next semester. This was enough for one course with one professor. Until then, set a new code each semester and remove old professor accounts in phpMyAdmin. The next step is **courses**: each professor creates a course with its own code, a team leader enters that code when creating a project, a professor sees only the teams in their own courses, and a course is closed at the end of the semester.
- **Free host.** It has no scheduled jobs, so reminder emails are sent when someone opens the dashboard, and an open board asks the server every 5 seconds instead of being told about changes.

## Schedule

Sprints 1 and 2 took far less time than planned, so Sprint 3 started early, on Nov 13. The planned dates are from the first plan; the actual dates are when the work was merged into `main`.

| Sprint | Planned | Actual | Work | Status |
|---|---|---|---|---|
| 0 | Nov 3 – 9 | Nov 8 | Setup, sign-up, login, roles | Done |
| 1 | Nov 10 – 16 | Nov 10 | Projects, invite codes, board, tasks | Done |
| 2 | Nov 17 – 23 | Nov 11 – 12 | Contribution report, professor view, due-soon list, drag-and-drop | Done |
| 3 | Nov 24 – 30 | Nov 13 – 30 | Nov 13 – 16: online site, professor code, email reminders, password reset, login protection, automated tests, task comments<br>Nov 17 – 25: SRS v1.4, non-functional checks, session cookie and security headers<br>Nov 25 – 27: one-zip deploy, task history, leader approval, hand-in links, SRS v1.5<br>Nov 28 – 30: UML and ER diagrams, install as an app, the team's test run, Sprint 3 notes | Done |
| 4 | Dec 1 – 7 | Dec 1 – 7 | Dec 1: SRS v1.6<br>Dec 2 – 3: reminder status, QR join, live board, burndown chart, activity feed, dark mode, CSV export<br>Dec 4: SRS v1.7<br>Dec 5: a form sent once, the members page with undo, due dates in words, two moves at once<br>Dec 6: SRS v1.8<br>Dec 6 – 7: Sprint 4 retrospective, demo script | Done |
| 5 (final days) | Dec 8 – 13 | Dec 8 – | Dec 8: demo script, one role per member for Sprint 5, project documentation<br>Dec 10 – 11: final run of TC-01 to TC-42 on the live site, 42 of 42 passed (#107, #108)<br>Dec 11: known limitations in the README and the documentation (#109); all diagrams checked against the app and the database, all match (#110); timed usability test NFR-08 passed (#111); final slides as PDF in `docs/` (#112)<br>Still to do: acceptance check of the 21 user stories, rehearsals; code freeze and smoke test on Dec 13 | In progress |
| Presentation | Dec 14 | | Final presentation and demo | Planned |

Sprint reviews and retrospectives: [`docs/sprint-reviews.md`](docs/sprint-reviews.md).
