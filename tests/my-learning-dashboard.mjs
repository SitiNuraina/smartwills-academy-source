import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';

const courseData = {
  CSPR: {
    code: 'CSPR', title: 'CSPR — Regional', description: 'Regional certification',
    completed: 3, passed: true, totalLessons: 3, lessons: ['One', 'Two', 'Three'],
    lessonMinutes: [], href: 'course-player.php?id=1',
    details: {audience: 'SmartPlanner Learners', overview: 'Regional course', duration: '4 hours', modules: [{lessons: 3}]}
  },
  CSPM: {
    code: 'CSPM', title: 'CSPM — Malaysia', description: 'Malaysia certification',
    completed: 1, passed: false, totalLessons: 3, lessons: ['One', 'Two', 'Three'],
    lessonMinutes: [15, 20], href: 'course-player.php?id=2',
    details: {audience: 'SmartPlanner Learners', overview: 'Malaysia course', duration: '5 hours', modules: [{lessons: 3}]}
  },
  CSPS: {
    code: 'CSPS', title: 'CSPS — Singapore', description: 'Singapore certification',
    completed: 0, passed: false, totalLessons: 2, lessons: ['One', 'Two'],
    lessonMinutes: [13, 14], href: 'course-player.php?id=3',
    details: {audience: 'SmartPlanner Learners', overview: 'Singapore course', duration: '2 hours', modules: [{lessons: 2}]}
  }
};

const elements = new Map();
const get = selector => {
  if (!elements.has(selector)) {
    elements.set(selector, {
      textContent: selector === '#learning-course-data' ? JSON.stringify(courseData) : '',
      innerHTML: '',
      hidden: false,
      href: '',
      className: '',
      attributes: {},
      listeners: {},
      setAttribute(name, value) { this.attributes[name] = value; },
      addEventListener(name, callback) { this.listeners[name] = callback; },
      closest() { return {dataset: {courseCode: this.courseCode}}; }
    });
  }
  return elements.get(selector);
};

const courseButtons = Object.keys(courseData).map(code => ({
  courseCode: code,
  attributes: {},
  listeners: {},
  setAttribute(name, value) { this.attributes[name] = value; },
  addEventListener(name, callback) { this.listeners[name] = callback; },
  closest() { return {dataset: {courseCode: this.courseCode}}; }
}));

vm.runInNewContext(readFileSync('assets/js/learning.js', 'utf8'), {
  document: {
    querySelector: get,
    querySelectorAll(selector) {
      if (['[data-progress-text]', '[data-completed-count]', '[data-total-lesson-count]'].includes(selector)) return [get(selector)];
      if (selector === '.certification-course-select') return courseButtons;
      return [];
    },
    body: {dataset: {learningView: 'dashboard'}}
  },
  location: {search: '', hash: ''},
  URLSearchParams,
  window: {addEventListener() {}}
});

assert.equal(get('#enrolled-course-count').textContent, '1 completed');
assert.match(get('#dashboard-modules').innerHTML, /completed-course-status/);
assert.match(get('#dashboard-modules').innerHTML, /CSPR — Regional/);
assert.match(get('#in-progress-courses').innerHTML, /CSPM — Malaysia/);
assert.match(get('#in-progress-courses').innerHTML, /CSPS — Singapore/);
assert.equal(get('#current-learning-title').textContent, 'CSPM — Malaysia');
assert.equal(get('#continue-learning').href, 'course-player.php?id=2');

courseButtons.find(button => button.courseCode === 'CSPS').listeners.click();
assert.equal(get('#current-learning-title').textContent, 'CSPS — Singapore');
assert.equal(get('#continue-learning').href, 'course-player.php?id=3');
assert.equal(courseButtons.find(button => button.courseCode === 'CSPS').attributes['aria-pressed'], 'true');
assert.equal(courseButtons.find(button => button.courseCode === 'CSPM').attributes['aria-pressed'], 'false');

console.log('PASS: completed courses show a badge; selecting an incomplete course updates the featured course and continue link.');
