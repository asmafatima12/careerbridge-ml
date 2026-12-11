/* =====================================================================
   CareerBridge - script.js
   One JavaScript file linked on EVERY page (see cb_footer() in
   includes/init.php). Each section below is one task from the
   "JavaScript guidance and activity manual".

   TASK 1  Set up JavaScript ........ script.js linked in footer + inline alert (index.php)
   TASK 2  Manipulating the DOM ..... change text, add/remove elements, toggle visibility
   TASK 3  Handling user input ...... Quick-start form (index.php)
   TASK 4  Event listeners .......... mouseover/out, click, dblclick, keydown, input, scroll
   TASK 5  Control structures ....... if/else, switch, for / forEach / while loops
   TASK 6  Arrays and objects ....... checklist (push/pop/shift/unshift/splice), tips, fields
   TASK 7  Form validation .......... login, signup, contact, apply, company, resume forms
   TASK 8  Animation ................ requestAnimationFrame (counters, rocket), CSS classes
   TASK 9  JavaScript library ....... jQuery (hide/show, fade, slide, animate, filter)

   Everything is wrapped in one function so no variable leaks into the
   global scope (other pages have their own inline <script> blocks).
   ===================================================================== */
(function () {
    'use strict';

    /* ------------------------------------------------------------------
       Small helpers used by many tasks
       ------------------------------------------------------------------ */
    var $ = window.jQuery;                       // Task 9 library (undefined if the CDN is blocked)
    var hasJQ = typeof $ === 'function';
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function qs(selector, root) { return (root || document).querySelector(selector); }
    function qsa(selector, root) { return Array.prototype.slice.call((root || document).querySelectorAll(selector)); }
    function on(el, type, handler) { if (el) { el.addEventListener(type, handler); } }

    /* localStorage wrapped in try/catch (private mode / blocked storage must not break the page) */
    function saveData(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch (err) { /* ignore */ } }
    function loadData(key) { try { return JSON.parse(localStorage.getItem(key)); } catch (err) { return null; } }

    /* A small message that appears bottom-right and fades away (jQuery fadeIn / fadeOut = Task 9) */
    function toast(message, type) {
        var box = qs('#cbToasts');
        if (!box) {                                         // Task 2: create an element + add it to the DOM
            box = document.createElement('div');
            box.id = 'cbToasts';
            box.setAttribute('aria-live', 'polite');
            document.body.appendChild(box);
        }
        var t = document.createElement('div');
        t.className = 'cb-toast cb-toast-' + (type || 'info');
        t.textContent = message;                            // textContent (not innerHTML) = safe for any text
        box.appendChild(t);
        if (hasJQ) {
            $(t).hide().fadeIn(200).delay(2600).fadeOut(400, function () { $(this).remove(); });
        } else {
            setTimeout(function () { if (t.parentNode) { t.parentNode.removeChild(t); } }, 3000);
        }
    }


    /* ==================================================================
       TASK 6 - ARRAYS AND OBJECTS (data used by the other tasks)
       ================================================================== */

    /* array of strings */
    var careerFields = ['Software Development', 'Accounting & Finance', 'Medical & Healthcare', 'Nursing', 'Teaching & Training',
        'Sales & Marketing', 'Graphic Design', 'Civil Engineering', 'Human Resources', 'Customer Service', 'Law & Legal',
        'Hospitality & Tourism', 'Supply Chain & Logistics', 'Agriculture'];

    /* array of objects: every tip has a title and a text */
    var careerTips = [
        { title: 'Small steps lead to big opportunities.', text: 'Keep your resume updated, apply for relevant positions, and continue developing skills employers value.' },
        { title: 'Tailor every application.', text: 'Read the job description and mirror its keywords in your resume and cover letter. One size does not fit all.' },
        { title: 'Prepare three stories.', text: 'For interviews, keep three short examples ready: a success, a challenge you solved, and a time you worked in a team.' },
        { title: 'Follow up politely.', text: 'A short thank-you message within 24 hours after an interview keeps you fresh in the recruiter\'s mind.' },
        { title: 'Learn one new skill a month.', text: 'Even 20 minutes a day on a course or a project adds up to a visible advantage in a year.' },
        { title: 'Check your online profile.', text: 'Recruiters search your name. Make sure your LinkedIn photo, headline and summary are professional and up to date.' }
    ];

    /* object: the experience levels used by the Quick-start form (Task 3 / 5 / 8) */
    var levels = {
        beginner:     { label: 'Beginner',     position: 15, step: 'Start with an internship and build your resume with our Resume Builder.' },
        intermediate: { label: 'Intermediate', position: 55, step: 'Apply for jobs in your field and keep your skills up to date.' },
        expert:       { label: 'Experienced',  position: 92, step: 'Look for senior roles, or hire and mentor others as a recruiter.' }
    };


    /* ==================================================================
       TASK 5 - CONTROL STRUCTURES: greeting that depends on the time of day
       ================================================================== */
    function getTimeGreeting() {
        var hours = new Date().getHours();
        var greeting;
        if (hours < 12) {                 // if / else if / else exactly like the manual
            greeting = 'Good Morning';
        } else if (hours < 18) {
            greeting = 'Good Afternoon';
        } else {
            greeting = 'Good Evening';
        }
        return greeting;
    }

    function initTimeGreeting() {
        var greeting = getTimeGreeting();
        var heading = qs('#timeGreeting');                        // index.php Quick-start heading
        if (heading) { heading.textContent = greeting + '! Welcome to CareerBridge.'; }
        qsa('.js-time-greeting').forEach(function (el) { el.textContent = greeting; });   // dashboards: "Good Morning, Ali!"
    }


    /* ==================================================================
       TASK 8 - ANIMATION (requestAnimationFrame)
       ================================================================== */

    /* Moves an element along its track (left: 0% -> 100%) with easing - the manual's "move()" example, but smoother */
    function animateMove(el, toPercent, duration) {
        if (reduceMotion) { el.style.left = toPercent + '%'; el._pos = toPercent; return; }
        if (el._raf) { cancelAnimationFrame(el._raf); }            // stop an animation that is still running
        var from = typeof el._pos === 'number' ? el._pos : 0;
        var startTime = null;
        function step(timestamp) {
            if (startTime === null) { startTime = timestamp; }
            var progress = Math.min((timestamp - startTime) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);              // ease-out
            el._pos = from + (toPercent - from) * eased;
            el.style.left = el._pos + '%';
            if (progress < 1) { el._raf = requestAnimationFrame(step); } else { el._raf = null; }
        }
        el._raf = requestAnimationFrame(step);
    }

    /* Counts a number up from 0 (used for the statistic boxes) */
    function countUp(el, target, width) {
        var duration = 900;
        var startTime = null;
        function pad(n) { var s = String(n); while (s.length < width) { s = '0' + s; } return s; }   // while loop (Task 5): keeps "05" style
        if (reduceMotion || target === 0) { el.textContent = pad(target); return; }
        function step(timestamp) {
            if (startTime === null) { startTime = timestamp; }
            var progress = Math.min((timestamp - startTime) / duration, 1);
            el.textContent = pad(Math.round(target * (1 - Math.pow(1 - progress, 3))));
            if (progress < 1) { requestAnimationFrame(step); }
        }
        requestAnimationFrame(step);
    }

    function initCounters() {
        var els = qsa('.cb-stat strong, .cb-stat-tile h2, .cb-stat-tile strong').filter(function (el) {
            return /^\d+$/.test(el.textContent.trim());
        });
        if (!els.length) { return; }
        function run(el) {
            var text = el.textContent.trim();                       // read the number NOW (other scripts may update it first)
            countUp(el, parseInt(text, 10), text.charAt(0) === '0' ? text.length : 1);
        }
        if (!('IntersectionObserver' in window)) { return; }        // old browser: leave the numbers as they are
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) { io.unobserve(entry.target); run(entry.target); }
            });
        }, { threshold: 0.4 });
        els.forEach(function (el) { io.observe(el); });
    }

    /* A CSS animation that is restarted from JavaScript (invalid form -> the card shakes) */
    function shake(el) {
        el.classList.remove('cb-shake');
        void el.offsetWidth;                                       // force the browser to restart the animation
        el.classList.add('cb-shake');
        setTimeout(function () { el.classList.remove('cb-shake'); }, 600);
    }

    /* Thin progress bar at the top + "back to top" button (jQuery fade / animate = Task 9) */
    function initScrollEffects() {
        var bar = qs('#cbScrollBar');
        var btn = qs('#backToTop');
        var btnVisible = false;
        function onScroll() {
            var root = document.documentElement;
            var max = root.scrollHeight - root.clientHeight;
            if (bar) { bar.style.width = (max > 0 ? (root.scrollTop / max) * 100 : 0) + '%'; }
            var shouldShow = root.scrollTop > 400;
            if (btn && shouldShow !== btnVisible) {                 // only react when the state really changes
                btnVisible = shouldShow;
                if (hasJQ) { $(btn)[shouldShow ? 'fadeIn' : 'fadeOut'](200); } else { btn.style.display = shouldShow ? 'block' : 'none'; }
            }
        }
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
        if (btn) {
            btn.style.display = 'none';
            on(btn, 'click', function () {
                if (hasJQ) {
                    var $root = $('html, body');
                    $('html').css('scroll-behavior', 'auto');       // CSS smooth-scroll would fight jQuery's animation
                    $root.stop(true).animate({ scrollTop: 0 }, 500, function () { $('html').css('scroll-behavior', ''); });
                } else {
                    window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
                }
            });
        }
    }


    /* ==================================================================
       TASK 7 - FORM VALIDATION
       A tiny validation engine: every field has a list of rule functions.
       A rule gets (value, element) and returns '' (OK) or an error message.
       ================================================================== */
    var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    var PHONE_RE = /^[0-9+\-\s()]{7,20}$/;               // same pattern the PHP server uses
    var NAME_RE = /^[A-Za-z\u00C0-\u024F\u0600-\u06FF][A-Za-z\u00C0-\u024F\u0600-\u06FF' .\-]*$/;

    function required(message) {
        return function (value, el) {
            if (el.type === 'checkbox') { return el.checked ? '' : message; }
            if (el.type === 'file') { return el.files && el.files.length ? '' : message; }
            return value.trim() === '' ? message : '';
        };
    }
    function minLen(n, message) { return function (value) { var v = value.trim(); return v !== '' && v.length < n ? message : ''; }; }
    function pattern(re, message) { return function (value) { var v = value.trim(); return v !== '' && !re.test(v) ? message : ''; }; }
    function matches(selector, message) {
        return function (value) { var other = qs(selector); return value !== '' && other && value !== other.value ? message : ''; };
    }
    function phoneRule(message) {
        return function (value) {
            var v = value.trim();
            if (v === '') { return ''; }
            var digits = v.replace(/\D/g, '');
            return (!PHONE_RE.test(v) || digits.length < 7 || digits.length > 15) ? message : '';
        };
    }
    function yearRange(min, max, message) {
        return function (value) { var v = value.trim(); if (v === '') { return ''; } var n = Number(v); return (isNaN(n) || n < min || n > max) ? message : ''; };
    }
    function fileRule(extensions, maxMB, message) {
        return function (value, el) {
            if (!el.files || !el.files.length) { return ''; }
            var file = el.files[0];
            var ext = file.name.split('.').pop().toLowerCase();
            return (extensions.indexOf(ext) === -1 || file.size > maxMB * 1024 * 1024) ? message : '';
        };
    }
    function commaCount(n, message) {
        return function (value) {
            var items = value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
            return items.length < n ? message : '';
        };
    }

    /* where the red message goes: after the input group / password wrapper / checkbox row, or right after the input */
    function holderOf(el) { return el.closest('.input-group, .cb-pw-wrap, .form-check') || el; }

    function setError(el, message) {
        var holder = holderOf(el);
        var fb = holder.nextElementSibling;
        if (!fb || !fb.classList.contains('cb-feedback')) {
            fb = document.createElement('div');
            fb.className = 'cb-feedback invalid-feedback d-block';
            fb.setAttribute('role', 'alert');
            holder.parentNode.insertBefore(fb, holder.nextSibling);
        }
        fb.textContent = message;
        el.classList.remove('is-valid');
        el.classList.add('is-invalid');
        el.setAttribute('aria-invalid', 'true');
    }
    function clearError(el, markValid) {
        var holder = holderOf(el);
        var fb = holder.nextElementSibling;
        if (fb && fb.classList.contains('cb-feedback')) { fb.parentNode.removeChild(fb); }
        el.classList.remove('is-invalid');
        el.removeAttribute('aria-invalid');
        if (markValid && el.value !== '' && el.type !== 'file' && el.type !== 'checkbox') { el.classList.add('is-valid'); } else { el.classList.remove('is-valid'); }
    }

    /* run all rules of one field; show/clear the message; return true if valid */
    function checkField(entry) {
        var value = entry.el.value;
        for (var i = 0; i < entry.rules.length; i++) {              // loop over the rules, stop at the first error
            var message = entry.rules[i](value, entry.el);
            if (message) { setError(entry.el, message); return false; }
        }
        clearError(entry.el, true);
        return true;
    }

    /* connect a form to its rules.  config = [ [cssSelector, [rules...]], ... ]
       options.onValid(event) -> called instead of a normal submit (used by the Quick-start form) */
    function attachValidation(formId, config, options) {
        var form = document.getElementById(formId);
        if (!form) { return; }
        options = options || {};
        var entries = [];
        config.forEach(function (item) {
            var el = qs(item[0], form);
            if (el) { entries.push({ el: el, rules: item[1] }); }
        });

        entries.forEach(function (entry) {
            var type = entry.el.type;
            var liveEvent = (type === 'checkbox' || type === 'file' || entry.el.tagName === 'SELECT') ? 'change' : 'input';
            on(entry.el, 'blur', function () { if (entry.el.value !== '' || entry.el.classList.contains('is-invalid')) { checkField(entry); } });
            on(entry.el, liveEvent, function () {
                if (entry.el.classList.contains('is-invalid') || liveEvent === 'change') { checkField(entry); }   // re-check while typing once an error is shown
            });
        });
        /* if one field depends on another (confirm password) re-check it when the other changes */
        entries.forEach(function (entry) {
            if (entry.el.id === 'signup-password') {
                on(entry.el, 'input', function () {
                    var confirm = entries.filter(function (e) { return e.el.id === 'signup-confirm'; })[0];
                    if (confirm && confirm.el.value !== '') { checkField(confirm); }
                });
            }
        });

        on(form, 'submit', function (event) {
            var invalid = entries.filter(function (entry) { return !checkField(entry); });
            if (invalid.length > 0) {
                event.preventDefault();                              // stop the form from being sent
                shake(form);
                invalid[0].el.focus();
                toast('Please fix ' + invalid.length + (invalid.length === 1 ? ' field' : ' fields') + ' and try again.', 'error');
                return;
            }
            if (options.onValid) { event.preventDefault(); options.onValid(event); return; }
            var submitBtn = qs('button[type="submit"]', form);       // block double-clicks (class only: a disabled button would not be sent)
            if (submitBtn) { submitBtn.classList.add('disabled'); submitBtn.setAttribute('aria-busy', 'true'); }
        });
    }

    /* coming back with the browser "Back" button must not leave a blocked button */
    window.addEventListener('pageshow', function () {
        qsa('button[aria-busy="true"]').forEach(function (b) { b.classList.remove('disabled'); b.removeAttribute('aria-busy'); });
    });

    /* ---- the rules of every form in the project ---- */
    function initFormValidation() {
        attachValidation('loginForm', [
            ['#login-email', [required('Email is required.'), pattern(EMAIL_RE, 'Enter a valid email like name@example.com.')]],
            ['#login-password', [required('Password is required.')]]
        ]);

        attachValidation('signupForm', [
            ['#signup-name', [required('Full name is required.'), minLen(2, 'Name must be at least 2 characters.'),
                pattern(NAME_RE, 'Name can only contain letters, spaces, dots, hyphens and apostrophes.')]],
            ['#signup-email', [required('Email is required.'), pattern(EMAIL_RE, 'Enter a valid email like name@example.com.')]],
            ['#signup-password', [required('Password is required.'), minLen(6, 'Password must be at least 6 characters long.')]],
            ['#signup-confirm', [required('Please confirm your password.'), matches('#signup-password', 'Passwords do not match.')]],
            ['#terms', [required('You must accept the terms and privacy policy.')]]
        ]);

        attachValidation('contactForm', [
            ['#contact-name', [required('Full name is required.'), minLen(2, 'Name must be at least 2 characters.')]],
            ['#contact-email', [required('Email is required.'), pattern(EMAIL_RE, 'Enter a valid email like name@example.com.')]],
            ['#contact-subject', [required('Subject is required.'), minLen(3, 'Subject must be at least 3 characters.')]],
            ['#contact-message', [required('Message is required.'), minLen(10, 'Please write at least 10 characters so we can help you.')]]
        ]);

        attachValidation('applyForm', [
            ['#phone', [required('Phone number is required.'), phoneRule('Enter a valid phone number, e.g. +92 300 1234567.')]],
            ['#expected_salary', [pattern(/^[0-9][0-9,.\s]*$/, 'Use numbers only, e.g. 80000.')]],
            ['#education', [required('Education is required.'), minLen(5, 'Please describe your education (at least 5 characters).')]],
            ['#skills', [required('Skills are required.'), minLen(3, 'Please list at least one skill.')]],
            ['#resume', [
                function (value, el) {                               // a saved resume can be re-used, otherwise a file is needed
                    var hasSaved = el.form && el.form.getAttribute('data-has-resume') === '1';
                    return (hasSaved || (el.files && el.files.length)) ? '' : 'Please upload your resume (PDF, DOC or DOCX).';
                },
                fileRule(['pdf', 'doc', 'docx'], 3, 'Resume must be a PDF, DOC or DOCX file under 3 MB.')
            ]]
        ]);

        attachValidation('companyForm', [
            ['#companyName', [required('Company name is required.'), minLen(2, 'Company name must be at least 2 characters.')]],
            ['#industry', [required('Please select an industry.')]],
            ['#companyEmail', [required('Company email is required.'), pattern(EMAIL_RE, 'Enter a valid email like hr@company.com.')]],
            ['#companyPhone', [phoneRule('Enter a valid phone number, e.g. +92 300 1234567.')]],
            ['#companyWebsite', [pattern(/^https?:\/\/[^\s.]+\.[^\s]{2,}$/i, 'Website must start with http:// or https://')]],
            ['#location', [required('Location is required.')]],
            ['#foundedYear', [yearRange(1800, new Date().getFullYear(), 'Enter a year between 1800 and ' + new Date().getFullYear() + '.')]],
            ['#companyLogo', [fileRule(['jpg', 'jpeg', 'png', 'webp'], 2, 'Logo must be a JPG, PNG or WEBP image under 2 MB.')]]
        ]);

        attachValidation('resumeForm', [
            ['[name="full_name"]', [required('Full name is required.')]],
            ['[name="email"]', [required('Email is required.'), pattern(EMAIL_RE, 'Enter a valid email like name@example.com.')]],
            ['[name="phone"]', [required('Phone number is required.'), phoneRule('Enter a valid phone number, e.g. +92 300 1234567.')]],
            ['[name="edu[degree][]"]', [required('Add at least one education entry (degree).')]],
            ['[name="skills"]', [required('Skills are required.'), commaCount(3, 'Add at least 3 skills separated by commas.')]]
        ]);
    }

    /* ---- extra helpers for the password fields (Tasks 2, 4, 5) ---- */
    function initPasswordHelpers() {
        qsa('input[type="password"]').forEach(function (input) {
            /* Task 2: create a button and add it to the DOM; clicking it changes an attribute (type) and the icon */
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('aria-label', 'Show password');
            btn.innerHTML = '<i class="fa-solid fa-eye"></i>';
            var group = input.closest('.input-group');
            if (group) {
                btn.className = 'btn btn-outline-secondary cb-pw-btn';
                group.appendChild(btn);
            } else {
                var wrap = document.createElement('div');
                wrap.className = 'cb-pw-wrap';
                input.parentNode.insertBefore(wrap, input);
                wrap.appendChild(input);
                btn.className = 'cb-pw-toggle';
                wrap.appendChild(btn);
            }
            on(btn, 'click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.firstChild.className = show ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });

            /* Task 4 (keydown): warn when Caps Lock is on */
            var caps = document.createElement('div');
            caps.className = 'cb-caps small';
            caps.hidden = true;
            caps.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i>Caps Lock is on';
            holderOf(input).parentNode.insertBefore(caps, holderOf(input).nextSibling);
            function checkCaps(e) { if (e.getModifierState) { caps.hidden = !e.getModifierState('CapsLock'); } }
            on(input, 'keydown', checkCaps);
            on(input, 'keyup', checkCaps);
            on(input, 'blur', function () { caps.hidden = true; });
        });

        /* Task 5 + 6: password strength meter. The rules are an ARRAY of OBJECTS, the checklist is created with a FOR loop */
        var pw = qs('#signup-password');
        if (!pw) { return; }
        var checks = [
            { label: 'At least 6 characters', test: function (v) { return v.length >= 6; } },
            { label: 'A lowercase letter', test: function (v) { return /[a-z]/.test(v); } },
            { label: 'An uppercase letter', test: function (v) { return /[A-Z]/.test(v); } },
            { label: 'A number', test: function (v) { return /\d/.test(v); } },
            { label: 'A symbol (! @ # ...)', test: function (v) { return /[^A-Za-z0-9]/.test(v); } }
        ];
        var names = ['Very weak', 'Weak', 'Fair', 'Good', 'Strong', 'Very strong'];
        var colors = ['#dc3545', '#dc3545', '#f59e0b', '#f59e0b', '#14b8a6', '#0d8f82'];
        var meter = document.createElement('div');
        meter.className = 'cb-strength';
        meter.innerHTML = '<div class="cb-strength-track"><div class="cb-strength-bar"></div></div><div class="cb-strength-label small"></div><ul class="cb-rules small"></ul>';
        var list = qs('.cb-rules', meter);
        var items = [];
        for (var i = 0; i < checks.length; i++) {                      // FOR loop creates one <li> per rule
            var li = document.createElement('li');
            li.textContent = checks[i].label;
            list.appendChild(li);
            items.push(li);
        }
        var wrapper = holderOf(pw);
        wrapper.parentNode.insertBefore(meter, wrapper.nextSibling);
        meter.hidden = true;
        on(pw, 'input', function () {
            var value = pw.value;
            var score = 0;
            for (var j = 0; j < checks.length; j++) {
                var ok = checks[j].test(value);
                items[j].classList.toggle('ok', ok);
                if (ok) { score++; }
            }
            meter.hidden = value === '';
            qs('.cb-strength-bar', meter).style.width = (score / checks.length * 100) + '%';
            qs('.cb-strength-bar', meter).style.background = colors[score];
            qs('.cb-strength-label', meter).textContent = 'Password strength: ' + names[score];
        });
    }

    /* live character counter for the contact message (Task 4: input event) */
    function initMessageCounter() {
        var area = qs('#contact-message');
        var counter = qs('#messageCounter');
        if (!area || !counter) { return; }
        function update() {
            var max = parseInt(area.getAttribute('maxlength'), 10) || 1000;
            counter.textContent = area.value.length + ' / ' + max;
            counter.classList.toggle('text-warning', area.value.length > max * 0.9);
        }
        on(area, 'input', update);
        update();
    }


    /* ==================================================================
       TASK 3 - HANDLING USER INPUT (+ Task 5 switch / loop, Task 8 animation)
       The "Quick-start" form on index.php
       ================================================================== */
    function formatName(raw) {
        /* manipulate the data: trim, collapse spaces, Capitalise Each Word */
        return raw.replace(/\s+/g, ' ').trim().toLowerCase().replace(/(^|[\s'\-])([a-z\u00C0-\u024F])/g, function (m, before, letter) {
            return before + letter.toUpperCase();
        });
    }

    function initQuickStart() {
        var form = document.getElementById('userForm');
        if (!form) { return; }
        var interestEl = qs('#interest');
        var out = qs('#greeting');
        var rocket = qs('#journeyRocket');

        /* Task 5: loop that builds the <option> list from the careerFields array */
        for (var i = 0; i < careerFields.length; i++) {
            var opt = document.createElement('option');
            opt.value = careerFields[i];
            opt.textContent = careerFields[i];
            interestEl.appendChild(opt);
        }
        if (rocket) { rocket._pos = 0; rocket.style.left = '0%'; }

        /* Task 3 + 7: validate, then show a personal message WITHOUT reloading the page */
        attachValidation('userForm', [
            ['#name', [required('Please enter your name.'), minLen(2, 'Name must be at least 2 letters.'),
                pattern(NAME_RE, 'Use letters only (spaces, . - and \' are fine).')]],
            ['#interest', [required('Please choose a career field.')]],
            ['#level', [required('Please choose your experience level.')]]
        ], {
            onValid: function () {
                var name = formatName(qs('#name').value);
                qs('#name').value = name;                             // show the cleaned-up name back to the user
                var interest = interestEl.value;
                var levelKey = qs('#level').value;
                var level = levels[levelKey];

                /* Task 5: switch decides the advice for each scenario */
                var advice;
                switch (levelKey) {
                    case 'beginner':     advice = 'As a beginner, ' + level.step; break;
                    case 'intermediate': advice = 'With some experience, ' + level.step; break;
                    case 'expert':       advice = 'With your experience, ' + level.step; break;
                    default:             advice = 'Create an account to get started.';
                }

                out.textContent = '';                                 // clear the old message, then build the new one with the DOM
                var strong = document.createElement('strong');
                strong.textContent = getTimeGreeting() + ', ' + name + '! ';
                out.appendChild(strong);
                out.appendChild(document.createTextNode('Great choice: ' + interest + '. ' + advice + ' '));
                var link = document.createElement('a');
                link.href = 'signup.php?role=student';
                link.className = 'fw-semibold';
                link.textContent = 'Create your free account \u2192';
                out.appendChild(link);
                out.classList.add('cb-greeting-show');

                if (rocket) { animateMove(rocket, level.position, 1200); }   // Task 8: rocket flies to the matching stage
                toast('Hello ' + name + '! Your start point is ready.', 'success');
            }
        });
    }


    /* ==================================================================
       TASK 4 - EVENT LISTENERS on the career-field chips (index.php)
       mouseover / mouseout / click / keydown   (+ Task 6 array push / splice)
       ================================================================== */
    function initFieldChips() {
        var chips = qsa('.cb-field').filter(function (c) { return c.textContent.indexOf('and many more') === -1; });
        var hint = qs('#fieldHint');
        var summary = qs('#fieldSelected');
        if (!chips.length || !hint) { return; }
        var defaultHint = hint.textContent;
        var selected = [];                                             // array of the chosen field names

        chips.forEach(function (chip) {
            var name = chip.textContent.trim();
            chip.setAttribute('tabindex', '0');
            chip.setAttribute('role', 'button');
            chip.setAttribute('aria-pressed', 'false');

            on(chip, 'mouseover', function () {                       // mouse enters -> highlight + hint text
                chip.classList.add('is-hover');
                hint.textContent = 'Explore ' + name + ' jobs and internships on CareerBridge.';
            });
            on(chip, 'mouseout', function () {                        // mouse leaves -> back to normal
                chip.classList.remove('is-hover');
                hint.textContent = defaultHint;
            });

            function toggleChip() {
                var index = selected.indexOf(name);
                if (index === -1) { selected.push(name); } else { selected.splice(index, 1); }   // push = add, splice = remove
                var isOn = index === -1;
                chip.classList.toggle('is-selected', isOn);
                chip.setAttribute('aria-pressed', String(isOn));
                summary.textContent = selected.length ? 'Selected (' + selected.length + '): ' + selected.join(', ') : '';
                var interest = qs('#interest');                        // also pre-fill the Quick-start form
                if (isOn && interest) { interest.value = name; }
            }
            on(chip, 'click', toggleChip);                            // click
            on(chip, 'keydown', function (e) {                        // keydown (keyboard users)
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleChip(); }
            });
        });
    }


    /* ==================================================================
       TASK 4 - double-click (pin a card) and global keyboard shortcuts
       ================================================================== */
    function initPinCards() {
        var cards = qsa('.cb-opp');
        if (!cards.length) { return; }
        var KEY = 'cb_pinned_cards';
        var pinned = loadData(KEY);                                    // array of card links
        if (!Array.isArray(pinned)) { pinned = []; }
        function linkOf(card) { var a = qs('a[href]', card); return a ? a.getAttribute('href') : ''; }
        cards.forEach(function (card) { if (pinned.indexOf(linkOf(card)) !== -1) { card.classList.add('cb-pinned'); } });

        document.addEventListener('dblclick', function (e) {           // dblclick on any card
            var card = e.target.closest ? e.target.closest('.cb-opp') : null;
            if (!card || e.target.closest('a, button')) { return; }
            var link = linkOf(card);
            var index = pinned.indexOf(link);
            if (index === -1) { pinned.push(link); card.classList.add('cb-pinned'); toast('Card pinned.', 'success'); }
            else { pinned.splice(index, 1); card.classList.remove('cb-pinned'); toast('Card unpinned.', 'info'); }
            saveData(KEY, pinned);
            if (window.getSelection) { window.getSelection().removeAllRanges(); }   // a double-click also selects text: undo that
        });
    }

    function initKeyboardShortcuts() {
        var SEARCH = '#job-title, #internship-title, #company-name, #applicantSearch';
        document.addEventListener('keydown', function (e) {
            var tag = (e.target.tagName || '').toLowerCase();
            var typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
            switch (e.key) {                                           // Task 5: switch statement
                case '/':                                              // "/" jumps to the search box
                    if (!typing) {
                        var box = qs(SEARCH);
                        if (box) { e.preventDefault(); box.focus(); box.select(); }
                    }
                    break;
                case 'Escape':                                         // Esc clears the search box
                    if (e.target.matches && e.target.matches(SEARCH)) {
                        e.target.value = '';
                        e.target.dispatchEvent(new Event('input', { bubbles: true }));
                        e.target.blur();
                    }
                    break;
                default:
                    break;
            }
        });
    }


    /* ==================================================================
       TASK 2 - DOM: change text on click (dashboard career tip)
       TASK 9 - jQuery: hide / show with a slide effect
       ================================================================== */
    function initTipBox() {
        var btn = qs('#changeTipBtn');
        var title = qs('#tipTitle');
        var text = qs('#tipText');
        if (btn && title && text) {
            var tipIndex = 0;
            on(btn, 'click', function () {
                tipIndex = (tipIndex + 1) % careerTips.length;          // next object in the array, then back to the first
                var tip = careerTips[tipIndex];
                title.textContent = tip.title;                         // change the text of existing elements
                text.textContent = tip.text;
                var box = qs('#tipBox');
                box.classList.remove('cb-flip'); void box.offsetWidth; box.classList.add('cb-flip');   // small animation
            });
        }

        var toggle = qs('#toggleTipBox');
        if (toggle && hasJQ) {
            $(toggle).on('click', function () {
                var $box = $('#tipBox');
                $box.stop(true, true).slideToggle(250, function () {   // jQuery slideToggle = hide/show with animation
                    var hidden = $box.is(':hidden');
                    $(toggle).find('span').text(hidden ? 'Show tip' : 'Hide tip');
                    $(toggle).find('i').attr('class', hidden ? 'fa-solid fa-eye me-1' : 'fa-solid fa-eye-slash me-1');
                });
            });
        } else if (toggle) {                                           // no jQuery: plain JavaScript version
            on(toggle, 'click', function () {
                var box = qs('#tipBox');
                box.hidden = !box.hidden;
                qs('span', toggle).textContent = box.hidden ? 'Show tip' : 'Hide tip';
            });
        }
    }


    /* ==================================================================
       TASK 2 + TASK 6 - the job-search checklist (student dashboard)
       Create / remove DOM elements and manage an ARRAY OF OBJECTS with
       push(), unshift(), pop(), shift(), splice() and filter().
       ================================================================== */
    function initTodo() {
        var app = qs('#todoApp');
        if (!app) { return; }
        var KEY = 'cb_todo_' + (app.getAttribute('data-user') || '0');   // one list per user
        var MAX = 15;
        var list = qs('#todoList');
        var input = qs('#todoInput');
        var count = qs('#todoCount');

        var tasks = loadData(KEY);                                     // array of { text, done } objects
        if (!Array.isArray(tasks)) {
            tasks = [
                { text: 'Update my resume', done: false },
                { text: 'Apply to 3 jobs this week', done: false },
                { text: 'Practise common interview questions', done: false }
            ];
        }

        function render() {                                            // rebuild the <li> elements from the array
            list.innerHTML = '';
            if (tasks.length === 0) {
                var empty = document.createElement('li');
                empty.className = 'text-muted small py-2';
                empty.textContent = 'Nothing here yet. Add your first task above.';
                list.appendChild(empty);
            }
            tasks.forEach(function (task, index) {                    // forEach loop over the array
                var li = document.createElement('li');
                li.className = 'cb-todo-item' + (task.done ? ' is-done' : '');
                var label = document.createElement('label');
                var box = document.createElement('input');
                box.type = 'checkbox';
                box.className = 'form-check-input me-2';
                box.checked = task.done;
                box.setAttribute('data-index', index);
                var span = document.createElement('span');
                span.textContent = task.text;
                label.appendChild(box);
                label.appendChild(span);
                var del = document.createElement('button');
                del.type = 'button';
                del.className = 'btn btn-sm btn-outline-danger';
                del.setAttribute('data-delete', index);
                del.setAttribute('aria-label', 'Delete task ' + task.text);
                del.innerHTML = '<i class="fa-solid fa-trash"></i>';
                li.appendChild(label);
                li.appendChild(del);
                list.appendChild(li);
            });
            var done = tasks.filter(function (t) { return t.done; }).length;
            count.textContent = tasks.length + (tasks.length === 1 ? ' task' : ' tasks') + ' \u00B7 ' + done + ' done';
            saveData(KEY, tasks);
        }

        function readInput() {                                         // validate the text box (Task 7)
            var text = input.value.replace(/\s+/g, ' ').trim();
            if (text === '') { setError(input, 'Please type a task first.'); return null; }
            if (text.length < 3) { setError(input, 'A task needs at least 3 characters.'); return null; }
            if (tasks.length >= MAX) { setError(input, 'You can keep up to ' + MAX + ' tasks. Remove one first.'); return null; }
            var duplicate = tasks.some(function (t) { return t.text.toLowerCase() === text.toLowerCase(); });
            if (duplicate) { setError(input, 'That task is already in your list.'); return null; }
            clearError(input, false);
            input.value = '';
            return text;
        }

        var actions = {
            push: function () { var t = readInput(); if (t) { tasks.push({ text: t, done: false }); } },        // add at the END
            unshift: function () { var t = readInput(); if (t) { tasks.unshift({ text: t, done: false }); } },  // add at the TOP
            pop: function () { tasks.pop(); },                                                                 // remove the LAST
            shift: function () { tasks.shift(); },                                                             // remove the FIRST
            clearDone: function () { tasks = tasks.filter(function (t) { return !t.done; }); }                 // keep only unfinished
        };

        on(qs('#todoForm'), 'submit', function (e) { e.preventDefault(); actions.push(); render(); });
        qsa('[data-act]', app).forEach(function (btn) {
            if (btn.type === 'submit') { return; }                       // the submit button is handled by the form event above
            on(btn, 'click', function () { actions[btn.getAttribute('data-act')](); render(); });
        });
        on(input, 'input', function () { if (input.classList.contains('is-invalid')) { clearError(input, false); } });

        /* one listener on the <ul> handles every checkbox and delete button (event delegation) */
        on(list, 'change', function (e) {
            if (e.target.matches('input[type="checkbox"]')) {
                tasks[Number(e.target.getAttribute('data-index'))].done = e.target.checked;
                render();
            }
        });
        on(list, 'click', function (e) {
            var btn = e.target.closest('[data-delete]');
            if (btn) { tasks.splice(Number(btn.getAttribute('data-delete')), 1); render(); }               // remove ONE item by position
        });
        render();
    }


    /* ==================================================================
       TASK 2 + TASK 6 - resume builder: add / remove rows (clone nodes)
       ================================================================== */
    function initResumeRows() {
        qsa('.js-rows').forEach(function (box) {
            var group = box.getAttribute('data-group');
            var max = parseInt(box.getAttribute('data-max'), 10);
            var label = box.getAttribute('data-label');
            var addBtn = qs('[data-add-row="' + group + '"]');
            var removeBtn = qs('[data-remove-row="' + group + '"]');
            var info = qs('[data-row-count="' + group + '"]');
            if (!addBtn || !removeBtn) { return; }

            function refresh() {
                var n = box.children.length;
                if (info) { info.textContent = n + ' of ' + max + ' rows'; }
                addBtn.disabled = n >= max;
                removeBtn.disabled = n <= 1;
            }
            on(addBtn, 'click', function () {
                var n = box.children.length;
                if (n >= max) { return; }
                var copy = box.lastElementChild.cloneNode(true);       // copy the last row ...
                qsa('input, textarea', copy).forEach(function (f) {    // ... and empty it
                    f.value = '';
                    f.classList.remove('is-invalid', 'is-valid');
                });
                qsa('.cb-feedback', copy).forEach(function (f) { f.parentNode.removeChild(f); });
                qs('strong', copy).textContent = label + ' ' + (n + 1);
                copy.classList.add('cb-row-in');
                box.appendChild(copy);                                  // add the new element to the DOM
                qs('input, textarea', copy).focus();
                refresh();
            });
            on(removeBtn, 'click', function () {
                if (box.children.length > 1) { box.removeChild(box.lastElementChild); refresh(); }   // remove the element from the DOM
            });
            refresh();
        });
    }


    /* ==================================================================
       TASK 9 - jQuery: live search on the Jobs / Internships / Companies pages
       Compare with plain JS: one chained line replaces a whole loop.
       ================================================================== */
    function initLiveFilter() {
        if (!hasJQ) { return; }
        var configs = [
            { cards: '.job-list-card', inputs: '#job-title, #location' },
            { cards: '.internship-list-card', inputs: '#internship-title, #internship-location' },
            { cards: '.company-card', inputs: '#company-name, #company-location' }
        ];
        configs.forEach(function (cfg) {
            var $cards = $(cfg.cards);
            if (!$cards.length) { return; }
            var $inputs = $(cfg.inputs);
            var $row = $cards.first().parent();

            var $none = $('<div class="col-12 cb-nomatch"><div class="empty-state"><i class="fa-regular fa-face-frown"></i>' +
                '<p class="mb-0 fw-semibold">Nothing matches what you typed.</p></div></div>').hide().appendTo($row);
            $('<p class="small text-muted mb-3"><i class="fa-regular fa-keyboard me-1"></i>Results filter as you type. ' +
                'Press <kbd>/</kbd> to jump to the search box, <kbd>Esc</kbd> to clear it, and double-click a card to pin it.</p>').insertBefore($row);

            function apply() {
                var terms = $inputs.map(function () { return $.trim(this.value).toLowerCase(); }).get();
                var shown = 0;
                $cards.each(function () {
                    var text = $(this).text().toLowerCase();
                    var match = terms.every(function (t) { return t === '' || text.indexOf(t) !== -1; });
                    $(this).toggle(match);                              // jQuery show/hide in one call
                    if (match) { shown++; }
                });
                $none.toggle(shown === 0);
            }
            $inputs.on('input', apply);
        });
    }


    /* ==================================================================
       START-UP: run everything when the HTML is ready.
       Each init function quietly does nothing on pages that do not have its elements.
       ================================================================== */
    function start() {
        initTimeGreeting();          // Task 5
        initScrollEffects();         // Task 8 / 9
        initCounters();              // Task 8
        initPasswordHelpers();       // Task 2 / 4 / 5
        initFormValidation();        // Task 7
        initMessageCounter();        // Task 4
        initQuickStart();            // Task 3 / 5 / 8
        initFieldChips();            // Task 4 / 6
        initPinCards();              // Task 4
        initKeyboardShortcuts();     // Task 4 / 5
        initTipBox();                // Task 2 / 9
        initTodo();                  // Task 2 / 6
        initResumeRows();            // Task 2 / 6
        initLiveFilter();            // Task 9
    }

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
