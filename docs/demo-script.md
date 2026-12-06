# Teamsync – Demo script for the final presentation (Dec 14, 2026)

The live demo takes about 8 minutes and follows one task from hand-in to approval, so every role and the main features appear once. Steps marked *(optional)* can be skipped when time is short. Rehearse it on Dec 10 – 12 with a timer and change the speaker column to match who presents.

All accounts are from `database/demo_data.sql`; the password is `demo1234`.

## Before the presentation (Dec 13 and the morning of Dec 14)

1. **Fresh demo data:** phpMyAdmin on the live host → Import `database/online.sql`. It resets the three demo teams with dates counted from that day; real accounts stay.
2. **Right version online:** open `https://teamsync-du.fwh.is/version.txt?x=1`; it must name the last merge on GitHub.
3. **Three windows, logged in before the talk starts:**

   | Window | Browser | Account | Opens on |
   | --- | --- | --- | --- |
   | A (projector) | Chrome | `alex@demo.test` – Team Leader | Dashboard |
   | B | Chrome private window or Safari | `minji@demo.test` – Team Member | Board of *Campus Cafe Order App* |
   | C | Another browser or a second laptop | `prof@demo.test` – Professor | All teams |

4. **Phone** on the same Wi-Fi as the projector laptop, camera app ready *(for the QR step)*.
5. **Fallback ready:** XAMPP running on the laptop with `demo_data.sql` imported and `http://localhost/Teamsync` open in a tab. If the free host is slow or down, switch to it without comment; the accounts are the same.
6. Zoom the browser to 125 % so the back row can read the cards.

## The demo

| Time | Window | Do | Say (short) |
| --- | --- | --- | --- |
| 0:00 | A | Dashboard of Alex | "Alex leads the Campus Cafe team. His dashboard shows what waits for his approval and what is due soon." |
| 0:30 | A | Open *Campus Cafe Order App* | "One board for the whole team: To Do, In Progress, Review, Done. Red marks an overdue task; the bar is the team's progress." |
| 1:00 | B | As Minji, drag *Draw the UML class diagram* to **Review**. Paste a link, for example `https://github.com/kabirfahim19/Teamsync/pull/96`, and click **Move to Review** | "A member cannot just say a task is done. Moving it to Review asks for a link to the work." |
| 1:40 | A | Wait: the card moves on Alex's board by itself and flashes | "Nobody reloaded. Every open board checks every 5 seconds and redraws when something changed." |
| 2:00 | B | Try to drag the same card to **Done**: the column does not take it | "Only the leader approves. The page will not let Minji drop it there, and a request sent by hand gets HTTP 403: the server checks every request." |
| 2:30 | A | On the card, click **Approve →** | "The leader checked the link and approves. Progress goes up." |
| 3:00 | A | Click the card title to open the task page | "Every task keeps its history: who added it, who moved it, when. The hand-in link is here as a comment." |
| 3:40 | A | **+ Add task**: title *Final report*, assignee Sara, due date `12/01/2026`. Click **Add task** | "We once typed 06/12 meaning 6 December and got 12 June. Now the date shows in words, and a date in the past must be confirmed." Then fix the date to a future one and save. Double-click the button: only one card appears |
| 4:40 | A | Click **4 members** on the board, **Remove** Sara, confirm | "If someone leaves the course, the leader removes them; their tasks become unassigned, not lost." |
| 5:00 | A | Click **Undo** | "A wrong click can be undone for 10 minutes: Sara and her tasks are back." |
| 5:30 | A | **Contribution report** | "Done, Review, In Progress and To Do per member, and the burndown chart: open tasks per day against the ideal line, with one sentence saying if we are ahead or behind." |
| 6:15 | A | **Activity**, then click **Minji Park** above the timeline | "Who did what, by day, with the counts of the last 7 days. Here is Minji's hand-in from a few minutes ago, with the link to her work." |
| 6:45 | C | Professor: **All teams** | "The professor sees every team's progress, overdue tasks and last activity, read-only." |
| 7:15 | C | **All teams (CSV)**, open the file in Excel *(optional)* | "One click gives a spreadsheet for grading; Korean names work and nothing in it runs as a formula." |
| 7:30 | A | **Show QR code**; scan it with the phone *(optional)* | "A new member scans this and lands on the join page with the code filled in." |
| 7:50 | A | Moon button in the top bar | "Dark mode follows the phone's setting or this button." |
| 8:00 | – | Back to the slides | "Everything you saw is tested: 144 automated checks run on GitHub at every change." |

## If something goes wrong

| Problem | What to do |
| --- | --- |
| The live site is slow or shows a security check page | Switch to the XAMPP tab (`localhost/Teamsync`); same accounts and data |
| The live board does not update within 10 seconds | Reload window A once; say "the free host is slow today" and go on |
| A move is refused with "Your session expired" | Reload the page; the CSRF token is renewed with the page |
| No Wi-Fi for the phone | Skip the QR step; show `docs/screenshots/invite.png` on the slide |
| Excel is not installed | Open the CSV in Numbers or Google Sheets, or skip it |
| Sara was removed and Undo is gone (after 10 minutes) | Board → *Show QR code* shows code `TS-K7QM`; log in as `sara@demo.test` in window B and join with it |

## After each rehearsal

Import `database/online.sql` again, so the next run starts from the same board.
