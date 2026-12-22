# DameosAI LMS: UI/UX Design System

This document records the intended visual and interaction design for the
DameosAI Learning Management System. It is the design target for future work;
do not assume that a design feature described here already exists in the code.
For paths and application responsibilities, see `md/structure.md`.

## 1. Product and design direction

- **Product:** DameosAI Learning Management System.
- **Platform:** Responsive web application.
- **Intended frontend:** HTML5, CSS3, vanilla JavaScript, and PHP.
- **Audience:** Administrators, teachers, and students.
- **Style:** Modern SaaS, minimal, premium, professional, and education-focused.

The interface should be clean and distraction-free, with a clear hierarchy,
consistent navigation, reusable components, and subtle interactions. Avoid
unnecessary gradients, excessive shadows, oversized cards, and decorative
elements. Design all experiences to work on desktop, tablet, and mobile.

Brand personality: innovative, professional, intelligent, trustworthy,
educational, and technology-focused. Use a clean white surface, dark navy text,
and a distinctive blue accent.

## 2. Design tokens

Use centralized CSS custom properties rather than scattering visual values
through stylesheets.

| Token | Value | Intended use |
| --- | --- | --- |
| Primary | `#2563EB` | Primary actions and links |
| Primary dark | `#1D4ED8` | Hover/active primary actions |
| Secondary | `#0F172A` | Headings and dark elements |
| Background | `#F8FAFC` | Application background |
| Surface | `#FFFFFF` | Cards and panels |
| Text primary | `#0F172A` | Main text |
| Text secondary | `#64748B` | Supporting text |
| Border | `#E2E8F0` | Borders and separators |
| Success | `#16A34A` | Successful states |
| Warning | `#D97706` | Warning states |
| Danger | `#DC2626` | Errors and destructive actions |
| Info | `#0284C7` | Informational states |

```css
:root {
    --primary: #2563EB;
    --primary-dark: #1D4ED8;
    --secondary: #0F172A;
    --background: #F8FAFC;
    --surface: #FFFFFF;
    --text-primary: #0F172A;
    --text-secondary: #64748B;
    --border: #E2E8F0;
    --success: #16A34A;
    --warning: #D97706;
    --danger: #DC2626;
    --info: #0284C7;
    --radius-sm: 6px;
    --radius-md: 10px;
    --radius-lg: 14px;
    --radius-xl: 20px;
    --sidebar-width: 260px;
    --header-height: 70px;
}
```

## 3. Typography

Use Inter as the primary font, with sensible system fallbacks. Keep type and
line-height consistent and avoid unnecessarily large text.

| Element | Font size |
| --- | ---: |
| Page heading | 28px |
| Section heading | 20px |
| Card heading | 16px |
| Body text | 14px |
| Secondary text | 13px |
| Small labels | 12px |
| Button text | 14px |

Use weights 400 (regular), 500 (medium), 600 (semibold), and 700 (bold).

## 4. Authenticated application shell

Admin, teacher, and student pages should share a consistent dashboard shell:

- **Header:** 70px high, white, and separated by a bottom border. Include page
  title or breadcrumbs, contextual search where useful, notifications, user
  avatar/menu, and a mobile sidebar toggle.
- **Sidebar:** Fixed to the left on desktop, 260px wide, white with a subtle
  right border. Place the logo at the top, navigation links with icons, a clear
  light-blue active state, and the user profile area near the bottom. Collapse
  it on smaller screens.
- **Main content:** `#F8FAFC` background, 28px desktop padding, responsive
  smaller-screen padding, and a maximum content width of 1600px. Use consistent
  vertical spacing.
- **Footer:** Shared across authenticated dashboards.

Authentication screens use their own header/footer and must not inherit the
authenticated dashboard shell.

## 5. Authentication screens

Screens: login, forgot password, reset password, and email verification.

Use a centered card on a light-gray background, with a white surface, subtle
shadow, rounded corners, and blue primary action. The login form should provide
the logo, welcome heading and short description, email and password fields,
password visibility control, remember-me checkbox, forgot-password link, and
appropriate support or registration link.

