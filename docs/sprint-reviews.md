# Teamsync – Sprint Reviews and Retrospectives

Sprints 0 to 4 are done. Sprint 4 (Dec 1 – 7) added six features for the final presentation on Dec 14, and after a code check on Dec 5 a members page and a due date check, so all 42 functional requirements and all 21 user stories are merged into `main`; the app runs online at https://teamsync-du.fwh.is and can be installed on a phone. The days before the presentation are for the slides, the user guide, the timed usability test and rehearsals with [`demo-script.md`](demo-script.md) (action items at the end).

Requirements: `docs/Teamsync-Requirements-v1.8.pdf` (SRS v1.8, Dec 6, 2026). All 42 functional requirements are done.

## Summary

| Sprint | Planned dates | Goal | Issues (PR) | Merged |
| --- | --- | --- | --- | --- |
| 0 | Nov 3 – Nov 9 | Setup, sign-up, login, roles | Starter commit | Nov 8 |
| 1 | Nov 10 – Nov 16 | Projects, invite codes, Kanban board, tasks | #1 (#5), #2 (#6), #3 (#7), #4 (#8) | Nov 10 |
| 2 | Nov 17 – Nov 23 | Contribution report, professor view, reminders, drag-and-drop | #9 (#16), #10 (#17), #11 (#18), #12 (#19) | Nov 11 – Nov 12 |
| 3 | Nov 24 – Nov 30 | Online site, professor code, email reminders, password reset, login protection, automated tests, task comments, leader approval; testing, UML/ER diagrams, install as an app, final slides | #25 (#26), #28 (#30), #31 (#32), #33 (#34), #35 (#36), #38 (#37), #48 (#49), #50 (#51), #54 (#55), #56 (#57), #58 (#60), #59 (#61), #62 (#63), #13 (#67), #68 (#69), (#70), (#71); #14, #15 open | Nov 13 – 30 |
| 4 | Dec 1 – Dec 7 | Features for the final presentation: QR join, live board, burndown chart, activity feed, dark mode, CSV export; fixes from a code check; SRS v1.7 and v1.8 | (#74), #75 (#76), #77 (#78), #80 (#81), #82 (#83), #84 (#85), #86 (#87), #91 (#92), #93 (#94), #95 (#96) | Dec 2 – 5 |

Sprints 1 and 2 finished well before their planned dates, so Sprint 3 started early, on Nov 13.

---

## Sprint 0 – Setup and accounts

**Review (what was delivered)**

- GitHub repository, `README.md`, `.gitignore` (keeps `config/db.php` with the database password out of Git)
- Database `Teamsync` with four tables: `users`, `projects`, `project_members`, `tasks`
- Sign up, log in, log out, three roles (Team Leader, Team Member, Professor) – FR-01 to FR-04
- Security base: hashed passwords, PDO prepared statements, CSRF tokens, escaped output
- Requirements v0.1 (Oct 26) and v0.2 (Nov 9, after the professor asked for the process model and proper requirements)

**Retrospective**

| Went well | Went wrong | Change |
| --- | --- | --- |
| Small starter project ran on XAMPP on the first try | GitHub refused password login on `git push` | Use a personal access token |
| Scrum chosen and written down early | A token was shared outside the terminal and had to be revoked | Tokens only go into the terminal prompt, never into chat or files |

---

## Sprint 1 – Projects and the board

**Review**

- #1 Create a project with a unique invite code (`TS-XXXX`) – FR-05, FR-06
- #2 Join a project by invite code, case and spaces ignored – FR-07 to FR-09
- #3 Kanban board with To Do / In Progress / Done, overdue marking and progress bar – FR-10 to FR-12, FR-15, FR-16
- #4 Leader adds, edits and deletes tasks (delete asks first) – FR-13, FR-14
- SRS v1.0 written and exported to `docs/` (Nov 11)

**Retrospective**

| Went well | Went wrong | Change |
| --- | --- | --- |
| One branch and one pull request per issue; `closes #n` closed the issue automatically | New PHP files gave HTTP 500 because Apache could not read them | Run `chmod 644` on new files before testing |
| Every story had acceptance criteria to test against | Switched to `main` before merging the pull request, so the new files seemed to disappear | Merge on GitHub first, then `git checkout main` and `git pull` |
| | Old CSS was shown after changes | Hard refresh (Cmd+Shift+R) after every CSS or JS change |

---

## Sprint 2 – Report, professor view, reminders, drag-and-drop

**Review**

- #9 Contribution report per project: table and bar chart of done / in progress / to do per member – FR-20, FR-21
- #10 Professor dashboard of all teams, read-only boards and reports; every change request from a professor is refused – FR-22 to FR-24
- #11 "Due soon" list on the dashboard: own tasks that are overdue or due within 2 days – FR-18
- #12 Drag-and-drop between columns, saved without a reload; the buttons still work without JavaScript – FR-17
- SRS v1.1 (Nov 12): statuses, issue numbers and traceability updated

Not done: FR-19 (email one day before the due date). It is a *Could*, and XAMPP has no mail server by default, so it stays in the backlog.

**Retrospective**

| Went well | Went wrong | Change |
| --- | --- | --- |
| Each feature was tested for access rules (403 for the wrong role), CSRF and escaping before merging | Dragged cards jumped back because the browser still used the old `app.js` | Open the changed JS file once and hard refresh it |
| Drag-and-drop reuses the same server check as the buttons, so the rules are in one place | Progress bars on the professor dashboard were invisible (inline elements) | Check every new page at least once as each role |
| | The overdue colour was overridden in the reminder list | Same as above |

---

## Sprint 3 – so far (Nov 13 – 16)

**Review**

- App put online at https://teamsync-du.fwh.is (InfinityFree: PHP 8.3 and MySQL, free) with three sample teams; README links to it (#24)
- A drag that gets a web page instead of JSON back now shows a clear message (#23)
- #25 Signing up as Professor needs a secret professor code – FR-25 (#26). Found because the site was now public: anyone could sign up as Professor and see every team.
- SRS v1.2 with FR-25 (#27)
- #28 Email reminder to the assignee the day before a task is due – FR-19 (#30). Sent through Gmail SMTP with an App Password; the dashboard starts the sending in the background, because free hosting has no scheduled jobs.
- Guide for team members (PDF) and GitHub invitations sent
- #31 Forgot password: a reset link by email that works once, for one hour; only a hash of the link is stored – FR-26 (#32)
- #33 Login protection: 5 wrong passwords within 15 minutes block that email for 15 minutes – FR-27 (#34)
- #35 Automated tests: `tests/run.php` checks 59 rules, each named after its FR or TC; GitHub Actions runs them on every push and pull request (#36)
- #38 Task comments: each task has its own page where the team discusses it; the card shows the number of comments; professors can only read – FR-28 (#37). Also online since Nov 16.
- SRS v1.3 (Nov 16): FR-26 to FR-28, US-10, US-11, UC-09, UC-10, NFR-15, NFR-16 and TC-26 to TC-28

**Retrospective (so far)**

| Went well | Went wrong | Change |
| --- | --- | --- |
| Going online showed a real security gap, and it was fixed the same night | Free hosting has no PHP `mail()`, no cron, and a database clock in another time zone | Gmail SMTP; reminders run when someone opens the dashboard; dates come from PHP (Korean time), never from the database clock |
| Every change still went through an issue and a pull request | Editing `config/db.php` in `nano` went wrong on screen | Change config values with one-line commands and check with `php -l` |
| | The same issue was opened twice (#28, #29) | Look at the issue list before opening a new one |
| Breaking the code on purpose made the automated tests fail, so the tests really catch mistakes | GitHub refused to push the test workflow: the access token had no `workflow` permission | Added the `workflow` scope to the token |
| Comments went online in two steps (database first, then files), so the live board never broke | A pull request was opened before its issue, so it took the issue's number (#37) | Open the issue first, then the branch and the pull request |
| | The reset email did not arrive at first | A one-off mail check script showed that sending worked: the account existed only on XAMPP, not online. Both emails reached Gmail on Nov 18 |

---

## Sprint 3 – Nov 17 to Nov 27

**Review**

- #44 Non-functional checks against SRS v1.4: 14 of 16 pass; the comment Delete buttons were made 40 px tall (#45); `main` now needs green tests to merge (#46); Safari checked (#47). Results in `docs/nfr-checks.md`
- #48 Login session cookie: HttpOnly, SameSite=Lax, Secure on https, strict session IDs (#49)
- #50 Security headers: Content-Security-Policy, no framing, nosniff (#51)
- #54 One zip for the live site (`tools/online-zip.sh`) and demo data that uses the Korean date, so `online.sql` can be imported at any time of day (#55)
- #56 A browser whose account was deleted or changed is logged out at its next click (#57)
- #58 Task history: the task page shows who added the task and who moved it where, and when – FR-29 (#60)
- #59 Leader approval: members move finished tasks to Review; only the leader moves a task into Done or out of it, and the leader's dashboard lists what is waiting – FR-30 (#61)
- #62 Hand-in link: moving a task to Review needs a link to the work, posted as a comment and shown in the approval list; links in comments are clickable – FR-31 (#63)
- The team joined our own project on the live site, and each member's Sprint 3 work is a card on its board
- SRS v1.5 (Nov 27): FR-29 to FR-31, US-12, UC-11, TC-29 to TC-31; 97 automated tests

**Retrospective**

| Went well | Went wrong | Change |
| --- | --- | --- |
| Running our own Sprint 3 in Teamsync showed a real gap: a member could drag unfinished work to Done. History, approval and hand-in links fixed it in one day | Importing the demo data again left an old browser logged in to an account that no longer existed | The account behind every session is checked on each request (#56) |
| Each new rule came with its tests first, so the stale-session bug was shown failing before it was fixed | `version.txt` showed an old commit after an upload | It was the browser cache: hard refresh (Cmd+Shift+R) or add `?x=1` to the address |
| Database changes went online first and the files second, so the live board never broke | The database file and the zip were confused in the host's File Manager | `online.sql` goes to phpMyAdmin (Import), the zip goes to the File Manager; the README lists the order |
| | A pull request description was posted as an issue comment | Open the pull request from `github.com/<owner>/<repo>/pull/new/<branch>` |

---

## Sprint 3 – Nov 28 to Nov 30 (end of Sprint 3)

**Review**

- #13 Use case, class, sequence and ER diagrams in `docs/diagrams/`, written in Mermaid so GitHub draws them (#67). The diagrams were made by Kabir Md Fahim; Miraj Md checks them against the app (board card #197) and explains them in the final presentation (#198). The README's Team table now lists Miraj Md as Team member
- #68 Install Teamsync as an app: web app manifest, icons, a service worker that shows an offline page and never stores team data, and an "Install the app" button on the dashboard (#69). Checked in Chrome: installable, and the offline page shows without a connection; 104 automated tests
- Test run of TC-01 to TC-31 on the live site by Fahim Iftekhar Zaman (#14), handed in on the team board with a link and approved (card #191). No bug issues were opened from it
- README screenshots refreshed with the Review column, the approval list and the hand-in link (#70)
- The live site was added to Google Search Console (Nov 28), and every page now has a description for search results (#71)
- The diagrams, the phone app and the hand-in flow went online on Nov 28

**Retrospective**

| Went well | Went wrong | Change |
| --- | --- | --- |
| The phone app was checked in a real browser before it was merged: installable, offline page, and the free host's settings | The free host answers requests that come without its cookie with a check page, so a phone could not read the app manifest | The manifest is fetched with the cookie (`crossorigin="use-credentials"`). Google's crawler is let through by the host |
| Every member now has cards with due dates on our own board and hands in work with a link | The diagram issue (#13) made no progress with its first owner | The leader made the diagrams; the member checks and presents them (#197, #198), and the README shows who did what |
| The full test run was done by a team member, not by the developer | Two pull requests (#70, #71) stayed open for a day after their tests passed | Merge as soon as the tests are green: a pull request that is not merged reaches neither `main` nor the live site |
| | Members said they did not get reminder emails, although the app reported no failed emails | First check the sending Gmail's Sent folder and the members' Spam folders. Backlog: show on the task page when its reminder was emailed |

---

## Sprint 4 – Dec 1 to Dec 7 (end of Sprint 4)

**Review**

- The task page shows whether its reminder email was sent (#74), from the Sprint 3 backlog item about missing reminder emails
- #75 Join by scanning a QR code: the board shows a QR code of the join link; a student who is not logged in logs in and comes back to the join page (#76)
- #77 Live board: an open board checks every 5 seconds and redraws itself when a teammate moves, adds, edits or comments on a task, without a reload (#78)
- #80 Burndown chart on the contribution report: open tasks per day against an ideal line, worked out from the task history, drawn as SVG on the server (#81)
- #82 Activity feed: who added, moved, handed in, approved and commented on which task, grouped by day, with a filter per person; the professor dashboard shows each team's last activity (#83)
- #84 Dark mode: follows the device's setting, with a switch in the top bar; a test checks that text keeps a 4.5:1 contrast in both modes (#85)
- #86 CSV export of the report, the task list and all teams, for Excel; a value that looks like a formula stays text (#87)
- The diagrams in `docs/diagrams/` were updated with each feature: use cases UC-12 to UC-15, new class operations and four new sequence diagrams
- Every feature went online the day it was merged. The automated tests grew from 105 to 135 checks
- SRS v1.7 (Dec 4): FR-33 to FR-38, US-14 to US-19, UC-12 to UC-15, TC-33 to TC-38 and NFR-17
- #91 A double click on the slow free host added the same task twice (cards #203 and #204 on our own board). The browser now sends a form once, and the server does not add the same task again within a minute (#92)
- #93 Three fixes from a code check: due dates shown in words, with a question when a new due date is in the past (06/12 typed for Dec 6 had become Jun 12); a members page where the leader removes a member or deletes the project and a member leaves; and two moves of one card at the same moment now save only the first (#94)
- #95 Undo for 10 minutes after removing a member: the member and their tasks come back (#96)
- SRS v1.8 (Dec 6): FR-39 to FR-42, US-20, US-21, UC-16, TC-39 to TC-42, NFR-18 and NFR-19; a class operation and a sequence diagram for UC-16. The automated tests grew to 144 checks
- A demo script for Dec 14 in [`demo-script.md`](demo-script.md): one task from hand-in to approval in about 8 minutes, with a fallback for each thing that can go wrong. Every step was run once in a browser against a copy of the app with the demo data

**Retrospective**

| Went well | Went wrong | Change |
| --- | --- | --- |
| Six features in two days, each with its tests, diagrams and SRS entry in the same week | The live site showed an old version twice: once the zip was never uploaded, once it was made before the merge | Merge first, then `git checkout main && git pull`, then make the zip; `version.txt` must name the merge |
| Using our own board on the slow free host found a real bug: a double click added the same task twice (cards #203 and #204) | A due date typed as 06/12 for 6 December was saved as 12 June | Due dates show in words, and a new date in the past must be confirmed (#93) |
| A code check before the freeze found three more problems (two moves at once, no way to remove a member, date typos); all were fixed with tests the same day, then an undo was added (#93, #95) | An issue number was guessed before the issue existed (#79 instead of #80) and had to be corrected in six files | Open the issue first and use the number GitHub gives |

---

## Process retrospective (Sprints 0–2)

- **The code is ahead of the team.** All coding so far was done by Kabir Md Fahim. The other three members have not yet accepted their GitHub invitations, so issues #13 to #15 are still waiting for them.
- **Testing is the biggest risk.** Features were tested by the developer only. No one else has run the test cases yet.
- **Estimates were too cautious.** Sprints 1 and 2 were planned for two weeks but took three days. The extra time goes to testing and the presentation.

## Action items for Sprint 3

| # | Action | Owner | Issue |
| --- | --- | --- | --- |
| 1 | Accept the GitHub invitation and take over your issue | Miraj Md, Fahim Iftekhar Zaman, Hossain Md Fahim Al | – |
| 2 | Run test cases TC-01 to TC-28 (SRS §9) on a fresh XAMPP install; open a bug issue for each failure | Fahim Iftekhar Zaman | #14 |
| 3 | Update the Use Case, Class and ER diagrams to match the final code (new: UC-09, UC-10; tables `password_resets`, `login_attempts`, `task_comments`) | Miraj Md | #13 |
| 4 | Final presentation slides with real screenshots and a demo script | Hossain Md Fahim Al | #15 |
| 5 | Fix every bug issue from item 2 before Week 14 | Kabir Md Fahim | bug issues |
| 6 | Show SRS v1.2, the live site and the email reminder to the professor (Sprint review, Mon Nov 16) | Kabir Md Fahim | – |
| 7 | Decide whether FR-19 (email) is dropped or built: built (#28) | Team | #28 |
| 8 | Get a reminder and a reset email into a real Gmail inbox, then mark FR-19 Done in the SRS: done Nov 18 (SRS v1.4) | Kabir Md Fahim | #28 |

Merge checklist kept from the retrospectives: `chmod 644` new files → test as every role → hard refresh → push → pull request → merge → `git pull`.

## Process retrospective (Sprint 3)

- **The team works in Teamsync itself.** Each member has cards with due dates, hands in finished work with a link, and the leader approves it. Using our own app showed real gaps (unfinished work could be marked Done) and they were fixed the same day.
- **Testing is no longer done by the developer only.** A team member ran all 31 test cases on the live site.
- **The code still goes through one person.** Kabir Md Fahim wrote the code with Claude, an AI assistant, and committed all of it (see *How we used AI* in the README); the other members' work is testing, diagram checks, slides and the user guide.

## Action items for Sprint 4 (Dec 1 – 7)

| # | Action | Owner | Issue or card |
| --- | --- | --- | --- |
| 1 | Final slides with screenshots and the four diagrams | Hossain Md Fahim Al | #15 (card #194) |
| 2 | User guide in `docs/user-guide.md` | Hossain Md Fahim Al | #15 (card #195) |
| 3 | Timed usability test with 3 classmates (NFR-08) | Fahim Iftekhar Zaman | card #192 |
| 4 | Final check of the live site (TC-03, TC-15, TC-28) | Fahim Iftekhar Zaman | card #193 |
| 5 | Check the diagrams against the app, then explain them in the presentation | Miraj Md | cards #197, #198 |
| 6 | Fix every bug found in items 3 and 4 | Kabir Md Fahim | card #109 |
| 7 | Demo practice with the whole team | Kabir Md Fahim | card #111 |
| 8 | SRS v1.6: add installing as an app as FR-32: done Dec 1 (with US-13 and TC-32) | Kabir Md Fahim | – |
| 9 | SRS v1.7: add the Sprint 4 features as FR-33 to FR-38: done Dec 4 (with US-14 to US-19, UC-12 to UC-15 and TC-33 to TC-38) | Kabir Md Fahim | – |
| 10 | SRS v1.8: add the members page, undo and the due date check as FR-39 to FR-42: done Dec 6 (with US-20, US-21, UC-16, TC-39 to TC-42, NFR-18 and NFR-19) | Kabir Md Fahim | – |

## Action items for the presentation (Dec 8 – 14)

Code freeze on Dec 13: after that, nothing is merged except a fix for a bug that would break the demo.

| # | Action | Owner | Due |
| --- | --- | --- | --- |
| 1 | Slides with the Sprint 4 features and the four diagrams | Hossain Md Fahim Al | Dec 9 (card #194) |
| 2 | User guide, including the members page and undo: drafted on Dec 7 in [`user-guide.md`](user-guide.md) by Kabir Md Fahim with Claude; Hossain checks it against the app and adds what is missing | Hossain Md Fahim Al | Dec 9 (card #195) |
| 3 | Timed usability test with 3 classmates (NFR-08) | Fahim Iftekhar Zaman | Dec 9 (card #192) |
| 4 | Final check of the live site, including TC-33 to TC-42 | Fahim Iftekhar Zaman | Dec 9 (card #193) |
| 5 | Check the diagrams again: the SRS now has 16 use cases and there are 7 sequence diagrams (issue #79 checked 11 and 1). Then present them | Miraj Md | Dec 9 (cards #197, #198, issue #79) |
| 6 | Fix every bug found in items 3 and 4 | Kabir Md Fahim | Dec 10 |
| 7 | Rehearse the whole presentation with `demo-script.md` and a timer, at least twice | Whole team | Dec 10 – 12 |
| 8 | Set Teamsync up on a Windows laptop from the README (NFR-13) | A member with a Windows laptop | Dec 12 |
| 9 | Code freeze; back up the live database in phpMyAdmin (Export); import fresh demo data; XAMPP fallback ready on the presenting laptop | Kabir Md Fahim | Dec 13 |

## Sprint 5 (Dec 8 – 14): one role per member

Until Dec 7 one member, Kabir Md Fahim, was both Product Owner and Scrum Master. For the release sprint before the presentation we split the roles, so that every role has its own owner:

| Role | Member | What the role does in Sprint 5 |
| --- | --- | --- |
| Product Owner and analyst | Fahim Iftekhar Zaman | Orders the release backlog on the Sprint Board, checks each finished item against its acceptance criteria before the leader approves it, and walks through the 21 user stories on the live site as the final acceptance check |
| Scrum Master and developer | Kabir Md Fahim | Runs the daily stand-up and the rehearsals, removes blockers, fixes the bugs that are found, merges and deploys the last version on Dec 13 |
| Lead Architect | Miraj Md | Checks every diagram against the code and the database (issue #79) and presents the architecture and design |
| QA Lead | Hossain Md Fahim Al | Runs the timed usability test (NFR-08, item 3 above, moved from Fahim Iftekhar Zaman) and a smoke test on the live site after the last deployment, and checks the user guide against the app |

Fahim Iftekhar Zaman still finishes the test run he started on Dec 7 (item 4, issue #104).
