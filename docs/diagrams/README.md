# Teamsync diagrams

UML and ER diagrams of Teamsync, matching the code on `main` (Sprint 4, Dec 2026). Requirements, use case descriptions and test cases are in the SRS: [`docs/Teamsync-Requirements-v1.8.pdf`](../Teamsync-Requirements-v1.8.pdf). UC-12 to UC-16 are new in Sprint 4, and SRS v1.8 describes them in section 7.

The class, sequence and ER diagrams are written in [Mermaid](https://mermaid.js.org/), so GitHub draws them from the text below, and a change to a diagram goes through a pull request like a change to the code. PNG copies of every diagram are in this folder for slides and documents.

| Diagram | What it shows | Files |
|---|---|---|
| Use case | The 16 use cases, the three user roles and the email service | `use-case.svg`, `use-case.png` |
| Class | The 7 core classes, their attributes, operations and associations | `class.png` |
| Sequence | UC-11: a member hands in a task with a link, and the leader approves it | `sequence.png` |
| Sequence | UC-12: a new member joins with the project's QR code (#75) | `sequence-qr-join.png` |
| Sequence | Live board: a move on one phone shows up on the others without a reload (#77) | `sequence-live-board.png` |
| Sequence | UC-13: the burndown chart is worked out from the task history (#80) | `sequence-burndown.png` |
| Sequence | UC-14: the activity feed is put together from the history, comments and hand-ins (#82) | `sequence-activity.png` |
| Sequence | UC-15: a CSV file is made for Excel (#86) | `sequence-csv.png` |
| Sequence | UC-16: the leader removes a member, then undoes it (#93, #95) | `sequence-members.png` |
| ER | The 9 database tables, their keys and relationships | `er.png` |

## Use case diagram

![Teamsync use case diagram](use-case.svg)

A Team Leader can do everything a Team Member can (the generalization arrow), plus create projects, assign tasks and approve finished work. The Professor only reads. Gmail SMTP is the outside system that delivers reminder and password reset emails.

Two dashed arrows came in Sprint 4. **«include»**: the burndown chart (UC-13) is part of the contribution report (UC-07), so everyone who can see the report sees it. **«extend»**: scanning the project's QR code (UC-12) is an optional way into Join a project (UC-03); it fills in the invite code. UC-14, the activity feed, and UC-15, the CSV downloads, are for members and the professor, like the report. UC-16, Manage members (#93), is the members page: a member can leave the project, and the leader can remove a member, undo that for 10 minutes (#95), and delete the project. The live board is not a use case of its own: it changes how UC-05 looks to the rest of the team, so it has a sequence diagram below instead.

## Class diagram

Each class is one database table, and its operations are PHP functions in `includes/` (for example `Task.moveTo()` is `move_task()` in `includes/tasks.php`). A filled diamond means the part is deleted with its whole.

Sprint 4 added operations, not classes: `Project.inviteLink()` is `invite_link()` in `includes/invite.php`, `Project.boardVersion()` is `board_version()` in `includes/tasks.php`, `Project.burndown()` is `burndown_data()` in `includes/burndown.php`, `Project.activity()` and `Project.lastActivity()` are `get_activity()` and `last_activity()` in `includes/activity.php`, `Project.exportCsv()` is `members_csv()` and `tasks_csv()` in `includes/export.php`, `Project.removeMember()`, `Project.restoreMember()` and `Project.delete()` are `remove_member()`, `restore_member()` and `delete_project()` in `includes/projects.php`, and `Task.reminderStatus()` is `reminder_status()` in `includes/reminders.php`.

```mermaid
classDiagram
    class User {
        int user_id
        string name
        string email
        string password_hash
        Role role
        register()
        logIn()
    }
    class Project {
        int project_id
        string title
        string invite_code
        datetime created_at
        create(title)
        join(inviteCode)
        inviteLink()
        boardVersion()
        burndown(today)
        activity(limit, member)
        lastActivity()
        exportCsv(type)
        removeMember(user)
        restoreMember(user, tasks)
        delete()
    }
    class Task {
        int task_id
        string title
        Status status
        Priority priority
        date due_date
        datetime reminder_sent_at
        moveTo(status)
        handIn(link, note)
        isOverdue()
        reminderStatus()
    }
    class Comment {
        string body
        datetime created_at
    }
    class TaskEvent {
        Status from_status
        Status to_status
        datetime created_at
    }
    class Handin {
        string link
        datetime created_at
    }
    class PasswordReset {
        string token_hash
        datetime expires_at
        datetime created_at
        isValid()
    }
    class Role {
        <<enumeration>>
        leader
        member
        professor
    }
    class Status {
        <<enumeration>>
        todo
        in_progress
        review
        done
    }
    class Priority {
        <<enumeration>>
        low
        medium
        high
    }
    User "1" -- "0..*" Project : leads
    User "*" -- "*" Project : member of
    Project "1" *-- "0..*" Task : has
    Task "0..*" -- "0..1" User : assigned to
    Task "1" *-- "0..*" Comment
    Task "1" *-- "0..*" TaskEvent
    Task "1" *-- "0..*" Handin
    User "1" -- "0..*" PasswordReset : requests
    User ..> Role
    Task ..> Status
    Task ..> Priority
```

Comment, TaskEvent and Handin also each belong to the User who wrote or made them; those three links are left out to keep the diagram readable. LoginAttempt (wrong-password tries per email, FR-27) has no links and is not drawn.

## Sequence diagram: UC-11 hand in and approve a task

Every check runs on the server before anything is saved, and the move, its history line, the comment and the link are saved in one transaction (FR-29 to FR-31).

```mermaid
sequenceDiagram
    actor M as Team Member
    participant B as Board page (app.js)
    participant S as PHP server
    participant D as MySQL
    actor L as Team Leader
    M->>B: drop card on Review
    B-->>M: hand-in box opens
    M->>B: link + note, Move to Review
    B->>S: POST status=review, link, note
    Note over S: check CSRF, membership,<br/>move rule and link
    S->>D: one transaction: status, history line, comment, link
    D-->>S: saved together
    S-->>B: JSON: new moves and progress
    B-->>M: card waits in Review
    Note over M,L: later: the leader checks the work
    L->>S: open dashboard
    S->>D: tasks in Review + newest link
    S-->>L: "Waiting for your approval" + link to the work
    L->>S: Approve (status=done)
    S->>D: status done + history line
    S-->>L: card in Done, progress goes up
```

## Sequence diagram: UC-12 join with a QR code (#75)

Any member of a project can open its QR code from the board. The code holds the join link, so a phone camera opens it. Someone who is not logged in yet logs in (or signs up) first and comes back to the same link, because the login keeps it in the session (only pages of Teamsync itself, so the link cannot send anyone to another site).

```mermaid
sequenceDiagram
    actor L as Team Leader
    actor N as New member (phone)
    participant S as PHP server
    participant D as MySQL
    L->>S: Board: Show QR code
    S->>D: project and its invite code
    S-->>L: big QR code of join_project.php?code=TS-K7QM
    Note over L,N: on a projector or phone:<br/>the new member scans<br/>it with the camera
    N->>S: GET join_project.php?code=TS-K7QM
    alt not logged in yet
        S-->>N: log in page, "Log in to join the project you were invited to"
        Note over S: the join page is<br/>kept in the session
        N->>S: POST email + password
        S-->>N: back to join_project.php?code=TS-K7QM
    end
    S->>D: find the project by its code
    S-->>N: "Join Capstone", code filled in
    N->>S: POST Join project (CSRF token)
    S->>D: add to project_members
    S-->>N: dashboard with the new project
```

## Sequence diagram: live board (#77)

Every open board asks the server for a short version of the board every 5 seconds: a hash of the tasks, their comment counts, the members and the date. Only when it changed does the board fetch itself again and swap in the new columns. A hidden tab does not ask, and a board where someone is dragging a card waits until they are done.

```mermaid
sequenceDiagram
    actor A as Member A
    participant PA as A's board (app.js)
    participant S as PHP server
    participant D as MySQL
    participant PB as B's board (app.js)
    actor B as Member B
    loop every 5 seconds while B's page is visible
        PB->>S: GET api/board_version.php
        S->>D: tasks, comment counts, members
        S-->>PB: version 4f2a… (same: nothing to do)
    end
    A->>PA: drag a card to In progress
    PA->>S: POST api/update_task.php
    S->>D: new status + history line
    S-->>PA: JSON: saved, new progress
    PB->>S: GET api/board_version.php (next check)
    S->>D: tasks, comment counts, members
    Note over S: sha1 of the tasks,<br/>comments, members<br/>and the date
    S-->>PB: version 9c01… (changed)
    PB->>S: GET board.php
    S-->>PB: the board as HTML
    PB-->>B: card moves, flashes
```

## Sequence diagram: UC-13 burndown chart (#80)

The chart needs no new table: it replays the task history (`task_events`, FR-29) day by day. The server draws it as SVG, so the page needs no script.

```mermaid
sequenceDiagram
    actor U as Member or Professor
    participant S as PHP server (report.php)
    participant D as MySQL
    U->>S: open Contribution report
    Note over S: member of the project<br/>or professor?
    S->>D: tasks: status and due date
    S->>D: task_events of the project, oldest first
    D-->>S: every move since each task was added
    Note over S: for each day: replay<br/>the moves up to that day,<br/>count tasks not in Done
    Note over S: ideal line: first day's<br/>count down to 0 on<br/>the last due date
    S-->>U: SVG chart, "2 tasks open today … 1 task behind" and the numbers table
```

## Sequence diagram: UC-14 activity feed (#82)

The feed needs no new table either. It reads the newest rows of the task history, the comments and the hand-ins, and puts them in one timeline. A hand-in saves a move to Review, a comment and a link together, so the feed shows it once: the move, with the link and the note. Joining a project is left out, because `project_members.joined_at` comes from the database clock, which on the free host is not Korean time.

```mermaid
sequenceDiagram
    actor U as Member or Professor
    participant S as PHP server (activity.php)
    participant D as MySQL
    U->>S: open Activity (optional: one person)
    Note over S: member of the project<br/>or professor?
    S->>D: newest task_events (adds and moves)
    S->>D: newest task_comments
    S->>D: newest task_handins
    D-->>S: rows with names and task titles
    Note over S: a hand-in's link and note<br/>go on its move to Review,<br/>its comment is not repeated
    Note over S: sort newest first,<br/>group by day
    S->>D: counts of the last 7 days
    S-->>U: timeline with icons, links to the tasks and the counts
```

## Sequence diagram: UC-15 CSV download (#86)

A member downloads the report or the task list of the project, a professor also all teams. The server checks who is asking, like the pages do, and sends a file that Excel opens directly: UTF-8 with a byte order mark, so Korean names show correctly, and a ' in front of any value that starts like a formula (CSV injection).

```mermaid
sequenceDiagram
    actor U as Member or Professor
    participant B as Browser
    participant S as PHP server (export.php)
    participant D as MySQL
    U->>B: Report: Tasks (CSV)
    B->>S: GET export.php?project=1&type=tasks
    Note over S: member of the project<br/>or professor?
    S->>D: tasks with names, dates,<br/>comments and hand-in links
    D-->>S: rows
    Note over S: UTF-8 with BOM, CSV quoting,<br/>' before = + - @ (no formulas)
    S-->>B: text/csv, attachment, no-store
    B-->>U: file saved, opens in Excel
```

## Sequence diagram: UC-16 remove a member and undo it (#93, #95)

Only the project's leader can remove a member, and never the leader. The member's tasks are not deleted: they become unassigned, so the board and the report still count them. For 10 minutes the leader's session keeps who was removed and which tasks were theirs, so one click on Undo gives back the member and every one of those tasks that nobody else has taken meanwhile.

```mermaid
sequenceDiagram
    actor L as Team Leader
    participant S as PHP server (members.php)
    participant D as MySQL
    L->>S: Board: 4 members
    S->>D: members and their unfinished tasks
    S-->>L: member list with Remove buttons
    L->>S: POST remove Minji (after "Remove Minji Park?")
    Note over S: CSRF token ok?<br/>leader of this project?<br/>Minji not the leader?
    S->>D: one transaction: the ids of Minji's tasks,<br/>tasks unassigned, member row deleted
    D-->>S: task ids 12, 15, 18
    Note over S: session keeps Minji,<br/>the 3 task ids and<br/>a time 10 minutes ahead
    S-->>L: "Minji Park was removed. Their 3 tasks are now unassigned." + Undo
    opt within 10 minutes
        L->>S: POST undo
        Note over S: same leader and project,<br/>not too late, used once
        S->>D: one transaction: member row back,<br/>tasks still unassigned go back to Minji
        S-->>L: "Minji Park is back in the project, with 3 tasks assigned again."
    end
```

## ER diagram

The tables as created by [`database/schema.sql`](../../database/schema.sql). `login_attempts` has no foreign key: it is looked up by email (FR-27). Sprint 4 added no tables: the QR code is made from `projects.invite_code`, the live board from `tasks`, `task_comments` and `project_members`, the burndown chart from `task_events`, and the activity feed from `task_events`, `task_comments` and `task_handins`. Undoing a removal (#95) needs no table either: the removed member and their task ids wait in the leader's session for 10 minutes.

```mermaid
erDiagram
    users ||--o{ project_members : "is a member"
    projects ||--o{ project_members : "has"
    users ||--o{ projects : "leads"
    projects ||--o{ tasks : "contains"
    users |o--o{ tasks : "assigned to"
    tasks ||--o{ task_comments : "has"
    users ||--o{ task_comments : "writes"
    tasks ||--o{ task_events : "history"
    users |o--o{ task_events : "made"
    tasks ||--o{ task_handins : "handed in"
    users |o--o{ task_handins : "gave"
    users ||--o{ password_resets : "requests"

    users {
        int user_id PK
        varchar name
        varchar email UK
        varchar password_hash
        enum role "leader, member, professor"
        datetime created_at
    }
    projects {
        int project_id PK
        varchar title
        char invite_code UK "TS-XXXX"
        int leader_id FK
        datetime created_at
    }
    project_members {
        int project_id PK, FK
        int user_id PK, FK
        datetime joined_at
    }
    tasks {
        int task_id PK
        int project_id FK
        int assignee_id FK "NULL = unassigned"
        varchar title
        enum status "todo, in_progress, review, done"
        enum priority "low, medium, high"
        date due_date
        datetime reminder_sent_at
    }
    task_comments {
        int comment_id PK
        int task_id FK
        int user_id FK
        text body
        datetime created_at
    }
    task_events {
        int event_id PK
        int task_id FK
        int user_id FK "NULL if account deleted"
        varchar from_status "NULL when added"
        varchar to_status
        datetime created_at
    }
    task_handins {
        int handin_id PK
        int task_id FK
        int user_id FK
        varchar link
        datetime created_at
    }
    password_resets {
        int reset_id PK
        int user_id FK
        char token_hash UK "SHA-256"
        datetime expires_at
        datetime created_at
    }
    login_attempts {
        int attempt_id PK
        varchar email
        datetime attempted_at
    }
```
## Diagram check, Sprint 5

Checked by Miraj Md (Lead Architect) on Dec 11, 2026, against the app and database/schema.sql (issue #79).

| Diagram | Match / Mismatch | Notes |
|---|---|---|
| Use case (16 use cases) | Match | UC-12 to UC-16 checked against the app. |
| Class (7 classes) | Match | 7 classes reviewed. |
| ER (9 tables) | Match | 9 database tables reviewed. |
| Sequence diagrams (7) | Match | All 7 sequence diagrams checked against the app. |
