(() => {
    'use strict';
    const escapeText = value => String(value ?? '').replace(/[&<>"']/g, character => ({
         '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[character]));
    const config = JSON.parse(document.querySelector('#learning-config')?.textContent || 'null');
    const modules = config?.modules || [];
    const lessons = modules.flatMap((courseModule, moduleIndex) =>
        courseModule.lessons.map(title => ({ title, moduleIndex }))
    );
    const courseData = JSON.parse(document.querySelector('#learning-course-data')?.textContent || '{}');
    let state = config?.state || { completed: courseData.CSPM?.completed || 0, passed: courseData.CSPM?.passed === true };
    let current = state.passed ? 0 : Math.min(state.completed, lessons.length - 1);
    const requested = new URLSearchParams(location.search).get('lesson');
    if (requested !== null && /^\d+$/.test(requested) && Number(requested) < lessons.length && (state.passed || Number(requested) <= state.completed)) {
        current = Number(requested);
    }
    let assessmentOpen = location.hash === '#assessment-preview' && (state.passed || state.completed === lessons.length);
    let assessmentPage = 0;
    let retryingAssessment = false;
    const assessmentPageSize = 3;
    let assessmentSaveQueue = Promise.resolve();
    const $ = selector => document.querySelector(selector);
    const notice = message => {
        const el = $('#learning-notice');
        if (el) el.textContent = message;
    };
    let popupTimer = null;

    function showPopupNotification(message) {
        notice(message);
        let toast = document.querySelector('#learning-popup-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'learning-popup-toast';
            toast.setAttribute('role', 'alert');
            toast.setAttribute('aria-live', 'assertive');
            toast.style.cssText = [
                'position:fixed',
                'top:50%',
                'left:50%',
                'z-index:9999',
                'background:#1e293b',
                'color:#ffffff',
                'padding:22px 30px',
                'border-radius:14px',
                'box-shadow:0 20px 45px rgba(15, 23, 42, 0.35)',
                'font-size:18px',
                'font-weight:600',
                'line-height:1.45',
                'text-align:center',
                'min-width:300px',
                'max-width:480px',
                'width:calc(100vw - 48px)',
                'opacity:0',
                'transform:translate(-50%, calc(-50% - 10px)) scale(0.96)',
                'transition:opacity 0.2s ease, transform 0.2s ease',
                'pointer-events:none'
            ].join(';');
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        requestAnimationFrame(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translate(-50%, -50%) scale(1)';
        });
        if (popupTimer) clearTimeout(popupTimer);
        popupTimer = setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translate(-50%, calc(-50% - 10px)) scale(0.96)';
        }, 3500);
    }

    let saving = false;
    let renderedVideoLesson = -1;
    function canAdvanceFromCurrentLesson() {
        return state.passed || current < state.completed;
    }

    async function save(action, extra = {}) {
        if (saving) return false;
        saving = true;
        if (action === 'pass') $('#preview-pass').disabled = true;
        try {
            const response = await fetch('backend/learning-action.php', {
                method: 'POST',
                body: new URLSearchParams({ action, course: config.id, lesson: current, csrf: config.csrf, ...extra })
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.error || 'Unable to save progress.');
            state = result;
            return true;
        } catch (error) {
            showPopupNotification(error.message || 'Unable to save progress. Please try again.');
            return false;
        } finally {
            saving = false;
            render();
        }
    }

    async function completeCurrentLesson() {
        if (state.passed || current !== state.completed || saving || current >= lessons.length) return false;
        const completed = await save('complete', { video_completed: '1' });
        if (completed) showPopupNotification(state.completed === lessons.length ? 'All lessons completed. You can now take the assessment.' : 'Lesson completed. The next lesson is now available.');
        return completed;
    }

    function moduleState(index) {
        const start = modules.slice(0, index).reduce((sum, courseModule) => sum + courseModule.lessons.length, 0);
        const count = Math.max(0, Math.min(modules[index].lessons.length, state.completed - start));
        return { start, count, status: count === modules[index].lessons.length ? 'completed' : !state.passed && state.completed < start ? 'locked' : 'current' };
    }

    function renderAssessment() {
        const questions = Array.from(document.querySelectorAll('.assessment-question'));
        const total = questions.length;
        const pageCount = Math.ceil(total / assessmentPageSize);
        assessmentPage = Math.max(0, Math.min(assessmentPage, pageCount - 1));
        const start = assessmentPage * assessmentPageSize;
        const end = Math.min(start + assessmentPageSize, total);
        let answered = 0;
        questions.forEach((question, index) => {
            question.hidden = index < start || index >= end;
            if (question.querySelector?.('input:checked')) answered += 1;
        });
        $('#assessment-section-position').textContent = `${answered}/${total}`;
        $('#assessment-section-position').setAttribute('aria-label', `Section ${assessmentPage + 1} of ${pageCount}; ${answered} of ${total} questions answered`);
        $('#assessment-previous-section').disabled = assessmentPage === 0;
        $('#assessment-previous-section').hidden = assessmentPage === 0;
        $('#assessment-next-section').hidden = assessmentPage >= pageCount - 1;
        $('#assessment-next-section').textContent = 'Next Section';
        $('#preview-pass').hidden = assessmentPage < pageCount - 1;
        $('#preview-pass').textContent = 'Submit Assessment';
        const hasResult = Boolean(state.assessment);
        const showResult = hasResult && !retryingAssessment;
        $('#assessment-form').hidden = showResult;
        $('#assessment-result').hidden = !showResult;
        $('#assessment-retry').hidden = !showResult || state.passed;
        $('#assessment-next-actions').hidden = !state.passed || !showResult;
        if (!showResult) return;
        const result = state.assessment;
        const percentage = result.total ? Math.round(result.score / result.total * 100) : 0;
        const questionResults = result.passed ? questions.map((question, index) => {
            const feedback = result.feedback[index];
            if (!feedback) return '';
            const labels = Array.from(question.querySelectorAll?.('.assessment-option') || []).map(label => label.textContent.trim());
            const answerIndex = Number(feedback.answer);
            const choices = labels.map((label, optionIndex) => {
                const classes = ['assessment-result-option'];
                if (optionIndex === answerIndex) classes.push(feedback.correct ? 'is-correct-answer' : 'is-wrong-answer');
                const answerStatus = optionIndex === answerIndex ? `Your answer · ${feedback.correct ? 'Correct' : 'Incorrect'}` : '';
                return `<li class="${classes.join(' ')}"><span class="assessment-answer-copy">${String.fromCharCode(65 + optionIndex)}. ${escapeText(label)}</span>${answerStatus ? `<span class="assessment-answer-sr"> (${answerStatus})</span>` : ''}</li>`;
            }).join('');
            return `<li class="assessment-result-question ${feedback.correct ? 'is-correct' : 'is-incorrect'}">
                <div class="assessment-result-heading"><span class="assessment-question-number">${String(index + 1).padStart(2, '0')}</span><span class="assessment-question-copy"><strong>Question ${index + 1}</strong><small>${escapeText(question.querySelector?.('.assessment-question-copy small')?.textContent || '')}</small></span><span class="assessment-result-mark" aria-label="${feedback.correct ? 'Correct' : 'Incorrect'}">${feedback.correct ? '✓' : '×'}</span></div>
                <ul>${choices}</ul>
            </li>`;
        }).join('') : '';
        const requiredCorrect = Math.ceil(result.total * config.passRate / 100);
        $('#assessment-result').innerHTML = `<div class="assessment-score-summary">
            <p class="eyebrow">${result.passed ? 'ASSESSMENT PASSED' : 'ASSESSMENT FAILED'}</p>
            <strong class="assessment-score">${percentage}<span> / 100</span></strong>
            <span class="assessment-score-count">${result.score}/${result.total} correct</span>
            <p>${result.passed ? 'Congratulations, you passed the assessment.' : `Passing requirement: ${requiredCorrect}/${result.total} correct (${config.passRate}%). You may retake the assessment.`}</p>
        </div><ol class="assessment-result-list">${questionResults}</ol>`;
    }

    function progress() {
        document.querySelectorAll('[data-progress-text]').forEach(el => { el.textContent = `${Math.round(state.completed / lessons.length * 100)}%`; });
        document.querySelectorAll('[data-completed-count]').forEach(el => { el.textContent = state.completed; });
        document.querySelectorAll('.learning-progress').forEach(el => { el.value = Math.round(state.completed / lessons.length * 100); el.textContent = `${el.value}%`; });
    }

    function selectedAssessmentAnswers() {
        return Array.from({ length: config.questionCount }, (_, index) => {
            const selected = $(`#assessment-form input[name="answer-${index}"]:checked`);
            return selected ? Number(selected.value) : null;
        });
    }

    function saveAssessmentDraft() {
        if (config.code !== 'CSPS' || !config.assessmentAttemptId) return assessmentSaveQueue;
        const answers = selectedAssessmentAnswers();
        assessmentSaveQueue = assessmentSaveQueue.then(async () => {
            const response = await fetch('backend/learning-action.php', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'assessment_save', course: config.id,
                    attempt_id: config.assessmentAttemptId, csrf: config.csrf,
                    answers: JSON.stringify(answers)
                })
            });
            if (!response.ok) {
                const result = await response.json();
                throw new Error(result.error || 'Unable to save your assessment answers.');
            }
        }).catch(error => { notice(error.message || 'Unable to save your assessment answers.'); });
        return assessmentSaveQueue;
    }

    function dashboard() {
        const enrolled = Object.values(courseData);
        $('#dashboard-course-lists').hidden = enrolled.length === 0;
        const isComplete = course => course.passed;
        const activeCourses = enrolled.filter(course => !isComplete(course));
        $('#enrolled-course-total').textContent = String(enrolled.length).padStart(2, '0');
        const allLessonCount = enrolled.reduce((sum, course) => sum + course.totalLessons, 0);
        const allCompletedCount = enrolled.reduce((sum, course) => sum + Math.min(course.completed, course.totalLessons), 0);
        document.querySelectorAll('[data-overall-progress]').forEach(el => { el.textContent = (allLessonCount ? Math.round(allCompletedCount / allLessonCount * 100) : 0) + '%'; });
        const total = activeCourses.reduce((sum, course) => sum + course.totalLessons, 0);
        const completed = activeCourses.reduce((sum, course) => sum + course.completed, 0);
        const overallProgress = total ? Math.round(completed / total * 100) : 0;
        document.querySelectorAll('[data-progress-text]').forEach(el => { el.textContent = `${overallProgress}%`; });
        document.querySelectorAll('[data-completed-count]').forEach(el => { el.textContent = completed; });
        $('#total-lesson-count').textContent = total;
        document.querySelectorAll('[data-total-lesson-count]').forEach(el => { el.textContent = total; });
        const certificationCourses = Object.values(courseData).map(course => {
            const courseCompleted = course.completed;
            const finished = isComplete(course);
            const status = finished ? 'Completed' : courseCompleted >= course.totalLessons ? 'Assessment pending' : courseCompleted ? 'In progress' : 'Not started';
            const isClpaProgramme = course.code === 'CLPA' || course.parent_program_code === 'CLPA';
            return { ...course, isClpaProgramme, finished, status, tone: finished ? 'completed' : courseCompleted ? 'current' : 'locked' };
        });
        const completedCourses = certificationCourses.filter(course => course.finished);
        const incompleteCourses = certificationCourses.filter(course => !course.finished);
        $('#enrolled-course-count').textContent = `${completedCourses.length} completed`;
        $('#dashboard-modules').innerHTML = completedCourses.length ? completedCourses.map(course => `
            <li class="certification-course-row completed-course-card" data-course-code="${escapeText(course.code)}">
                <button type="button" class="certification-course-select" aria-pressed="false">
                    <span class="certification-course-copy"><strong>${escapeText(course.title)}</strong>
                    <small>${escapeText(course.code)} · ${course.isClpaProgramme ? 'CLPA course' : `${course.details.modules.length} modules`} · ${course.completed} of ${course.totalLessons} lessons completed · Assessment passed</small></span>
                </button>
                <div class="completed-course-actions">
                    <span class="completed-course-status"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16.5 9"/></svg>Completed</span>
                    <a class="completed-course-view" href="${escapeText(course.href)}">View</a>
                </div>
            </li>`).join('') : '<li class="learning-muted completed-courses-empty">No completed courses yet.</li>';
        $('#in-progress-course-count').textContent = `${incompleteCourses.length} ${incompleteCourses.length === 1 ? 'course' : 'courses'}`;
        $('#in-progress-courses').innerHTML = incompleteCourses.length ? incompleteCourses.map(course => `
            <li class="certification-course-row" data-course-code="${escapeText(course.code)}">
                <button type="button" class="certification-course-select" aria-pressed="false">
                    <span class="certification-course-copy"><strong>${escapeText(course.title)}</strong>
                    <small>${escapeText(course.code)} · ${course.isClpaProgramme ? 'CLPA course' : `${course.details.modules.length} modules`} · ${course.completed} of ${course.totalLessons} lessons completed</small></span>
                </button>
                <div class="certification-course-actions"><span class="status-pill ${course.tone}">${escapeText(course.status)}</span></div>
            </li>`).join('') : '<li class="learning-muted completed-courses-empty">All enrolled courses are complete.</li>';
        document.querySelectorAll('.certification-course-select').forEach(button => button.addEventListener('click', () => selectCourse(button.closest('[data-course-code]').dataset.courseCode)));
        const selectedCourse = incompleteCourses.find(course => course.completed > 0) || incompleteCourses[0] || completedCourses[0];
        if (selectedCourse) selectCourse(selectedCourse.code);
        $('#open-tier-options')?.addEventListener('click', () => $('#tier-dialog').showModal());
    }

    function selectCourse(code) {
        const course = courseData[code];
        if (!course) return;
        const isClpaProgramme = course.code === 'CLPA' || course.parent_program_code === 'CLPA';
        const details = course.details;
        document.querySelectorAll('.certification-course-select').forEach(button => { button.setAttribute('aria-pressed', String(button.closest('[data-course-code]').dataset.courseCode === code)); });
        $('#selected-course-code').textContent = course.code;
        $('#current-learning-title').textContent = course.title;
        const courseProgress = course.totalLessons ? Math.round(course.completed / course.totalLessons * 100) : 0;
        $('[data-course-progress-text]').textContent = `${courseProgress}%`;
        $('[data-course-completed]').textContent = course.completed;
        $('[data-course-total]').textContent = course.totalLessons;
        $('#active-course-progress').value = courseProgress;
        $('#selected-course-label').textContent = course.code === 'CSPS' ? 'CERTIFIED SMARTPLANNER SINGAPORE' : course.title.replace(/\s*\([^)]*\)\s*$/, '').toUpperCase();
        const selectedCourseDuration = $('#selected-course-duration');
        if (selectedCourseDuration) selectedCourseDuration.textContent = details.duration;
        const selectedCourseFormat = $('#selected-course-format');
        if (selectedCourseFormat) selectedCourseFormat.textContent = isClpaProgramme ? 'Individual courses' : `${details.modules.length} modules`;
        const assessmentNext = !course.passed && course.completed >= course.totalLessons;
        $('#continue-learning').href = course.href + (course.passed ? '&lesson=0' : assessmentNext ? '#assessment-preview' : '');
        const workshopLink = $('#open-workshop');
        if (workshopLink) {
            workshopLink.href = course.href + '&view=classes';
            workshopLink.hidden = !course.passed || course.totalLessons <= 0 || course.completed < course.totalLessons;
        }
        const selectedStatus = course.passed ? 'Completed' : assessmentNext ? 'Assessment pending' : course.completed ? 'In progress' : 'Not started';
        $('#course-status').textContent = selectedStatus;
        $('#course-status').className = `status-pill ${course.passed ? 'completed' : course.completed ? 'current' : 'locked'}`;
        let moduleLessonEnd = 0;
        const currentModule = details.modules.find(item => {
            moduleLessonEnd += Number(item.lessons);
            return course.completed < moduleLessonEnd;
        });
        const enrolledTitle = $('#enrolled-title');
        if (enrolledTitle) enrolledTitle.textContent = currentModule?.title || (course.passed ? (isClpaProgramme ? 'Review this course' : 'Review your completed modules') : 'Modules completed. Proceed to assessment.');
        $('#continue-learning').textContent = course.passed ? 'Review Course →' : assessmentNext ? 'Go to Assessment →' : course.completed ? 'Continue Learning →' : 'Start Learning →';
    }

    function player() {
        $('#player-modules').innerHTML = modules.map((courseModule, index) => {
            const info = moduleState(index);
            return `<section class="outline-module"><div class="outline-title"><strong>${String(index + 1).padStart(2, '0')} · ${escapeText(courseModule.title)}</strong><span class="status-pill ${info.status}">${info.count}/${courseModule.lessons.length}</span></div>${courseModule.lessons.map((title, offset) => {
                const id = info.start + offset;
                const completed = id < state.completed;
                const locked = !state.passed && id > state.completed;
                const status = completed ? 'Completed' : locked ? 'Locked' : 'Available';
                const icon = completed
                    ? '<svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg>'
                    : locked
                        ? '<svg viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3"/></svg>'
                        : '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m10 8 6 4-6 4z"/></svg>';
                return `<button type="button" data-lesson="${id}" aria-label="${escapeText(title)} — ${status}${locked ? ' until the previous lesson is completed' : ''}" ${locked ? 'disabled' : ''} ${id === current && !assessmentOpen ? 'aria-current="step"' : ''}><span class="lesson-outline-title">${escapeText(title)}</span><span class="lesson-state-icon ${completed ? 'is-completed' : locked ? 'is-locked' : 'is-current'}" aria-hidden="true">${icon}</span></button>`;
            }).join('')}</section>`;
        }).join('');
        const lesson = lessons[current];
        $('#lesson-module').textContent = config?.parentProgramCode === 'CLPA' || config?.code === 'CLPA'
            ? modules[lesson.moduleIndex].title.toUpperCase()
            : `MODULE ${String(lesson.moduleIndex + 1).padStart(2, '0')} · ${modules[lesson.moduleIndex].title.toUpperCase()}`;
        $('#lesson-title').textContent = lesson.title;
        if (renderedVideoLesson !== current) {
            $('#lesson-video').pause();
            renderedVideoLesson = current;
            const videoSource = config?.videos?.[current];
            if (typeof videoSource === 'string' && videoSource.trim() !== '') $('#lesson-video').src = videoSource;
            $('#lesson-video').load();
        }
        const videoLocked = !state.passed && current > state.completed;
        document.querySelector('.reflection-box').hidden = true;
        $('#lesson-position').textContent = `${current + 1} / ${lessons.length}`;
        const done = current < state.completed;
        $('#lesson-status').textContent = done ? 'Completed' : videoLocked ? 'Locked' : 'Current lesson';
        $('#lesson-status').className = `status-pill ${done ? 'completed' : videoLocked ? 'locked' : 'current'}`;
        $('#previous-lesson').disabled = current === 0;
        const isLastLesson = current === lessons.length - 1;
        const nextBtn = $('#next-lesson');
        if (nextBtn) {
            nextBtn.textContent = isLastLesson ? 'Proceed to Assessment →' : 'Next lesson →';
            const nextAllowed = canAdvanceFromCurrentLesson();
            nextBtn.disabled = !nextAllowed;
            nextBtn.setAttribute('aria-disabled', String(!nextAllowed));
            nextBtn.classList.toggle('is-locked', !nextAllowed);
        }
        $('#assessment-preview').hidden = !assessmentOpen;
        $('#preview-pass').disabled = state.passed || saving || !config.questionCount;
        $('#preview-pass').textContent = !config.questionCount ? 'Assessment not available yet' : state.passed ? 'Assessment passed ✓' : state.assessment ? 'Try again · Submit answers →' : 'Submit answers →';
        document.querySelectorAll('#assessment-form input').forEach(input => { input.disabled = state.passed; });
        const assessmentLink = $('#open-assessment');
        if (assessmentLink) {
            assessmentLink.disabled = !state.passed && state.completed < lessons.length;
            assessmentLink.textContent = state.passed ? 'Review Assessment' : 'Assessment';
            assessmentLink.classList.toggle('is-current', assessmentOpen);
            assessmentLink.setAttribute('aria-current', assessmentOpen ? 'page' : 'false');
        }
        const learningLink = $('#course-learning-nav');
        if (learningLink) {
            learningLink.classList.toggle('is-current', !assessmentOpen);
            learningLink.setAttribute('aria-current', assessmentOpen ? 'false' : 'page');
        }
        $('#lesson-content').hidden = assessmentOpen;
        $('.lesson-navigation').hidden = assessmentOpen;
        renderAssessment();
    }

    function render() { if (document.body.dataset.learningView === 'dashboard') dashboard(); else { progress(); player(); } }

    function navigate(id) {
        $('#lesson-video').pause();
        current = id;
        history.replaceState(null, '', `?id=${config.id}&lesson=${current}`);
        render();
        $('#lesson-content').focus({ preventScroll: true });
        $('#lesson-content').scrollIntoView({ block: 'start', behavior: 'auto' });
    }

    $('#player-modules')?.addEventListener('click', event => {
        const button = event.target.closest('button[data-lesson]');
        if (button && !button.disabled) {
            assessmentOpen = false;
            navigate(Number(button.dataset.lesson));
        }
    });
    $('#course-learning-nav')?.addEventListener('click', () => {
        assessmentOpen = false;
        render();
    });
    $('#open-assessment')?.addEventListener('click', () => {
        if (!state.passed && state.completed < lessons.length) {
            showPopupNotification('Complete each lesson video before taking the assessment.');
            return;
        }
        assessmentOpen = true;
        render();
        $('#assessment-preview').focus();
        $('#assessment-preview').scrollIntoView({ block: 'start', behavior: 'smooth' });
    });
    $('#assessment-previous-section')?.addEventListener('click', () => {
        if (assessmentPage > 0) {
            assessmentPage -= 1;
            renderAssessment();
        }
    });
    $('#assessment-next-section')?.addEventListener('click', () => {
        const start = assessmentPage * assessmentPageSize;
        const end = Math.min(start + assessmentPageSize, config.questionCount);
        const unanswered = Array.from({ length: end - start }, (_, offset) => start + offset)
            .find(index => !$(`#assessment-form input[name="answer-${index}"]:checked`));
        if (unanswered !== undefined) {
            showPopupNotification(`Please answer Question ${unanswered + 1} before continuing.`);
            $(`.assessment-question[data-question-index="${unanswered}"]`)?.scrollIntoView({ block: 'center', behavior: 'smooth' });
            return;
        }
        assessmentPage += 1;
        renderAssessment();
        $('#assessment-preview').scrollIntoView({ block: 'start', behavior: 'smooth' });
    });
    $('#assessment-form')?.addEventListener('change', () => {
        saveAssessmentDraft();
        renderAssessment();
        notice('');
    });
    $('#assessment-retry')?.addEventListener('click', () => {
        if (config.code === 'CSPS' && config.assessmentAttemptId) {
            fetch('backend/learning-action.php', {
                method: 'POST',
                body: new URLSearchParams({action: 'assessment_start', course: config.id, csrf: config.csrf})
            }).then(async response => {
                const result = await response.json();
                if (!response.ok) throw new Error(result.error || 'Unable to start a new assessment attempt.');
                location.reload();
            }).catch(error => showPopupNotification(error.message || 'Unable to start a new assessment attempt.'));
            return;
        }
        retryingAssessment = true;
        assessmentPage = 0;
        $('#assessment-form').reset();
        renderAssessment();
        $('#assessment-preview').scrollIntoView({ block: 'start', behavior: 'smooth' });
    });
    const finishVideoIfComplete = video => {
        if (current === state.completed && !state.passed && Number.isFinite(video.duration) && video.duration > 0 && video.currentTime >= video.duration - 0.25) {
            completeCurrentLesson();
        }
    };
    $('#lesson-video')?.addEventListener('timeupdate', event => finishVideoIfComplete(event.currentTarget));
    $('#lesson-video')?.addEventListener('ended', event => finishVideoIfComplete(event.currentTarget));
    $('#lesson-video')?.addEventListener('play', event => {
        if (!state.passed && current > state.completed) {
            event.currentTarget.pause();
            showPopupNotification('Complete the previous lesson first.');
        }
    });
    $('#previous-lesson')?.addEventListener('click', () => { if (current > 0) navigate(current - 1); });
    $('#next-lesson')?.addEventListener('click', () => {
        const isLastLesson = current === lessons.length - 1;
        if (!canAdvanceFromCurrentLesson()) {
            showPopupNotification('Finish the current lesson video before moving on.');
            return;
        }
        if (isLastLesson) {
            assessmentOpen = true;
            render();
            $('#assessment-preview').focus();
            $('#assessment-preview').scrollIntoView({ block: 'start', behavior: 'smooth' });
            return;
        }
        navigate(current + 1);
    });
    $('#assessment-form')?.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving || state.passed || state.completed < lessons.length) return;
        const answers = selectedAssessmentAnswers();
        const unanswered = answers.findIndex(answer => answer === null);
        if (unanswered !== -1) {
            assessmentPage = Math.floor(unanswered / assessmentPageSize);
            renderAssessment();
            showPopupNotification(`Please answer Question ${unanswered + 1} before submitting.`);
            $(`.assessment-question[data-question-index="${unanswered}"]`)?.scrollIntoView({ block: 'center', behavior: 'smooth' });
            return;
        }
        await assessmentSaveQueue;
        if (await save('pass', { attempt_id: config.assessmentAttemptId || '', answers: JSON.stringify(answers) })) {
            retryingAssessment = false;
            render();
            $('#assessment-result').focus();
        }
    });
    window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
    render();
    if (config && location.hash === '#assessment-preview' && (state.passed || state.completed === lessons.length)) {
        assessmentOpen = true;
        $('#assessment-preview').focus();
        $('#assessment-preview').scrollIntoView({ block: 'start' });
    }
})();

// On phones, keep lesson navigation after the full course outline.
(() => {
    if (document.body.dataset.learningView !== 'player') return;
    const grid = document.querySelector('.course-lesson-view .player-grid');
    const navigation = grid?.querySelector('.lesson-navigation');
    if (!grid || !navigation || typeof window.matchMedia !== 'function') return;
    const originalPosition = document.createComment('Lesson navigation desktop position');
    navigation.before(originalPosition);
    const mobile = window.matchMedia('(max-width: 700px)');
    const updateNavigationPosition = () => {
        if (mobile.matches) grid.append(navigation);
        else originalPosition.after(navigation);
    };
    mobile.addEventListener('change', updateNavigationPosition);
    updateNavigationPosition();
})();
