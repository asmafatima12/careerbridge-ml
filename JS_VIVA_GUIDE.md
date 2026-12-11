# CareerBridge – JavaScript Activity Manual: Where and How (Viva Guide)

All JavaScript lives in **`script.js`** (project root). It is linked once, in the shared footer
function `cb_footer()` in `includes/init.php`, so it is loaded on **every page**. Each function
quietly does nothing on pages that do not have its elements. The file is divided into sections
with the same numbers as the manual's tasks.

Load order (end of every page): Bootstrap JS → **jQuery 3.6.0** → **script.js**.

Styles for the JavaScript features are at the bottom of `style.css` (section "JAVASCRIPT ENHANCEMENTS").

---

## Main objectives of the manual

| Objective | Where in the project |
|---|---|
| DOM manipulation | Dashboard checklist & tip changer, resume-builder rows, password show/hide, quick-start result |
| Forms with validation | Login, Sign Up, Contact, Apply, Company Profile, Resume Builder (+ quick-start form, checklist input) |
| Event listeners | Career-field chips (index), pin cards, keyboard shortcuts, live typing, scroll |
| Animations / third-party library | requestAnimationFrame counters + rocket, CSS-class animations, **jQuery** |

---

## Task 1 – Set up JavaScript

| Manual item | Where | How |
|---|---|---|
| Link `script.js` | `includes/init.php` → `cb_footer()` | `<script src="script.js"></script>` placed just before `</body>` on every page |
| Inline JavaScript alert on load | `index.php` (bottom, after `cb_footer()`) | `alert('Welcome to CareerBridge!')`. Shown **once per browser session** (uses `sessionStorage`) so it does not annoy users on every reload |

## Task 2 – Manipulating the DOM

| Activity | Where | Function in `script.js` | How |
|---|---|---|---|
| Change text on button click | **Student Dashboard** → "Change Tip" button | `initTipBox()` | Click moves to the next object in the `careerTips` array and sets `title.textContent` / `text.textContent` |
| Add / remove elements | **Student Dashboard** → "Job-search to-do list" | `initTodo()` | Builds `<li>`, `<label>`, `<input>`, `<button>` with `createElement` + `appendChild`; removing re-renders the list |
| Add / remove elements | **Resume Builder** → "Add another education / experience / project" + "Remove last" | `initResumeRows()` | `cloneNode(true)` of the last row, empties the fields, renumbers the title, `appendChild`; "Remove last" uses `removeChild`. Max rows = 6 / 5 / 6 (same limit in PHP: `$edu_max` etc.) |
| Toggle visibility | **Student Dashboard** → "Hide tip / Show tip" | `initTipBox()` | jQuery `slideToggle()` (see Task 9) |
| Toggle visibility / change attribute | **Login & Sign Up** → eye button on password fields | `initPasswordHelpers()` | Click switches `input.type` between `password` and `text` and swaps the icon |
| Create elements for messages | Everywhere | `toast()`, `setError()` | Creates a message `<div>` and adds it to the page |

*Already in your project before:* `schedule-interview.php` shows/hides the "Meeting link" or "Location" field depending on the Interview Type (`hidden` property).

## Task 3 – Handling user input

| Manual item | Where | How |
|---|---|---|
| Form → greeting message | **Home page (`index.php`)** → "Try it now" section, form `#userForm`, output `#greeting` | `initQuickStart()`. `submit` listener uses `event.preventDefault()` (no page reload), reads `.value` of the fields and writes the message |
| Activity: more fields + manipulate / validate | Same form has **name + career field + experience level** | `formatName()` trims, collapses spaces and capitalises each word ("  aYESHA   khan " → "Ayesha Khan"). Validation by the Task 7 engine |

