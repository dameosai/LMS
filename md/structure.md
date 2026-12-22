# DameosAI LMS: Project Structure

This document describes the intended responsibilities of the repository paths and
the current on-disk layout. Use it as an orientation map when working on the
project; it is not evidence that a feature has already been implemented.

## Repository map

```text
.
├── index.php
├── .env
├── .htaccess
├── .gitignore
├── README.md
├── agents.md
├── auth/
│   ├── login.php
│   ├── forgot-password.php
│   ├── reset-password.php
│   ├── verify-email.php
│   └── logout.php
├── admin/
│   ├── dashboard.php
│   ├── students.php
│   ├── teachers.php
│   ├── courses.php
│   ├── categories.php
│   ├── lessons.php
│   ├── assignments.php
│   ├── quizzes.php
│   ├── submissions.php
│   ├── certificates.php
│   ├── notifications.php
│   ├── reports.php
│   └── settings.php
├── teacher/
│   ├── dashboard.php
│   ├── profile.php
│   ├── courses.php
│   ├── create-course.php
│   ├── edit-course.php
│   ├── sections.php
│   ├── lessons.php
│   ├── assignments.php
│   ├── submissions.php
│   ├── quizzes.php
│   ├── students.php
│   └── analytics.php
├── student/
│   ├── dashboard.php
│   ├── profile.php
│   ├── my-courses.php
│   ├── learning.php
│   ├── lesson.php
│   ├── assignments.php
│   ├── quizzes.php
│   ├── results.php
│   ├── certificates.php
│   └── notifications.php
├── assets/
│   ├── component/
│   │   ├── auth/
│   │   │   ├── auth-header.php
│   │   │   └── auth-footer.php
│   │   ├── dashboard/
│   │   │   ├── header.php
│   │   │   ├── footer.php
│   │   │   └── sidebar.php
│   │   ├── admin/
│   │   │   ├── dashboard-cards.php
│   │   │   ├── course-table.php
│   │   │   ├── student-table.php
│   │   │   └── teacher-table.php
│   │   ├── teacher/
│   │   │   ├── course-card.php
│   │   │   ├── lesson-list.php
│   │   │   └── submission-table.php
│   │   └── student/
│   │       ├── course-card.php
│   │       ├── progress-card.php
│   │       └── certificate-card.php
│   ├── css/
│   │   ├── style.css
│   │   └── auth.css
│   ├── js/
│   │   ├── script.js
│   │   └── auth.js
│   ├── logo/
│   │   ├── logo.png
│   │   ├── logo-white.png
│   │   └── favicon.ico
│   └── php/
│       ├── auth-header.php
│       ├── auth-footer.php
│       ├── header.php
│       ├── footer.php
│       └── sidebar.php
├── db/
│   ├── config.php
│   └── helpers.php
├── uploads/
│   ├── profile-images/
│   ├── course-thumbnails/
│   ├── course-content/
│   │   ├── videos/
│   │   ├── documents/
│   │   ├── presentations/
│   │   └── resources/
│   ├── assignments/
│   │   ├── attachments/
│   │   └── submissions/
│   ├── quizzes/
│   │   └── attachments/
│   ├── certificates/
│   └── temporary/
└── md/
    ├── changes.md
    ├── design.md
    ├── security.md
    └── structure.md
```

## Path responsibilities

- `index.php`: root entry page for the application.
- `auth/`: sign-in, password recovery/reset, email verification, and sign-out
  flows. Authentication has a separate visual layout from role dashboards.
- `admin/`: administrator-facing overview and management of users, learning
  content, assessments, submissions, certificates, notifications, reports, and
  settings.
- `teacher/`: teacher-facing profile, course authoring and management, course
  sections/lessons, assessments, submissions, students, and analytics.
- `student/`: student-facing profile, enrolled courses and learning pages,
  assessments/results, certificates, and notifications.
- `assets/component/`: intended location for reusable PHP view components.
  Shared authentication and dashboard pieces are separated from role-specific
  components.
- `assets/php/`: additional shared PHP include files currently present in the
  repository. Check these before creating or moving shared includes, because
  some names overlap with `assets/component/`.
- `assets/css/`: application-wide styles in `style.css` and authentication
  styles in `auth.css`.
- `assets/js/`: application interactions in `script.js` and authentication
  interactions in `auth.js`.
- `assets/logo/`: brand logos and favicon.
- `db/config.php`: intended database connection/configuration entry point.
- `db/helpers.php`: intended shared database/application helper functions.
- `uploads/`: user-uploaded profile images, course assets, assignments, quizzes,
  certificates, and temporary files. Keep upload handling and access controls
  consistent with `md/security.md`.
- `md/`: project design, structure, security, and change documentation.
- `.env`: local environment configuration; it is ignored by Git and should not
  contain values committed to the repository.
- `.htaccess`: Apache-specific configuration, if required by the deployment.
- `.gitignore`: excludes local/private files and directories from Git.
- `agents.md`: local agent guidance; this file is ignored by Git.

## Guidance for AI assistants

1. Read this file and `md/design.md` before changing application structure or
   user-facing layouts. Read `md/security.md` before changing authentication,
   database access, or file uploads.
2. Select the page under the correct role directory. Keep admin, teacher, and
   student responsibilities separate; use shared components for genuinely
   common UI.
3. Prefer `assets/component/` for new reusable view components, but inspect the
   existing `assets/php/` includes and their call sites before duplicating,
   replacing, or relocating shared code.
4. Put general dashboard styles and interactions in `assets/css/style.css` and
   `assets/js/script.js`; keep auth-specific rules and behavior in
   `assets/css/auth.css` and `assets/js/auth.js`.
5. Treat the proposed page names and folder responsibilities as architectural
   intent, not proof of existing functionality. Confirm current implementations
   and call sites before relying on behavior or adding dependencies.
6. Do not invent database tables, session keys, routes, permissions, or business
   rules. Confirm them in implementation or ask for requirements when absent.
7. Preserve the existing PHP/HTML/CSS/vanilla-JavaScript direction unless the
   project explicitly adopts another stack.

## Current implementation status

The PHP, CSS, JavaScript, and image files in this scaffold are currently empty
placeholders. At present, the layout records the planned application
organization, not a working LMS. Implementations, database schema, authentication
behavior, and visual assets must be added and verified separately.