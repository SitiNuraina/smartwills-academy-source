import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';
function dashboard(data) {
  const elements = new Map();
  const courseButtons = Object.keys(data).map(code => ({
    courseCode: code,
    attributes: {},
    listeners: {},
    addEventListener(name, callback) { this.listeners[name] = callback; },
    setAttribute(name, value) { this.attributes[name] = value; },
    closest() { return {dataset: {courseCode: this.courseCode}}; }
  }));
  const get = selector => {
    if (['#selected-course-duration', '#selected-course-format', '#enrolled-title'].includes(selector)) return null;
    if (selector === '#learning-config') return null;
    if (!elements.has(selector)) elements.set(selector, {
      textContent: selector === '#learning-course-data' ? JSON.stringify(data) : '',
      addEventListener() {}, attributes: {}, setAttribute(name, value) { this.attributes[name] = value; }, className: '', innerHTML: '', value: 0, hidden: false
    });
    return elements.get(selector);
  };
  vm.runInNewContext(readFileSync('assets/js/learning.js', 'utf8'), {
    document: {
      querySelector: get,
      querySelectorAll(selector) {
        if (['[data-progress-text]', '[data-completed-count]', '[data-overall-progress]', '[data-total-lesson-count]'].includes(selector)) return [get(selector)];
        if (selector === '.certification-course-select') return courseButtons;
        return [];
      },
      body: {dataset: {learningView: 'dashboard'}}
    },
    localStorage: {getItem() {throw new Error('Legacy storage must never be read');}},
    location: {search: ''}, URLSearchParams, window: {addEventListener() {}}
  });
  return get;
}
let get = dashboard({});
assert.equal(get('[data-overall-progress]').textContent, '0%');
assert.equal(get('[data-progress-text]').textContent, '0%');
assert.equal(get('#total-lesson-count').textContent, 0);
assert.equal(get('#enrolled-course-total').textContent, '00');
assert.equal(get('#dashboard-modules').innerHTML, '<li class="learning-muted completed-courses-empty">No completed courses yet.</li>');
assert.equal(get('#in-progress-courses').innerHTML, '<li class="learning-muted completed-courses-empty">All enrolled courses are complete.</li>');
get = dashboard({CSPR: {code: 'CSPR', title: 'CSPR', completed: 1, passed: false, totalLessons: 10, lessons: ['First', 'Second'], details: {audience: 'Learner', modules: [{lessons: 10}], duration: '4 hours'}, href: 'course-player.php?id=4'}});
assert.equal(get('[data-progress-text]').textContent, '10%');
assert.equal(get('#course-status').textContent, 'In progress');
assert.match(get('#in-progress-courses').innerHTML, /1 of 10 lessons completed/);
console.log('PASS: dashboard summary and course lists use server-provided enrollment progress.');
const sample = {code: 'CSPR', title: 'CSPR', completed: 0, passed: false, totalLessons: 3, lessons: ['First', 'Second', 'Third'], lessonMinutes: [10, 15, 20], details: {audience: 'Learner', modules: [{lessons: 3}], duration: '45 minutes'}, href: 'course-player.php?id=4'};
for (const [completed, passed, label, status] of [
  [0, false, 'Start Learning →', 'Not started'],
  [1, false, 'Continue Learning →', 'In progress'],
  [3, false, 'Go to Assessment →', 'Assessment pending'],
  [1, true, 'Review Course →', 'Completed']
]) {
  get = dashboard({CSPR: {...sample, completed, passed}});
  assert.equal(get('#continue-learning').textContent, label);
  assert.equal(get('#course-status').textContent, status);
  assert.equal(get('#active-course-progress').value, Math.round(completed / 3 * 100));
  assert.equal(get('#continue-learning').href, sample.href + (passed ? '&lesson=0' : completed === 3 ? '#assessment-preview' : ''));
  if (passed) {
    assert.ok(get('#dashboard-modules').innerHTML.includes('Assessment: Passed'));
    assert.doesNotMatch(get('#in-progress-courses').innerHTML, /CSPR/);
  } else {
    assert.match(get('#in-progress-courses').innerHTML, new RegExp(`${completed} of 3 lessons completed`));
  }
}
get = dashboard({CSPR: {...sample, completed: 3, passed: true}, CSPM: {...sample, code: 'CSPM', completed: 1}});
assert.equal(get('#selected-course-code').textContent, 'CSPM');
assert.equal(get('#continue-learning').textContent, 'Continue Learning →');
console.log('PASS: all course actions and assessment destinations, including Review Course for passed courses.');
get = dashboard({CSPR: {...sample, completed: 3, assessment: {score: 3, passed: false}}});
assert.equal(get('#course-status').textContent, 'Assessment pending');