Security note for viva: the name is inserted with `textContent` / `createTextNode`, **not** `innerHTML`, so typing `<script>` cannot inject code (the manual's sample uses `innerHTML`; this is the safer version).

## Task 4 – Event listeners

| Event | Where | Function | What happens |
|---|---|---|---|
| `mouseover` / `mouseout` | **Home page** → career-field chips | `initFieldChips()` | Chip lifts and highlights, hint line below changes to "Explore Nursing jobs…", resets on mouse-out |
| `click` | Same chips | `initFieldChips()` | Selects / deselects a field (`push` / `splice` on an array) and shows "Selected (2): …" |
| `keydown` | Same chips | `initFieldChips()` | Enter / Space select a chip (keyboard accessibility) |
| `dblclick` | **Jobs, Internships, Companies** cards | `initPinCards()` | Double-click pins / unpins a card (gold border + "Pinned"). Stored in `localStorage` |
| `keydown` (global) | Listing pages | `initKeyboardShortcuts()` | `/` jumps to the search box, `Esc` clears it |
| `keydown` / `keyup` | **Login & Sign Up** password fields | `initPasswordHelpers()` | "Caps Lock is on" warning using `getModifierState('CapsLock')` |
| `input` | Contact message, signup password, listing search boxes | `initMessageCounter()`, strength meter, `initLiveFilter()` | Live character counter, strength meter, live filtering |
| `submit` / `blur` / `change` | All forms | `attachValidation()` | Validation (Task 7) |
| `scroll` | All pages | `initScrollEffects()` | Progress bar at the top + back-to-top button |

*Already in your project before:* `manage-applicants.php` uses `input` / `change` events for search and filters; `post-job.php` uses a `submit` listener for the deadline check.

## Task 5 – Control structures and loops

| Manual item | Where | How |
|---|---|---|
| `if / else if / else` by time of day | **Home page heading** (`#timeGreeting`) and **dashboards** ("Good Morning, Ali!") | `getTimeGreeting()` – same logic as the manual: `< 12` Morning, `< 18` Afternoon, else Evening |
| `switch` for scenarios | Quick-start form (`switch (levelKey)` gives different advice for beginner / intermediate / experienced) and global keyboard handler (`switch (e.key)`) | `initQuickStart()`, `initKeyboardShortcuts()` |
| Loops that generate content | **for** loop builds the career-field `<option>` list (`initQuickStart`); **for** loop builds the password-rule checklist (`initPasswordHelpers`); **forEach** builds the to-do `<li>` items (`initTodo`); **while** loop pads counter numbers (`countUp`) | |

## Task 6 – Arrays and objects

| Where | Data structure | Methods shown |
|---|---|---|
| Top of `script.js` | `careerFields` (array of strings), `careerTips` (array of objects `{title, text}`), `levels` (object of objects) | indexing, `%` wrap-around |
| **Student Dashboard** checklist (`initTodo`) | `tasks` = array of objects `{text, done}` | **`push()`** Add (end), **`unshift()`** Add (top), **`pop()`** Remove last, **`shift()`** Remove first, **`splice()`** delete one item, **`filter()`** Clear completed, `some()` duplicate check, `forEach()` render |
| Career-field chips | `selected` array | `push`, `splice`, `indexOf`, `join` |
| Pinned cards | `pinned` array of links | `push`, `splice`, `indexOf` |

The checklist is saved with `localStorage` (one list per logged-in user, key `cb_todo_<userId>`).

## Task 7 – Form validation

One small validation engine, `attachValidation(formId, rules)`, used by every form. A rule is a function
that returns `''` (OK) or an error message. Errors appear in red under the field (Bootstrap `is-invalid`),
are cleared live while typing, the form shakes, the first bad field gets focus, and the server only receives valid data.
Forms have `novalidate` so our own messages are shown instead of the browser's default bubbles.

| Form (page) | Fields validated |
|---|---|
| Login (`login.php`, `#loginForm`) | email required + format, password required |
| Sign Up (`signup.php`, `#signupForm`) | name (required, ≥2, letters only), email format, **password ≥ 6 + live strength meter**, **confirm password must match**, terms checkbox |
| Contact (`contact.php`, `#contactForm`) | name, email, subject ≥ 3, message ≥ 10 + live counter (max 1000) |
| Apply (`apply.php`, `#applyForm`) | **phone number format**, expected salary numeric, education, skills, **resume file type (pdf/doc/docx) and size (≤ 3 MB)**; resume optional if one is already saved |
| Company Profile (`company-profile.php`, `#companyForm`) | name, industry, email, optional phone / **website URL** / **founded year range**, **logo type + size (≤ 2 MB)** |
| Resume Builder (`resume-builder.php`, `#resumeForm`) | name, email, phone, first education degree, **at least 3 comma-separated skills** |
| Quick-start (`index.php`) / checklist input (dashboard) | name / field / level; task text (required, ≥3, no duplicates, max 15) |

*Already in your project before:* `post-job.php` blocks past application deadlines; `schedule-interview.php` uses `reportValidity()`.

**Important viva point:** JavaScript validation is only for user experience. **PHP still validates everything on the server** (`filter_var`, `password_verify`, file checks, CSRF token) because a user can switch JavaScript off.

## Task 8 – Animation

| Animation | Where | How |
|---|---|---|
| Move an element (manual's `move()` example) | **Home page** → rocket on "Your career journey" | `animateMove()` uses `requestAnimationFrame` with easing; the rocket flies to 15 % / 55 % / 92 % after the quick-start form is submitted (click-triggered) |
| Counting numbers | Statistic boxes on home, dashboards, My Applications | `countUp()` – `requestAnimationFrame`, starts when the box scrolls into view (`IntersectionObserver`) |
| Hover animation | Career-field chips | JS adds / removes class `is-hover` on `mouseover` / `mouseout`; CSS animates it |
| Event-triggered CSS animations | Invalid form → shake; "Change Tip" → fade-in; new resume row → slide-in | JS adds a class (`cb-shake`, `cb-flip`, `cb-row-in`); `@keyframes` are in `style.css` |
| Scroll progress bar | Top of every page | `scroll` event sets the bar width |
| Respect user settings | All | If the OS has "reduce motion" on, animations are skipped (`prefers-reduced-motion`) |

## Task 9 – JavaScript library (jQuery 3.6.0)

Loaded from `https://code.jquery.com/jquery-3.6.0.min.js` (the same URL as the manual) in `cb_footer()`.
If it cannot load, every feature has a plain-JavaScript fallback.

| jQuery feature | Where | Why it is simpler than plain JS |
|---|---|---|
| `slideToggle()` hide / show | Dashboard "Hide tip" | One call replaces manual height / display handling |
| `fadeIn()` / `fadeOut()` / `delay()` | Toast messages; back-to-top button | Built-in animation queue |
| `animate({scrollTop: 0})` | Back-to-top button | Smooth scrolling in one line |
| `$(selector).filter / map / each / toggle` | **Live search on Jobs, Internships and Companies** (`initLiveFilter`) | One chain selects all cards, tests the text and shows / hides each; also builds the "no results" element with `$('<div>…')` |

Example to quote: plain JS `document.getElementById('x').style.display='none'` vs jQuery `$('#x').hide()`.

---

## Likely viva questions – short answers

* **`innerHTML` vs `textContent`?** `innerHTML` parses HTML (risky with user text); `textContent` treats it as plain text (safe).
* **Why `event.preventDefault()`?** Stops the browser's default action (form submit / page reload) so JavaScript can handle it.
* **What is event delegation?** One listener on the parent (`#todoList`) handles clicks of many children (checkboxes, delete buttons), even ones created later.
* **Why is everything inside `(function(){ … })()`?** Keeps variables private so they do not clash with the inline scripts on other pages.
* **`push / pop / shift / unshift / splice`?** End-add / end-remove / start-remove / start-add / remove-or-insert at any position.
* **Why `requestAnimationFrame` and not `setInterval`?** It runs in sync with the screen refresh, is smoother and pauses in background tabs.
* **Why also validate on the server?** JavaScript can be disabled or bypassed; the server is the real security.
* **`localStorage`?** Browser storage that survives refresh; used for the checklist and pinned cards.
* **`const / let / var`?** `const` cannot be reassigned, `let` is block-scoped; `script.js` avoids global variables.

## How to test quickly (XAMPP running)

1. Home page: see the welcome alert → hover / click the career fields → fill "Try it now" (also try empty / wrong values) → watch the rocket.
2. Sign Up: submit empty → red messages; type a password → strength meter; eye icon; Caps Lock.
3. Student dashboard (log in as student): Change Tip, Hide tip, checklist buttons.
4. Resume Builder: "Add another…" / "Remove last", then submit with missing data.
5. Jobs page: type in the search box (live filter), press `/` and `Esc`, double-click a card.
6. Apply page: wrong phone, wrong file type.
