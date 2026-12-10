# Test runs

## Final test run, Sprint 5 (issue #107)

Full run of all 42 test cases (SRS v1.8, section 9) on https://teamsync-du.fwh.is, as the final acceptance check before the release (Sprint 5).

- **Tester:** Fahim Iftekhar Zaman (Product Owner in Sprint 5)
- **Date:** Dec 10, 2026
- **Browser and device:** Chrome on lenovo

| TC | What to check | Pass / Fail | Notes |
|---|---|---|---|
| TC-01 | Sign up with a new email: "Account created" shows, and you can log in | pass |  |
| TC-02 | Sign up again with the same email: an error says it is already used | pass |  |
| TC-03 | A wrong password is refused; Log out goes back to the login page | pass |  |
| TC-04 | As a member, open teamsync-du.fwh.is/create_project.php: refused (403) | pass |  |
| TC-05 | A new project gets a code like TS-XXXX | pass |  |
| TC-06 | After creating, the leader is on the members list with the Leader tag | pass |  |
| TC-07 | Joining with the code in small letters with a space (e.g. "ts kkk7") works | pass |  |
| TC-08 | A wrong code shows an error; joining the same project again shows a message | pass |  |
| TC-09 | The dashboard lists the joined project and its code | pass |  |
| TC-10 | The board shows To Do, In Progress, Review, Done with the right number of cards | pass |  |
| TC-11 | A task with a due date in the past shows "Overdue" | pass |  |
| TC-12 | With 4 tasks and 1 in Done, the progress shows 25% | pass |  |
| TC-13 | + Add task: the task appears in To Do; an empty title is refused | pass |  |
| TC-14 | Edits are saved; Delete asks first; a member opening another task's edit page is refused (403) | pass |  |
| TC-15 | A member can move their own task, but has no buttons to move someone else's | pass |  |
| TC-16 | Your own account (not in the project) opening the test board link is refused (403) | pass |  |
| TC-17 | Dragging a card to another column saves it without a reload | pass |  |
| TC-18 | A task due tomorrow shows in the due-soon list on the dashboard | pass |  |
| TC-19 | The member assigned a task due tomorrow gets a reminder email | pass |  |
| TC-20 | Contribution report: the per-member counts match the board | pass |  |
| TC-21 | Contribution report: the chart's bars match the table | pass |  |
| TC-22 | As the professor: All teams lists every project with its progress | pass |  |
| TC-23 | As the professor, a board has no move buttons and cards cannot be dragged | pass |  |
| TC-24 | As the professor, a board has no add, edit or delete buttons | pass |  |
| TC-25 | Signing up as Professor with a wrong code is refused (the right code: ask Kabir privately, never write it here) | pass |  |
| TC-26 | Forgot password: the email link changes the password once; the same link again is refused | pass |  |
| TC-27 | After 5 wrong passwords the next login is blocked for 15 minutes; a password reset ends the block | pass |  |
| TC-28 | A member's comment shows on the task and in the card's comment count; the professor has no comment box | pass |  |
| TC-29 | The task page lists who added the task and every move, oldest first, with the time | pass |  |
| TC-30 | A member cannot move a task into Done; the leader approves it from Review or sends it back | pass |  |
| TC-31 | A move to Review without a link is refused; the link shows as a comment and in the approval list | pass |  |
| TC-32 | On a phone: add Teamsync to the home screen, it opens from its icon without the browser bar; with no internet the offline page shows | pass |  |
| TC-33 | Scanning the board's QR code opens the join page with the code filled in; when logged out, the login returns to it | pass |  |
| TC-34 | A move in one browser shows on the same board in another browser within 5 seconds, without a reload | pass |  |
| TC-35 | The sentence under the burndown chart says how many tasks the team is ahead or behind, and matches the chart | pass |  |
| TC-36 | A hand-in shows once in Activity with its link; choosing a member shows only their activity | pass |  |
| TC-37 | The moon button turns the page dark at once and the next page opens dark; text is easy to read in both modes | pass |  |
| TC-38 | Tasks (CSV) opens in Excel with Korean names; a task titled =1+1 shows as text; another team's CSV link is refused (403) | pass |  |
| TC-39 | After the leader removes a member, their cards show as unassigned and the task history still shows their name | pass |  |
| TC-40 | A member leaves; a wrong title does not delete the project; the exact title deletes it, and other projects are not touched | pass |  |
| TC-41 | A member with 3 cards is removed and Undo brings back the member and all 3 cards; the Undo button is then gone | pass |  |
| TC-42 | A due date in the past is not saved at first: the form shows the date in words and asks to confirm; after ticking the box it is saved | pass |  |

**Result:** 42 of 42 passed.
