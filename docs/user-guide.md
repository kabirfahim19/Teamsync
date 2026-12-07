# Teamsync – User guide

Teamsync is a shared task board for a student team project. The leader plans the tasks, each member moves their own tasks and hands in finished work with a link, the leader approves it, and the professor follows every team.

Open it at **https://teamsync-du.fwh.is** on a laptop or a phone. To try it without signing up, log in as `alex@demo.test` (a team leader) with the password `demo1234`; the other demo accounts are listed in the [README](../README.md#try-it).

- [Getting started](#getting-started)
- [Team leaders](#team-leaders)
- [Team members](#team-members)
- [Professors](#professors)
- [If something goes wrong](#if-something-goes-wrong)

## Getting started

### Create an account

1. On the login page, click **Create an account**.
2. Fill in **Full name**, **Email** and **Password** (at least 8 characters).
3. Under **I am a**, choose your role:
   - **Team Leader** if you will create the project and plan the tasks
   - **Team Member** if you will join a project with a code
   - **Professor** to see every team; this needs the **Professor code** from the course
4. Click **Create account**. You land on your dashboard.

The role decides what you may do everywhere. A Team Leader can still join another team's project as an ordinary member.

### Log in, and if you forget your password

- Log in with the email and password you signed up with.
- **Forgot your password?** on the login page sends a reset link to your email. The link works once, for 60 minutes. If no email arrives, look in the spam folder; you can ask for a new link after 2 minutes.
- After 5 wrong passwords in 15 minutes, logging in to that email is blocked for 15 minutes. A password reset unblocks it at once.

### Your dashboard

| Section | What it shows |
| --- | --- |
| **Waiting for your approval** (leaders) | Tasks your members handed in, with the link to their work |
| **Due soon** | Your tasks that are overdue or due within 2 days |
| **My projects** | Every project you lead or joined, with its progress |

On a phone or in Chrome, an **Install the app** button may appear: it puts Teamsync on your home screen like an app. Without internet, the app shows an offline page; it keeps no team data on the phone.

The moon button in the top bar switches between light and dark mode. Teamsync remembers your choice on that device.

## Team leaders

### Create the project and invite your team

1. On the dashboard, click **+ Create project**, type the **Project title** and click **Create project**.
2. The board shows the invite code, for example `TS-K7QM`. Send it to your team.
3. Or click **Show QR code**: a teammate scans it with the phone camera and lands on the join page with the code filled in.

![The invite page with the QR code](screenshots/invite.png)

### Add tasks

1. On the board, click **+ Add task**.
2. Type a **Title**, choose who it is for under **Assign to**, a **Priority** and, if you like, a **Due date**.
3. Click **Add task**. New tasks start in **To Do**.

Under the date field, the date is shown in words, so you can see at once that 06/12 was read as 12 June and not 6 December. A new due date in the past is not saved until you tick **The due date is in the past on purpose**, and when swapping the day and the month gives a date that is not past, the form asks **Did you mean …?** and a click fills it in.

![A due date in the past: the form asks "Did you mean Tuesday, Dec 8, 2026?"](screenshots/due-date-check.png)

To change or delete a task, click **Edit** on its card. Only the leader adds, edits and deletes tasks.

### The board

![The board with the To Do, In Progress, Review and Done columns](screenshots/board.png)

- Four columns: **To Do**, **In Progress**, **Review** (waiting for your approval) and **Done**.
- A red **Overdue** date means the task is late and not yet handed in.
- The bar under the title is the team's progress: Done tasks out of all tasks.
- Move a card by dragging it to another column, or with the buttons on the card. You can move every task.
- The board updates by itself within about 5 seconds when a teammate changes something; there is no need to reload.

### Approve finished work

When a member hands in a task, it moves to **Review** and appears under **Waiting for your approval** on your dashboard.

1. Open the link on the card or the dashboard and check the work.
2. Click **Approve →** to move it to **Done**, or **← Send back** to return it to **In Progress** with a comment saying what is missing.

### Manage members

Click the member count on the board, for example **4 members**. The members page lists everyone with their unfinished tasks.

![The members page right after removing a member, with the Undo button](screenshots/members.png)

- **Remove** takes a member out of the project after a confirmation. Their tasks stay on the board, unassigned, and the history still shows their name.
- **Undo** brings the member back with their tasks, for 10 minutes after the removal. It works once.
- **Delete this project** deletes the project with all its tasks, comments and history. Type the project title exactly as shown, then click **Delete project**. This cannot be undone; nobody's account is deleted.

### Follow the team's work

- **Contribution report** (button on the board): Done, Review, In Progress and To Do for each member, as a table and a bar chart, and the burndown chart with one sentence saying whether the team is ahead or behind.
- **Activity** (button on the board): who did what, by day, newest first. Click a member's name to see only their work.
- **Members (CSV)** and **Tasks (CSV)** on the report download the numbers for Excel.

![Burndown chart: open tasks per day against the ideal line](screenshots/report.png)

## Team members

### Join a project

On the dashboard, click **Join project**, type the **Invite code** from your leader (capital or small letters, with or without the dash) and click **Join project**. Or scan the leader's QR code.

### Work on your tasks

1. Click **Start →** on your task to move it to **In Progress**, or drag it there.
2. When it is finished, click **Review →** or drag it to **Review**. A box asks for the **Link to your work** (a Google Drive file, a GitHub pull request or any web link) and, if you like, what you finished. Click **Move to Review**.
3. The leader approves it to **Done** or sends it back to **In Progress** with a comment.

You can move only your own tasks, and only between To Do, In Progress and Review. Only the leader moves a task into Done or out of it.

### Comments and history

Click a task's title to open it. Under **Comments** you can ask a question or explain a problem; web links in a comment become clickable. **History** shows every move: who, from which column, to which, and when.

### Reminders

When one of your tasks is due today or tomorrow and is not yet in Review or Done, Teamsync sends you one reminder email. The task page shows whether it was sent.

### Leave a project

On the members page, click **Leave project**. Your tasks stay on the board, unassigned. The leader cannot leave; they delete the project instead.

## Professors

1. Sign up with the role **Professor** and the professor code you received for the course.
2. **All teams** shows every project: leader, members, progress, overdue tasks and when the team was last active.
3. Click a project to open its board, contribution report, activity and members page. Everything is read-only: a professor cannot change anything.
4. **All teams (CSV)** downloads every team in one file for grading.

![The professor's view of all teams](screenshots/professor.png)

## If something goes wrong

| What you see | What to do |
| --- | --- |
| "Your session expired. Go back, reload the page and try again." | Reload the page and do it again. This happens when a page stayed open after you logged out or your session ended |
| "Someone else just moved this task, so your move was not saved." | A teammate moved the same card a moment before you. The board now shows where it is; move it again if needed |
| A card does not drop on **Done** | Only the leader approves work. Move it to **Review** instead |
| "This removal can no longer be undone." | The 10 minutes are over. The removed member can join again with the invite code |
| The page is slow or shows a security check first | The free host is busy. Wait a few seconds and reload |
| No reset or reminder email | Look in the spam folder. A new reset link can be asked for after 2 minutes |