Forms must have clearly visible labels, validation feedback, and recognizable
default, focused, invalid, disabled, loading, and successful states. Do not
present success unless the corresponding operation actually succeeded.

## 6. Role-specific dashboard experiences

### Admin

The admin overview should make system activity and management tasks easy to
scan. Include cards for total students, teachers, courses, lessons, active
assignments, and quiz attempts. Useful dashboard sections include recent
activity, course overview (title, instructor, student count, status), student
activity trends, and recent submissions with review status.

Navigation groups: Dashboard; Management (Students, Teachers); Learning
Management (Courses, Categories, Lessons); Assessments (Assignments, Quizzes,
Submissions); Certificates; Communication (Notifications); Analytics (Reports);
System (Settings, Profile, Logout).

### Teacher

Focus on course management, student progress, and assessment workflows. Show
My Courses, Total Students, Pending Submissions, Total Assignments, and Active
Quizzes. Course cards should show thumbnail, title, category, enrollment, status,
and an edit action. Include recent submissions (student, assignment, date,
review status, view action) and student performance (progress, quiz performance,
assignment completion).

Navigation groups: Dashboard; My Teaching (My Courses, Create Course, Course
Content, Lessons); Assessments (Assignments, Create Assignment, Submissions,
Quizzes); Students (Student List); Analytics (Course Performance); Account
(Profile, Settings, Logout).

### Student

Prioritize learning progress and direct access to enrolled courses. Show
Enrolled Courses, Completed Lessons, Pending Assignments, Completed Courses,
and Earned Certificates. Include a personalized welcome and learning summary,
Continue Learning, upcoming tasks (title, course, due date, status), and recent
activity (completed lessons, quiz results, announcements, certificates).

Course cards should show thumbnail, title, teacher, progress percentage and
bar, and a Continue Learning action.

Navigation groups: Dashboard; Learning (My Courses, Continue Learning);
Assessments (Assignments, Quizzes, Results); Achievements (Certificates);
Communication (Notifications); Account (Profile, Settings, Logout).

## 7. Course management and learning

A course should present its title, description, thumbnail, category, assigned
teacher, level, duration, status, and learning objectives. Its content hierarchy
is:

```text
Course
├── Section
│   ├── Lesson
│   ├── Lesson
│   └── Lesson
└── Section
    ├── Lesson
    ├── Quiz (optional)
    └── Assignment (optional)
```

Course authoring should organize fields into basic information, thumbnail,
description, sections, lessons, learning resources, course settings, and
publishing. Provide save-draft and publish actions with distinct behavior.

The learning view should provide course title and user controls, lesson content
(including a video player where applicable), lesson title and description,
resources, previous/next lesson controls, a mark-complete action, and a course
content sidebar with completion indicators. On mobile, make the lesson sidebar
a collapsible panel.

## 8. Assignments, quizzes, results, and certificates

### Assignments

- Teacher workflow: title, instructions, course and optional section/lesson,
  attachments, deadline, maximum marks, submissions, and grading.
- Student workflow: instructions, downloadable resources, deadline, file
  submission, status, grade, and feedback.
- Status labels: Pending, Submitted, Under Review, Reviewed, and Late.

### Quizzes and examinations

Teachers should be able to create quizzes with multiple-choice, true/false, and
short-answer questions; assign marks and passing percentage; set time limits;
and publish. The student quiz view should include instructions, question
navigation, answer controls, remaining time, progress, and a submit action with
confirmation.

Results should show total and obtained marks, percentage, permitted correct
answers, pass/fail status, and attempt date.

### Certificates

Use a professional, premium certificate design with DameosAI branding, student
and course names, completion date, certificate ID, authorized signature, and
verification information. Provide download and print functionality.

## 9. Reusable components and visual patterns

Store new reusable PHP view components in `assets/component/` according to
`md/structure.md`. Shared component types include:

- Global: header, footer, sidebar, breadcrumbs, page title, search, notification
  and user menus, modal/confirmation dialog, toast, pagination, empty state, and
  loading state.
- Dashboard: statistic cards, course cards, tables, progress bars, activity
  lists, status badges, and charts.
