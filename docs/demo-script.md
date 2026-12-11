# Teamsync – Demo script for the final presentation (Dec 14, 2026)

The talk is 10 minutes. The live demo takes 3 of them, on slide 15 of the slides. We show **our own team's board on the live site**: one real task, Hossain's slides card, goes from hand-in to Done, and every role appears once. Kabir presents the demo; Hossain hands in his work from his phone.

## Before the presentation

### Dec 10 – 12: rehearse on the laptop copy

Our real board keeps a history of every move, so we rehearse on a copy and keep the live board for the real hand-in on Dec 14.

1. **Copy the live data:** phpMyAdmin on the live host → select the database → **Export** → **Go**. This downloads one `.sql` file.
2. **Load it on the laptop:** XAMPP → `http://localhost/phpmyadmin` → database `teamsync` → **Structure** → **Check all** → **Drop** (untick *Enable foreign key checks*) → then **Import** the downloaded file. `http://localhost/Teamsync` now has the same accounts, passwords and boards as the live site.
3. **Rehearse the five steps below** with a timer: the demo must fit in 3 minutes.
4. **After each run:** as Kabir, move Hossain's slides card back to **In Progress**, so the next run starts the same way.

### Dec 13: freeze

1. **Right version online:** after the last merge, run `git checkout main && git pull && sh tools/online-zip.sh`, upload the zip, and open `https://teamsync-du.fwh.is/version.txt?x=1`. It must name the last merge on GitHub.
2. **Fresh sample teams:** phpMyAdmin on the live host → **Import** `database/online.sql`. It gives the three sample teams new dates, so the professor's page looks current. Real accounts and our team's board are not touched.
3. **Backup:** export the live database again and load it on the laptop (steps 1 and 2 above). This is the backup for Dec 14.
4. **USB stick:** the slides (`.pptx`), the slides without animations, and the PDF of the slides.

### Morning of Dec 14: three windows, logged in before the talk

| Window | Device | Account | Opens on |
| --- | --- | --- | --- |
| A (projector) | Laptop, Chrome | Kabir (Team Leader) | Our team's board |
| B | Hossain's phone | Hossain (Team Member) | Our team's board; his slides card is in **In Progress** |
| C | Laptop, a private window or Safari | `prof@demo.test` (Professor, password `demo1234`) | **All teams** |

- Hossain has the link to the slides copied on his phone, ready to paste.
- A fourth tab on the laptop has `http://localhost/Teamsync` open (the backup).
- Zoom window A to 125 % so the back row can read the cards.

## The demo (3 minutes, slide 15)

| Time | Who | Do | Say (short) |
| --- | --- | --- | --- |
| 0:00 | Kabir | Switch to window A: our team's board | "This is our real team board on the live website. Each of us had task cards with due dates." |
| 0:15 | Hossain | On his phone, on the slides card: **Review →**, paste the link to the slides, **Move to Review** | "A member must hand in a link to the work." |
| 0:45 | Kabir | Point at window A and wait up to 5 seconds: the card moves to Review by itself | "Nobody pressed reload. The board updates by itself." |
| 1:05 | Kabir | Open the link on the card, then click **Approve →** | "Only the leader can approve. Now it is Done, and the progress bar goes up." |
| 1:40 | Kabir | Click the member count → **Remove** Miraj → confirm → **Undo** | "If the leader makes a mistake, Undo brings him back with all his tasks." |
| 2:20 | Kabir | Window C: **All teams** | "The professor sees every team, but cannot change anything." |
| 2:45 | Kabir | Back to the slides; point at the QR code on slide 15 | "You can try it on your phone: teamsync-du.fwh.is." |

## If something goes wrong

| Problem | What to do |
| --- | --- |
| The live site is slow or shows a security check page | Switch to the `localhost/Teamsync` tab: same accounts, same board (from the Dec 13 backup). Hossain's phone cannot reach the laptop, so Hossain hands in from a second browser on the laptop and logs in there himself |
| The card does not move within 10 seconds | Reload window A once; say "the free host is slow today" and go on |
| A move is refused with "Your session expired" | Reload the page; the form gets a new token with the page |
| Hossain's phone has no internet | Hossain hands in from a second browser on the laptop, as above |
| Undo is gone (it lasts 10 minutes) | Miraj joins again with the invite code (**Show QR code** on the board), and Kabir assigns his tasks back to him |

## If there are questions: what to show

These use the sample teams on the live site (password `demo1234` for every sample account): `alex@demo.test` leads *Campus Cafe Order App*, `minji@demo.test` is a member, `prof@demo.test` is the professor.

| Question | Show |
| --- | --- |
| "How do you know who did what?" | Click a card title: the task page with its history and the hand-in link. Then **Activity** → click a member's name |
| "Is the team on time?" | **Contribution report**: tasks per member and the burndown chart, with one sentence saying if the team is ahead or behind |
| "What if someone types a date wrongly?" | **+ Add task** with a past due date: the date is shown in words, and a date in the past must be confirmed |
| "How would the professor use it for grading?" | **All teams (CSV)**: one spreadsheet; Korean names work and nothing in it runs as a formula |
| "How does a new member join?" | **Show QR code**: scanning it opens the join page with the code filled in |
| "Can a member cheat and mark a task Done?" | As Minji, drag a card to **Done**: the column does not take it, and a request sent by hand gets HTTP 403. 144 automated checks run on GitHub at every change |
| "Does it work at night?" | The moon button in the top bar: dark mode |
