# EthicsTrack – Research Ethics Review System

A PHP web application for managing research ethics proposals, reviewer assignments, and reviews. Built for beginners to read and learn from.

---

## How the app works (for beginners)

1. **Entry point:** Every request goes to `index.php`. The URL parameter `?page=...` (e.g. `?page=login` or `?page=admin/dashboard`) decides which screen to show.

2. **Protected pages:** Some pages require login. If the user is not logged in, they are redirected to the login page.

3. **Roles:** There are three roles:
   - **Admin** – Manage users, proposals, assign reviewers, view all reviews.
   - **Researcher** – Submit proposals, view and edit own proposals.
   - **Reviewer** – View assigned proposals, submit and edit reviews.

4. **Flow:** Controllers load data (using *models*) and then include a *view* (PHP file that outputs HTML). Views use the shared layout (header + sidebar + content area + footer) for dashboard pages, or their own HTML for login/register.

---

## Project structure

```
research-ethics-review/
├── index.php              # Front controller: routes ?page=... to the right controller or view
├── config/
│   └── database.php       # Database connection (PDO); edit credentials here
├── controllers/           # Handle user actions and load views
│   ├── AuthController.php       # Login, register, logout
│   ├── UserController.php       # Admin: list/add/edit/delete users
│   ├── ProposalController.php   # Proposals: submit, list, edit, view
│   ├── ReviewController.php     # Reviews: submit, list, edit (reviewer + admin)
│   └── ReviewAssignmentController.php  # Admin: assign reviewers to proposals
├── models/                # Talk to the database (one class per table)
│   ├── User.php
│   ├── ResearchProposal.php
│   ├── Review.php
│   ├── ReviewAssignment.php
│   ├── ResearchersProposal.php  # Links users to proposals (author/co-author)
│   ├── ProposalStatus.php       # Lookup: Submitted, Under Review, etc.
│   └── ResearchCategory.php     # Lookup: categories for proposals
├── views/
│   ├── layout/
│   │   ├── header.php     # HTML start + CSS + sidebar (included by every dashboard page)
│   │   ├── footer.php     # Closes layout + modal script
│   │   └── sidebar.php     # Navigation menu (role-based)
│   ├── auth/
│   │   ├── login.php
│   │   └── register.php
│   ├── admin/             # Admin-only views (dashboard, users, proposals, etc.)
│   ├── researcher/        # Researcher views (dashboard, submit, my proposals)
│   ├── reviewer/          # Reviewer views (dashboard, assignments, my reviews)
│   └── shared/
│       └── view_proposal.php   # View one proposal (used by all roles)
├── assets/
│   ├── css/
│   │   ├── main.css       # Base styles for login/register
│   │   └── auth.css       # Login/register card and forms
│   └── js/
│       └── auth.js        # Password show/hide on login/register
└── uploads/               # Uploaded proposal and review documents (create if missing)
```

---

## Where to start reading code

1. **index.php** – See how `$page` and `$protected_pages` work, and how each `case` loads a controller or view.
2. **config/database.php** – Simple class that returns a PDO connection.
3. **controllers/AuthController.php** – Login and register logic; how session is set.
4. **views/layout/header.php** – How the dashboard layout and CSS are defined.
5. **views/layout/sidebar.php** – How the menu and active link are chosen by role.

---

## Running the project

- **Server:** Use XAMPP (Apache + PHP) or any PHP server. Point the document root to this folder.
- **Database:** PostgreSQL. Create a database and run your schema (tables: users, research_proposal, proposal_status, research_category, researchers_proposal, review_assignment, review). Edit `config/database.php` with your host, database name, username, and password.

---

## Notes

- Login and register pages do **not** use the dashboard layout; they have their own HTML and use `main.css` and `auth.css`.
- All dashboard pages include `views/layout/header.php` (which includes the sidebar) and end with `views/layout/footer.php`.
- File uploads for proposals and reviews are stored under `uploads/`; ensure this folder exists and is writable by the server.