- Forms: text input, textarea, select, file upload, date picker, checkbox, radio
  button, and validation message.

Reuse components across roles when behavior and presentation are genuinely
shared; do not create divergent dashboard shells or duplicate components.

### Buttons

- Primary: blue background, white text, medium weight, rounded corners, darker
  hover state.
- Secondary: white background, gray border, dark text.
- Danger: red or subtle red styling for destructive actions.
- Heights: small 32px, medium 40px, large 46px.

### Cards and tables

Cards use a white surface, 1px light border, 12–14px radius, approximately
20px padding, and only a subtle shadow when useful. Tables need clear headings,
consistent row heights, light horizontal separators, hover feedback, status
badges, action menus, and pagination. On narrow screens, make tables horizontally
scrollable or transform them into readable stacked layouts.

## 10. Responsive behavior

| Breakpoint | Width | Guidance |
| --- | --- | --- |
| Mobile | 320–767px | Collapsible sidebar, compact header, single-column cards, touch-friendly controls, responsive forms, mobile-friendly tables |
| Tablet | 768–1023px | Collapsible sidebar, suitable two-column cards, responsive navigation |
| Desktop | 1024px and above | Full sidebar, multi-column dashboards, expanded tables, comfortable spacing |

Ensure content remains usable at narrow widths and controls have adequate
touch targets.

## 11. Interaction, icons, and motion

Use vanilla JavaScript for sidebar toggles, dropdowns, modals, toast messages,
password visibility, client-side form feedback, tabs, search/filtering,
pagination, file previews, quiz navigation, and progress updates. Any server
operation must reflect its actual result and report errors explicitly.

Use Lucide icons consistently, preferably 18–20px. Suggested mappings include:
Layout Dashboard, Users, Graduation Cap, Book Open, Clipboard List, File
Question, Award, Bell, Settings, User Round, and Log Out.

Keep motion subtle: hover and dropdown transitions around 150ms, modal
transitions around 200ms, with optional subtle page transitions. Respect
`prefers-reduced-motion`.

## 12. Optional dark mode

Dark mode is an optional future feature, not a prerequisite for the initial
design. If implemented, use tokens rather than one-off overrides. Suggested
values: background `#0F172A`, surface `#1E293B`, primary `#3B82F6`, text
`#F8FAFC`, secondary text `#94A3B8`, and border `#334155`.

## 13. Accessibility

- Use semantic HTML and associate labels with form fields.
- Maintain sufficient text and control contrast.
- Make all actions keyboard-operable with visible focus indicators.
- Provide useful alternative text for meaningful images.
- Do not use color as the only way to communicate status.
- Implement accessible modal focus and dismissal behavior.
- Ensure screen-reader names and state announcements for interactive controls.
- Honor reduced-motion preferences.

## 14. Design rules for implementation and AI assistants

1. Treat this document as the design specification, not proof that the code
   already implements these features. Inspect the relevant PHP, CSS, and
   JavaScript before describing or extending existing behavior.
2. Keep authenticated dashboard shells consistent across admin, teacher, and
   student pages. Keep authentication screens separate.
3. Centralize shared styles in `assets/css/style.css` and auth styles in
   `assets/css/auth.css`; centralize general and auth interactions in
   `assets/js/script.js` and `assets/js/auth.js`, respectively.
4. Use shared PHP components from `assets/component/` and inspect existing
   `assets/php/` includes before duplicating or relocating any component.
5. Use the design tokens, typography, spacing, responsive behavior, and states
   consistently. Make every page responsive and every interactive control
   functional.
6. Provide clear loading, empty, success, and error states. Do not fabricate
   data, successful operations, or backend capabilities to make a screen look
   complete.
7. Preserve the project's PHP, HTML, CSS, and vanilla-JavaScript direction
   unless a deliberate project change says otherwise.

## 15. Design goal

The intended result is a clean, modern, minimal, intelligent, technology-driven
educational SaaS experience: professional for administrators, efficient for
teachers, engaging for students, and consistent across devices.

**DameosAI — Experience the Science of Clean Code.**